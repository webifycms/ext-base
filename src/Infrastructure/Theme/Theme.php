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
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Contract\Theme\{ConfigInterface, ThemeInterface};
use Webify\Base\Infrastructure\Exception\{InvalidLayoutIdentifierException, ThemeException};
use Webify\Base\Infrastructure\Provider\AssetsDirectory;
use Webify\Base\Infrastructure\ValueObject\{LayoutDefinition, LayoutIdentifier};

use function is_array;
use function is_dir;
use function is_string;

/**
 * The generic, manifest driven theme — the only theme class.
 *
 * Its identity (id/name/version) and the layouts it offers are declared in
 * `theme.json`; the templates folder is derived from the theme root. Every
 * configured theme — id or path — resolves to this class; a theme ships no
 * class of its own.
 *
 * A theme contributes no PHP. It is data and files: the renderer that uses
 * those files lives in the kernel, so a front-end author never installs or
 * reads PHP to change how a page looks.
 *
 * The built-in assets provider is created once, in the constructor, and handed
 * out as the same instance on every call: a pipeline identifies its own assets
 * provider by object identity, so a provider rebuilt per call would be
 * unrecognizable to it.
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
	 * The built-in assets provider, present when the theme root holds an
	 * `assets` directory.
	 */
	private ?AssetsInterface $assetsProvider;

	/**
	 * The layouts the manifest declares, in the order it declares them.
	 *
	 * @var list<LayoutDefinition>
	 */
	private array $layouts;

	/**
	 * @throws ThemeException when the manifest declares no usable id
	 */
	public function __construct(
		private ConfigInterface $config,
		private string $rootPath
	) {
		$this->assetsProvider = $this->resolveAssetsProvider();
		$this->layouts        = $this->resolveLayouts();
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
	public function getLayouts(): array
	{
		return $this->layouts;
	}

	/**
	 * {@inheritDoc}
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
	 * Turns the manifest's layout entries into the objects the renderer uses.
	 *
	 * The factory validates every entry before the theme is built, so this is
	 * a straight conversion. An entry that is still unreadable — a theme built
	 * from a hand-made config — is skipped rather than allowed to break the
	 * whole theme, because a layout is optional data.
	 *
	 * @return list<LayoutDefinition>
	 */
	private function resolveLayouts(): array
	{
		$declared = $this->config->get('layouts');

		if (!is_array($declared)) {
			return [];
		}

		$layouts = [];

		foreach ($declared as $entry) {
			if (!is_array($entry)) {
				continue;
			}

			$identifier = $entry['identifier'] ?? null;

			if (!is_string($identifier) || '' === $identifier) {
				continue;
			}

			try {
				$layoutIdentifier = LayoutIdentifier::fromString($identifier);
			} catch (InvalidLayoutIdentifierException) {
				continue;
			}

			$label = $entry['label'] ?? null;
			$file  = $entry['file'] ?? null;

			$layouts[] = new LayoutDefinition(
				$layoutIdentifier,
				is_string($label) && '' !== $label ? $label : $identifier,
				is_string($file) ? $file : '',
				$this->stringList($entry['regions'] ?? []),
				$this->stringList($entry['templateTypes'] ?? []),
				true === ($entry['default'] ?? false),
				$this->stringList($entry['requiredData'] ?? []),
			);
		}

		return $layouts;
	}

	/**
	 * The strings in a list, ignoring anything that is not a string.
	 *
	 * @return list<string>
	 */
	private function stringList(mixed $value): array
	{
		if (!is_array($value)) {
			return [];
		}

		$strings = [];

		foreach ($value as $item) {
			if (is_string($item) && '' !== $item) {
				$strings[] = $item;
			}
		}

		return $strings;
	}
}
