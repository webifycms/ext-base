<?php

/**
 * The file is part of the "webifycms/ext-base", WebifyCMS extension package.
 *
 * @see https://webifycms.com/extension/base
 *
 * @copyright Copyright (c) 2023 - Present WebifyCMS
 * @license https://webifycms.com/license
 * @author Mohammed Shifreen <mshifreen@gmail.com>
 */
declare(strict_types=1);

namespace Webify\Base\Infrastructure\Service\Assets;

use Webify\Base\Application\Assets\ProviderQueryInterface;
use Webify\Base\Infrastructure\Contract\Assets\OwnerRegistryInterface;
use Webify\Base\Infrastructure\Contract\Extension\{ExtensionInterface, ExtensionRegistryInterface};
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Contract\Theme\ResolverInterface;
use Webify\Base\Infrastructure\Exception\AssetProviderNotFoundException;
use Webify\Base\Infrastructure\Provider\AssetsDirectory;

use function is_dir;

/**
 * The places that can publish files: the application, the active theme, the
 * default theme and the extensions.
 *
 * The order is built lazily and kept for the life of this object (one request
 * under FPM). A theme's source of files is created when the theme itself is
 * built; an extension's is either its own source or the conventional `assets`
 * folder under its root. Building the order is the one place that checks an
 * extension's folder — once per extension, on the first time files are looked
 * for or published, never while the site is starting up. Starting up only
 * registers the application source and nothing more, which matches the rule
 * that publishing is a separate command.
 *
 * The order is the same as the order for pages, not for publishing: files
 * are looked for in order of who overrides whom, so the application comes
 * first.
 */
final class OwnerRegistry implements OwnerRegistryInterface, ProviderQueryInterface
{
	/**
	 * The application's source of files — the first place looked at.
	 */
	private ?AssetsInterface $application = null;

	/**
	 * The places to look, built once and kept until a new application source
	 * is registered.
	 *
	 * @var null|list<AssetsInterface>
	 */
	private ?array $ladder = null;

	/**
	 * A map from owner id to its source, built once. The first owner for an
	 * id wins.
	 *
	 * @var null|array<string, AssetsInterface>
	 */
	private ?array $ownersById = null;

	public function __construct(
		private readonly ResolverInterface $themeResolver,
		private readonly ExtensionRegistryInterface $extensionRegistry
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function setApplicationProvider(AssetsInterface $provider): void
	{
		$this->application = $provider;

		// A new application source is the new first place to look, so the
		// built order must be rebuilt.
		$this->ladder     = null;
		$this->ownersById = null;
	}

	/**
	 * The places to look, in order of who overrides whom.
	 *
	 * @throws AssetProviderNotFoundException when the application provider was never registered
	 */
	public function ladder(): array
	{
		if (null === $this->application) {
			throw AssetProviderNotFoundException::applicationOwnerNotRegistered();
		}

		return $this->ladder ??= $this->build();
	}

	/**
	 * Returns the same sources as `ladder()`, so publishing does not need to
	 * know about the registry's other jobs.
	 *
	 * @return list<AssetsInterface>
	 */
	public function all(): array
	{
		return $this->ladder();
	}

	/**
	 * {@inheritDoc}
	 */
	public function byId(string $id): ?AssetsInterface
	{
		if (null === $this->ownersById) {
			$this->ownersById = [];

			foreach ($this->ladder() as $provider) {
				// The first place in the order wins, just like it does when looking
				// for a file.
				$this->ownersById[$provider->getId()] ??= $provider;
			}
		}

		return $this->ownersById[$id] ?? null;
	}

	/**
	 * Builds the list: the application, then the active theme, then the
	 * default theme, then the extensions.
	 *
	 * Owners with no source of files is left out, so only places that can
	 * actually provide files are included.
	 *
	 * @return list<AssetsInterface>
	 */
	private function build(): array
	{
		$providers = [];

		if (null !== $this->application) {
			$providers[] = $this->application;
		}

		// The themes come in use-then-fallback order and are already combined
		// when the same theme is both, so the fallback appears only once.
		foreach ($this->themeResolver->themes() as $theme) {
			$provider = $theme->getAssetsProvider();

			if (null !== $provider) {
				$providers[] = $provider;
			}
		}

		foreach ($this->extensionRegistry->all() as $extension) {
			$provider = $extension->getAssetsProvider() ?? $this->conventionalProvider($extension);

			if (null !== $provider) {
				$providers[] = $provider;
			}
		}

		return $providers;
	}

	/**
	 * The source of files for an extension that does not declare one: its
	 * `assets` folder, when it exists.
	 *
	 * If the folder does not exist, this gives null and the extension is left
	 * out of the list entirely, so the publisher never has to copy from a
	 * place that does not exist.
	 *
	 * Checking for the folder is the only file system work done while building
	 * this list; it happens once per extension, the first time the list is
	 * needed — never while the site is starting up.
	 */
	private function conventionalProvider(ExtensionInterface $extension): ?AssetsInterface
	{
		$directory = $extension->getRootPath() . DIRECTORY_SEPARATOR . 'assets';

		if (!is_dir($directory)) {
			return null;
		}

		return new AssetsDirectory($extension->getId(), $directory);
	}
}
