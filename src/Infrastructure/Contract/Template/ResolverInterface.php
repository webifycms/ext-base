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
 * kept in one place and never inside an engine, where two engines could
 * quietly disagree.
 *
 * The engine contributes one thing: the suffix its files end with. The default
 * HTML engine passes `'.html'`. This service never assumes what a template
 * file is called — only where it may be found and in which order the places
 * are asked.
 */
interface ResolverInterface
{
	/**
	 * The places to look for a template, most important first: the
	 * application, the active theme, the default theme, then the configured
	 * extensions in the order they are configured.
	 *
	 * Each source carries the package that owns its files, so a template's
	 * `assets/…` references can be rewritten against the right package.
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
	 * @param string $suffix the engine's file suffix, appended verbatim (e.g. `'.html'`)
	 *
	 * @throws TemplateNotFoundException when no source supplies the view
	 */
	public function resolveView(string $templatePath, string $suffix): ResolvedTemplate;
}
