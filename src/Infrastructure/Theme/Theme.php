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
use Webify\Base\Infrastructure\Contract\{
	AssetsProviderInterface,
	ServiceProviderInterface,
	ThemeConfigInterface,
	ThemeInterface,
};
use Webify\Base\Infrastructure\Exception\ThemeException;
use Webify\Base\Infrastructure\Service\ThemeAssetsProvider;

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
	 * The service provider declared in the manifest, if any.
	 */
	private ?ServiceProviderInterface $provider;

	/**
	 * The built-in assets provider, present when the manifest declares a
	 * `vite` section.
	 */
	private ?ThemeAssetsProvider $assetsProvider;

	/**
	 * The constructor.
	 *
	 * @throws ThemeException when the manifest declares a `serviceProvider`
	 *                        that does not exist or does not implement
	 *                        `ServiceProviderInterface`
	 */
	public function __construct(
		private ThemeConfigInterface $config,
		private string $rootPath
	) {
		$this->provider       = $this->resolveProvider();
		$this->assetsProvider = $this->config->has('vite') ? new ThemeAssetsProvider($this) : null;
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
	public function getConfig(): ThemeConfigInterface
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
	 * `ServiceProviderInterface` class named in `theme.json`'s
	 * `serviceProvider` key, constructed with no arguments. An unresolvable
	 * class fails loudly rather than degrading into a providerless theme.
	 */
	public function getProvider(): ?ServiceProviderInterface
	{
		return $this->provider;
	}

	/**
	 * The built-in assets provider when the manifest declares a `vite` section.
	 *
	 * The `vite` section IS the declaration "this theme ships built assets":
	 * the provider is built unconditionally — no `dist/` existence check — so
	 * a theme that declares assets but was never built fails loudly when a
	 * template resolves `asset()` against it. A manifest without the section
	 * ships no assets and resolves none.
	 */
	public function getAssetsProvider(): ?AssetsProviderInterface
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
	 * Resolves the manifest declared service provider, if any.
	 *
	 * @throws ThemeException when the declared class does not exist or does
	 *                        not implement `ServiceProviderInterface`
	 */
	private function resolveProvider(): ?ServiceProviderInterface
	{
		$class = $this->config->get('serviceProvider');

		if (!is_string($class) || '' === $class) {
			return null;
		}

		if (!is_subclass_of($class, ServiceProviderInterface::class)) {
			throw ThemeException::invalidServiceProvider($class);
		}

		/** @var class-string<ServiceProviderInterface> $class */
		return new $class();
	}
}
