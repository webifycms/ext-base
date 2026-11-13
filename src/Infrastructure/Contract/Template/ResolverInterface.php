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

use Webify\Base\Infrastructure\Exception\TemplateNotFoundException;
use Webify\Base\Infrastructure\ValueObject\{ResolvedTemplate, TemplateSource};

/**
 * Decides which file a template path names.
 *
 * The order lives here rather than in each template engine because its
 * consequences reach across packages: the application replaces a theme's file
 * by dropping in a file of the same name, an extension's page can be replaced
 * by whoever owns it, and two extensions offering the same name are settled by
 * the order they are configured in. Every engine makes the same promises to
 * the people writing the other packages, so the search that keeps them is
 * kept in one place — next to the matching search for files
 * ({@see OwnerRegistryInterface}) — and never inside an engine, where two
 * engines could quietly disagree.
 *
 * The engine contributes one thing: the suffix its files end with. Canvas
 * passes `'.php'`; another engine passes its own. This service never assumes
 * what a template file is called — only where it may be found and in which
 * order the places are asked.
 */
interface ResolverInterface
{
	/**
	 * The places to look for a template, most important first: the
	 * application, the active theme, the default theme, then the configured
	 * extensions in the order they are configured.
	 *
	 * @return list<TemplateSource>
	 */
	public function sources(): array;

	/**
	 * The first place that has the view, with `$suffix` added to the name.
	 *
	 * A leading `/` is noise, not a separate mode: `'/home'` and `'home'` ask
	 * for the same page, so it is removed before any place is asked.
	 *
	 * @param string $suffix the engine's file suffix, appended verbatim (e.g. `'.php'`)
	 *
	 * @throws TemplateNotFoundException when no source supplies the view
	 */
	public function resolveView(string $templatePath, string $suffix): ResolvedTemplate;

	/**
	 * The file of the named layout, or an error when none of the candidates
	 * has it.
	 *
	 * A named layout belongs to whoever owns the page, so the places checked
	 * are: the one that supplied the view first, then the active theme, then
	 * the default theme. The full list of places is deliberately not used, so
	 * an extension's page sits inside the theme's layout unless the extension
	 * ships that layout itself.
	 *
	 * The name comes in two forms: a plain name is looked for inside the fixed
	 * `layouts/` folder (`'error'`); a name with a folder in it is looked for
	 * from the templates root and has to include that folder
	 * (`'admin/layouts/main'`). That is what stops a layout name from
	 * pointing at an ordinary page.
	 *
	 * @param string         $name   the layout name, mixed form
	 * @param TemplateSource $owner  the source that supplied the view
	 * @param string         $suffix the engine's file suffix, appended verbatim
	 *
	 * @throws TemplateNotFoundException when the name is not a layout name, or
	 *                                   no candidate ships the layout
	 */
	public function resolveLayout(string $name, TemplateSource $owner, string $suffix): string;

	/**
	 * The layout file the active theme declares, found inside that theme
	 * only.
	 *
	 * The theme's own frame: no file anywhere else may stand in for it, so a
	 * theme that declares a layout it does not ship is a clear failure rather
	 * than a quiet fallback. A theme that declares no layout gives null, and
	 * the caller leaves the view unwrapped.
	 *
	 * @param string $suffix the engine's file suffix, appended verbatim
	 *
	 * @throws TemplateNotFoundException when the theme declares a layout it does not ship
	 */
	public function resolveThemeLayout(string $suffix): ?string;
}
