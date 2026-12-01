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

namespace Webify\Base\Infrastructure\Service\Template;

use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Assets\OwnerRegistryInterface as AssetsOwnerRegistryInterface;
use Webify\Base\Infrastructure\Contract\Extension\{ExtensionInterface, ExtensionRegistryInterface};
use Webify\Base\Infrastructure\Contract\Template\ResolverInterface;
use Webify\Base\Infrastructure\Contract\Theme\{ResolverInterface as ThemeResolverInterface, ThemeInterface};
use Webify\Base\Infrastructure\Exception\TemplateNotFoundException;
use Webify\Base\Infrastructure\ValueObject\{ResolvedTemplate, TemplateSource};

use function file_exists;
use function is_string;
use function ltrim;
use function rtrim;

/**
 * The standard template resolution: one ordered set of sources, first file wins.
 *
 * The sources are the application (the developer's override location), then
 * the active theme and the default theme as its fallback, then the configured
 * extensions in configuration order — which is what makes the application able
 * to override a theme, a theme able to override an extension, and the first of
 * two same-path extensions to win. A leading `/` is stripped as noise, never
 * resolved as a different mode.
 *
 * This is the asset order's template twin ({@see AssetsOwnerRegistryInterface}) built
 * from the same inputs: the engine tells this service only which file suffix
 * to look for, and never how to look. Each source carries the package that
 * owns its files, looked up through that same registry, so a template's
 * `assets/…` references cannot drift from the package that publishes them.
 */
final readonly class Resolver implements ResolverInterface
{
	/**
	 * The id the application's own files are published under.
	 */
	private const string APPLICATION_OWNER = 'app';

	public function __construct(
		private ConfigInterface $config,
		private ThemeResolverInterface $themeResolver,
		private ExtensionRegistryInterface $extensions,
		private AssetsOwnerRegistryInterface $assetsOwners,
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function sources(): array
	{
		$sources = [$this->applicationSource()];

		foreach ($this->themeResolver->themes() as $theme) {
			$sources[] = $this->themeSource($theme);
		}

		foreach ($this->extensions->all() as $extension) {
			$sources[] = $this->extensionSource($extension);
		}

		return $sources;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @throws TemplateNotFoundException
	 */
	public function resolveView(string $templatePath, string $suffix): ResolvedTemplate
	{
		$relative = ltrim($templatePath, '/') . $suffix;

		foreach ($this->sources() as $source) {
			$file = rtrim($source->path, '/') . '/' . $relative;

			if (file_exists($file)) {
				return new ResolvedTemplate($source, $file, $relative);
			}
		}

		throw TemplateNotFoundException::forView($templatePath);
	}

	/**
	 * The source for the application.
	 *
	 * The application templates path is the developer's override location, the
	 * first source of the set. Its owner is the package registered at boot, not
	 * a folder guessed here, so the rewrite rule and the publish rule agree.
	 */
	private function applicationSource(): TemplateSource
	{
		$path = $this->config->get('templates.path', $this->config->basePath . '/templates');

		return new TemplateSource(
			is_string($path) ? $path : '',
			$this->assetsOwners->byId(self::APPLICATION_OWNER),
		);
	}

	/**
	 * The source for a theme.
	 */
	private function themeSource(ThemeInterface $theme): TemplateSource
	{
		return new TemplateSource(
			$theme->getTemplatePath()->toNative(),
			$this->assetsOwners->byId($theme->getId()),
		);
	}

	/**
	 * The source for an extension.
	 */
	private function extensionSource(ExtensionInterface $extension): TemplateSource
	{
		return new TemplateSource(
			$extension->getTemplatePath()->toNative(),
			$this->assetsOwners->byId($extension->getId()),
		);
	}
}
