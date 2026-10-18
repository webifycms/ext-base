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

namespace Webify\Base\Infrastructure\Contract;

use Webify\Base\Infrastructure\Exception\{PartialWithoutTemplateException, TemplateNotFoundException};

/**
 * The rendering contract.
 *
 * There are two entry points: {@see self::render()} produces a whole document
 * from a **view**, and {@see self::partial()} produces a **fragment**. The split
 * is not cosmetic: `render()` resolves its layout from inside itself, after the
 * page's `include` has already unwound, so one shared entry point would let a
 * fragment hand it a layout resolved against the page's directory. Two named
 * methods make that unrepresentable rather than merely discouraged.
 *
 * A view path is resolved through a single global ladder over the configured
 * sources, first file found wins: application → active theme → default theme →
 * configured extensions, in configuration order. A leading `/` is tolerated as
 * noise and stripped, so `'/home'` and `'home'` are the same request. Extensions
 * are appended after the themes, so the application and the themes override every
 * extension; when two extensions ship the same path, the one earlier in the
 * configuration order wins.
 */
interface TemplateRendererInterface
{
	/**
	 * Renders a view, wrapped in the layout selected by `$layout`.
	 *
	 * The view path is always resolved through the global ladder described on the
	 * interface. A leading `/` is noise and is stripped; it no longer selects a
	 * different resolution.
	 *
	 * How the view is wrapped depends on `$layout`:
	 *
	 * - {@see Layout::Theme} (the default) — wrap the view in the active theme's
	 *   declared document layout ({@see ThemeInterface::getLayout()}), resolved
	 *   inside the theme only. A theme that declares no layout renders the view
	 *   bare.
	 * - {@see Layout::None} — render the view bare; the caller owns the whole
	 *   document.
	 * - a `string` — wrap the view in the named layout. A top-level name maps to
	 *   `layouts/<name>.php` (`'error'` → `layouts/error.php`); a namespaced name
	 *   is used verbatim from the templates root and must contain a `layouts/`
	 *   folder (`'admin/layouts/main'` → `admin/layouts/main.php`). A leading `/`
	 *   is stripped. The named layout resolves against the view's owner first,
	 *   then the active theme, then the default theme; when none supplies it,
	 *   {@see TemplateNotFoundException} is thrown.
	 *
	 * The rendered view is added to the layout's data as the `$content` variable;
	 * every other `$data` entry is passed to the view unchanged.
	 *
	 * @param string               $templatePath e.g. 'post/view'; a leading `/` is tolerated as noise
	 * @param array<string, mixed> $data         variables available to the view
	 * @param Layout|string        $layout       how the view is wrapped; defaults to the active theme's layout
	 *
	 * @throws TemplateNotFoundException when neither the view nor a named layout can be resolved
	 */
	public function render(
		string $templatePath,
		array $data = [],
		Layout|string $layout = Layout::Theme,
	): string;

	/**
	 * Renders a fragment of markup, resolved relative to the file that asks for it.
	 *
	 * The path is relative to the directory of the template currently being rendered,
	 * with no root and no fallback ladder: a fragment is private to the context that
	 * owns it, so it is never overridden by an extension or a theme.
	 *
	 * @param array<string, mixed> $data variables available to the fragment
	 *
	 * @throws PartialWithoutTemplateException when there is no file currently being
	 *                                         rendered for the path to be relative to
	 * @throws TemplateNotFoundException
	 */
	public function partial(string $templatePath, array $data = []): string;
}
