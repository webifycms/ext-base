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
use Webify\Base\Infrastructure\Contract\Extension\{ExtensionInterface, ExtensionRegistryInterface};
use Webify\Base\Infrastructure\Contract\Template\ResolverInterface;
use Webify\Base\Infrastructure\Contract\Theme\{ResolverInterface as ThemeResolverInterface, ThemeInterface};
use Webify\Base\Infrastructure\Exception\TemplateNotFoundException;
use Webify\Base\Infrastructure\ValueObject\{ResolvedTemplate, TemplateSource};

use function array_map;
use function explode;
use function file_exists;
use function in_array;
use function is_string;
use function ltrim;
use function rtrim;
use function str_contains;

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
 * This is the asset order's template twin
 * ({@see OwnerRegistry}) built from the same inputs: the engine tells
 * this service only which file suffix to look for, and never how to look.
 */
final readonly class Resolver implements ResolverInterface
{
	public function __construct(
		private ConfigInterface $config,
		private ThemeResolverInterface $themeResolver,
		private ExtensionRegistryInterface $extensions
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
				return new ResolvedTemplate($source, $file);
			}
		}

		throw TemplateNotFoundException::forView($templatePath);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @throws TemplateNotFoundException
	 */
	public function resolveLayout(string $name, TemplateSource $owner, string $suffix): string
	{
		$path       = $this->layoutPath($name);
		$candidates = [$owner];

		foreach ($this->themeResolver->themes() as $theme) {
			$candidates[] = $this->themeSource($theme);
		}

		foreach ($candidates as $source) {
			$file = rtrim($source->path, '/') . '/' . $path . $suffix;

			if (file_exists($file)) {
				return $file;
			}
		}

		throw TemplateNotFoundException::forLayout($name, array_map(
			static fn (TemplateSource $candidate): string => $candidate->path,
			$candidates
		));
	}

	/**
	 * {@inheritDoc}
	 *
	 * @throws TemplateNotFoundException
	 */
	public function resolveThemeLayout(string $suffix): ?string
	{
		$theme = $this->themeResolver->active();
		$name  = $theme->getLayout();

		if (null === $name || '' === $name) {
			return null;
		}

		$file = rtrim($this->themeSource($theme)->path, '/') . '/' . $this->layoutPath($name) . $suffix;

		if (!file_exists($file)) {
			throw TemplateNotFoundException::forThemeLayout($name, $theme->getId());
		}

		return $file;
	}

	/**
	 * The source for the application.
	 *
	 * The application templates path is the developer's override location, the
	 * first source of the set. It carries no asset owner: assets do not follow
	 * the template, they resolve against the asset order at the pipeline.
	 */
	private function applicationSource(): TemplateSource
	{
		$path = $this->config->get('templates.path', $this->config->basePath . '/templates');

		return new TemplateSource(is_string($path) ? $path : '');
	}

	/**
	 * The source for a theme.
	 */
	private function themeSource(ThemeInterface $theme): TemplateSource
	{
		return new TemplateSource($theme->getTemplatePath()->toNative());
	}

	/**
	 * The source for an extension.
	 */
	private function extensionSource(ExtensionInterface $extension): TemplateSource
	{
		return new TemplateSource($extension->getTemplatePath()->toNative());
	}

	/**
	 * Maps a layout name to its path inside a source's templates path.
	 *
	 * The `layouts/` folder is fixed. A name with no `/` is top-level and lives
	 * inside it (`'error'` → `layouts/error`); a name that already contains a `/`
	 * is a namespaced path from the templates root and is used verbatim
	 * (`'admin/layouts/main'`), which is what keeps a layout name from colliding
	 * with a view path. A leading `/` is stripped as noise.
	 *
	 * A namespaced name that does not include the fixed `layouts/` segment is
	 * refused rather than used verbatim: without that guard `'admin/dashboard'`
	 * would resolve as a layout and a layout name could address a view.
	 *
	 * @throws TemplateNotFoundException
	 */
	private function layoutPath(string $name): string
	{
		$name = ltrim($name, '/');

		if ('' === $name) {
			throw TemplateNotFoundException::forInvalidLayoutName($name);
		}

		if (!str_contains($name, '/')) {
			return 'layouts/' . $name;
		}

		if (!in_array('layouts', explode('/', $name), true)) {
			throw TemplateNotFoundException::forInvalidLayoutName($name);
		}

		return $name;
	}
}
