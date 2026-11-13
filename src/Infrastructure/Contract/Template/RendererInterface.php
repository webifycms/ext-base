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

namespace Webify\Base\Infrastructure\Contract\Template;

use Webify\Base\Infrastructure\Exception\{PartialWithoutTemplateException, TemplateNotFoundException};

/**
 * Turns a template file into text.
 *
 * There are two ways in: {@see self::render()} produces a whole page from a
 * **view**, and {@see self::partial()} produces a **fragment** — a piece of a
 * page that belongs to the file that includes it. The split is deliberate.
 * `render()` picks its layout from inside itself, after the page's `include`
 * has finished, so one shared method would let a fragment hand it a layout
 * found next to the page. Two named methods make that impossible rather than
 * merely discouraged.
 *
 * Which file a path names is decided elsewhere, by
 * {@see ResolverInterface}, and an implementer uses that standard
 * instead of writing its own. So a renderer chooses its engine and its file
 * suffix, never the order in which files are looked for — an order every
 * renderer has to share. The standard looks in the application, the active
 * theme, the default theme and then the extensions in the order they are
 * configured, and stops at the first match. A leading `/` in a path is
 * treated as noise, so `'/home'` and `'home'` ask for the same file.
 */
interface RendererInterface
{
	/**
	 * Renders a view, wrapped in the layout chosen by `$layout`.
	 *
	 * The view path is looked for in the configured places, in the order
	 * {@see ResolverInterface::sources()} gives. A leading `/` is
	 * treated as noise and removed; it never changes which file is found.
	 *
	 * How the view is wrapped depends on `$layout`:
	 *
	 * - {@see Layout::Theme} (the default) — wrap the view in the layout the
	 *   active theme declares ({@see ThemeInterface::getLayout()}), found
	 *   inside that theme only. A theme that declares no layout leaves the view
	 *   unwrapped.
	 * - {@see Layout::None} — leave the view unwrapped; the caller provides
	 *   the whole document.
	 * - a `string` — wrap the view in the named layout. A plain name is looked
	 *   for inside the fixed `layouts/` folder (`'error'`); a name with a folder
	 *   in it is looked for from the templates root and has to include that
	 *   folder (`'admin/layouts/main'`) — this is what stops a layout name from
	 *   pointing at an ordinary page. Both are found with the renderer's own
	 *   file suffix, and a leading `/` is removed. The named layout is looked
	 *   for in the view's own owner first, then the active theme, then the
	 *   default theme; when none of them has it,
	 *   {@see TemplateNotFoundException} is thrown.
	 *
	 * The rendered view is handed to the layout as the `$content` variable;
	 * every other entry in `$data` is passed to the view unchanged.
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
	 * Renders a fragment of markup, found next to the file that asks for it.
	 *
	 * The path is relative to the folder of the template being rendered, with
	 * no root and no other places to look: a fragment belongs to whoever
	 * includes it, so a theme or an extension never replaces it.
	 *
	 * @param array<string, mixed> $data variables available to the fragment
	 *
	 * @throws PartialWithoutTemplateException when there is no file currently being
	 *                                         rendered for the path to be relative to
	 * @throws TemplateNotFoundException
	 */
	public function partial(string $templatePath, array $data = []): string;
}
