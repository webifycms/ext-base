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

use Webify\Base\Infrastructure\Exception\{
	AssetNotFoundException,
	LayoutNotFoundException,
	TemplateBindingException,
	TemplateNotFoundException,
};

/**
 * Turns a template file into a page.
 *
 * Which file a path names is decided by {@see ResolverInterface}, and which
 * layout holds the page by {@see LayoutResolverInterface}. So a renderer chooses
 * its file suffix, never the order files are looked for, and never which layout
 * a theme offers — those are shared promises every engine has to keep.
 *
 * Composition inside a page is an include (`data-webify-include`), not a
 * second render. A fragment therefore never starts a page of its own, and a
 * document cannot end up nested inside another.
 */
interface RendererInterface
{
	/**
	 * Renders a page: the template, inside the chosen layout.
	 *
	 * A leading `/` in the template path is treated as noise.
	 *
	 * @param string                 $templatePath e.g. 'home'; a leading '/' is tolerated as noise
	 * @param array<string, mixed>   $data         values the template reads through its attributes
	 * @param LayoutSelection|string $layout       Auto (the theme's default), None (the file is a
	 *                                             complete document), or the name of a layout the theme offers
	 *
	 * @throws TemplateNotFoundException when no source supplies the template, or a partial it includes
	 * @throws LayoutNotFoundException   when the theme offers no layout, or a theme file is missing
	 * @throws TemplateBindingException  when a page is malformed or a value is missing while developing
	 * @throws AssetNotFoundException    when a referenced asset was never published
	 */
	public function render(
		string $templatePath,
		array $data = [],
		LayoutSelection|string $layout = LayoutSelection::Auto,
	): string;
}
