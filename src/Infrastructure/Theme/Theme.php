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

namespace Webify\Base\Infrastructure\Theme;

use Webify\Base\Domain\ValueObject\TemplatePath;
use Webify\Base\Infrastructure\Contract\Provider\{AssetsInterface, ServiceInterface};
use Webify\Base\Infrastructure\Contract\Theme\{ConfigInterface, ThemeInterface};
use Webify\Base\Infrastructure\Exception\ThemeException;
use Webify\Base\Infrastructure\Provider\AssetsDirectory;

use function class_exists;
use function is_dir;
use function is_string;
use function is_subclass_of;

/**
 * The generic, manifest driven theme — the only theme class.
 *
 * Its identity (id/name/version), layout, template path and the PHP it
 * contributes (an optional `serviceProvider` class) are all declared in
 * `theme.json`. Every configured theme — id or path — resolves to this class;
 * a theme ships no base class of its own.
 *
 * Both contributed services are built once, in the constructor, and handed
 * out as the same instance on every call: a pipeline identifies its own
 * assets provider by object identity, so a provider that was rebuilt per
 * call would be unrecognizable to it.
 */
final readonly class Theme implements ThemeInterface
{
	/**
	 * The manifest file every theme is declared in, within its root path.
	 */
	public const string MANIFEST_FILE = 'theme.json';

	/**
	 * The conventional assets directory, below the theme root. A theme that
	 * ships one is on the asset ladder with no manifest declaration.
	 */
	public const string ASSETS_DIRECTORY = 'assets';

	/**
	 * The service provider declared in the manifest, if any.
	 */
	private ?ServiceInterface $provider;

	/**
	 * The built-in assets provider, present when the theme root holds an
	 * `assets` directory.
	 */
	private ?AssetsInterface $assetsProvider;

	/**
	 * @throws ThemeException when the manifest declares a `serviceProvider`
	 *                        that does not exist or does not implement
	 *                        `ServiceInterface`
	 */
	public function __construct(
		private ConfigInterface $config,
		private string $rootPath
	) {
		$this->provider       = $this->resolveProvider();
		$this->assetsProvider = $this->resolveAssetsProvider();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @throws ThemeException when the manifest declares no usable id
	 */
	public function getId(): string
	{
		$id = $this->config->get('id');

		// The factory validates the manifest before a theme is built from it,
		// so an id that is not a string can only reach here through a config
		// that skipped validation. It is reported against the manifest rather
		// than cast into an empty identity nothing could resolve.
		if (!is_string($id)) {
			throw ThemeException::invalidManifest($this->manifestPath());
		}

		return $id;
	}

	/**
	 * {@inheritDoc}
	 */
	public function getName(): string
	{
		$name = $this->config->get('name');

		// The id is the only other identity the manifest is validated for, so
		// it is the one name falls back to.
		return is_string($name) ? $name : $this->getId();
	}

	/**
	 * {@inheritDoc}
	 */
	public function getVersion(): string
	{
		$version = $this->config->get('version');

		// A manifest may declare no version at all, and an unnamed version is
		// no reason to refuse to build the theme.
		return is_string($version) ? $version : '0.0.0';
	}

	/**
	 * {@inheritDoc}
	 */
	public function getConfig(): ConfigInterface
	{
		return $this->config;
	}

	/**
	 * {@inheritDoc}
	 */
	public function getRootPath(): string
	{
		return $this->rootPath;
	}

	/**
	 * {@inheritDoc}
	 */
	public function getTemplatePath(): TemplatePath
	{
		return TemplatePath::fromString($this->rootPath . '/templates');
	}

	/**
	 * {@inheritDoc}
	 */
	public function getLayout(): ?string
	{
		$layout = $this->config->get('layout');

		return is_string($layout) && '' !== $layout ? $layout : null;
	}

	/**
	 * The service provider declared in the manifest, if any — built once in
	 * the constructor.
	 *
	 * A theme contributes PHP the same way an extension does: a
	 * `ServiceInterface` class named in `theme.json`'s
	 * `serviceProvider` key, constructed with no arguments. An unresolvable
	 * class fails loudly rather than degrading into a provider less theme.
	 */
	public function getProvider(): ?ServiceInterface
	{
		return $this->provider;
	}

	/**
	 * The built-in assets provider, present when the theme root holds an
	 * `assets` directory.
	 *
	 * The directory itself IS the declaration "this theme ships assets": no
	 * manifest key is read, so a theme ships assets by shipping them. The
	 * provider is a plain directory server — whatever the theme put there is
	 * published verbatim, whether hand-written or build output.
	 */
	public function getAssetsProvider(): ?AssetsInterface
	{
		return $this->assetsProvider;
	}

	/**
	 * The path of the manifest this theme is declared in.
	 */
	private function manifestPath(): string
	{
		return $this->rootPath . '/' . self::MANIFEST_FILE;
	}

	/**
	 * Resolves the theme's conventional assets provider: the `assets`
	 * directory below the theme root, when it exists.
	 *
	 * A missing directory answers null, so the theme is simply absent from the
	 * asset ladder and the publisher never sees a source it cannot copy.
	 */
	private function resolveAssetsProvider(): ?AssetsInterface
	{
		$directory = $this->rootPath . DIRECTORY_SEPARATOR . self::ASSETS_DIRECTORY;

		if (!is_dir($directory)) {
			return null;
		}

		return new AssetsDirectory($this->getId(), $directory);
	}

	/**
	 * Resolves the manifest declared service provider, if any.
	 *
	 * @throws ThemeException when the declared class does not exist or does
	 *                        not implement `ServiceInterface`
	 */
	private function resolveProvider(): ?ServiceInterface
	{
		$provider = $this->config->get('serviceProvider');

		if (!is_string($provider) || '' === trim($provider)) {
			return null;
		}

		// Checked before building it: naming a class that is absent or that
		// does not follow the contract is a mistake in the manifest, and must
		// be reported as one rather than surfacing as a raw PHP error.
		if (!class_exists($provider) || !is_subclass_of($provider, ServiceInterface::class)) {
			throw ThemeException::invalidServiceProvider($provider);
		}

		return new $provider();
	}
}
