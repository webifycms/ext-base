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

namespace Webify\Base\Infrastructure\Contract\View;

use Webify\Base\Infrastructure\Contract\Template\LayoutSelection;
use Webify\Base\Infrastructure\Contract\Url\Type;
use Webify\Base\Infrastructure\Exception\{
	AssetNotFoundException,
	AssetProviderNotFoundException,
	CurrentUrlUnavailableException,
	InvalidAssetNameException,
	LayoutNotFoundException,
	TemplateBindingException,
	TemplateNotFoundException,
};

/**
 * Builds a page and the addresses a page needs.
 *
 * Rendering is one call: a template and the values it reads. Composition
 * inside the page is the template's own business, through its attributes, so
 * there is no second way in from a template.
 */
interface ViewInterface
{
	/**
	 * Renders a whole document.
	 *
	 * @param string                 $template the template path, file extension not required
	 * @param array<string, mixed>   $data     values the template reads through its attributes
	 * @param LayoutSelection|string $layout   Auto (the theme's default), None (the file is a
	 *                                         complete document), or a layout name
	 *
	 * @throws TemplateNotFoundException when no source supplies the template
	 * @throws LayoutNotFoundException   when the theme offers no layout
	 * @throws TemplateBindingException  when a page is malformed while developing
	 * @throws AssetNotFoundException    when a referenced asset was never published
	 */
	public function render(
		string $template,
		array $data = [],
		LayoutSelection|string $layout = LayoutSelection::Auto,
	): string;

	/**
	 * The address of a named route.
	 *
	 * @param string            $name       the name to get the route
	 * @param array<int|string> $parameters route values to substitute into placeholders; any
	 *                                      parameter that does not match a placeholder is
	 *                                      appended as a query string parameter
	 * @param Type              $type       the url type, default relative
	 */
	public function url(string $name, array $parameters = [], Type $type = Type::Relative): string;

	/**
	 * The address of a file such as a stylesheet or a script.
	 *
	 * The name is a path, optionally pinned to one owner by id:
	 * `'css/app.css'` is looked for in the application, the active theme, the
	 * default theme and the extensions, and stops at the first owner that
	 * publishes it; `'canvas:css/app.css'` is looked for in that owner alone.
	 *
	 * The address carries a hash of the file's contents (`?v=<hash>`), so a
	 * changed file has a changed address and a browser's saved copy is never
	 * served for the new version.
	 *
	 * @param string $name the asset path, optionally `owner:path`
	 *
	 * @throws InvalidAssetNameException      when the name is malformed
	 * @throws AssetProviderNotFoundException when a pinned owner does not exist
	 * @throws AssetNotFoundException         when no owner publishes the file
	 */
	public function asset(string $name): string;

	/**
	 * The address of a plain path, such as a file or a direct link, in
	 * contrast to {@link self::url()} which takes the name of a route.
	 *
	 * @param string                   $path  the path to resolve, typically starting with `/`
	 * @param array<int|string, mixed> $query the query parameters
	 * @param Type                     $type  the URL type, default relative
	 */
	public function path(string $path, array $query = [], Type $type = Type::Relative): string;

	/**
	 * The address of the request being handled.
	 *
	 * The path comes from the request as it arrived, so a site mounted in a
	 * subfolder already carries that prefix and is not given it twice.
	 *
	 * @param Type $type      the url type, default relative
	 * @param bool $withQuery whether to keep the query string, default true
	 *
	 * @throws CurrentUrlUnavailableException when there is no request being
	 *                                        handled — the console, or a queue
	 *                                        worker rendering mail
	 */
	public function currentUrl(Type $type = Type::Relative, bool $withQuery = true): string;

	/**
	 * The address of the page that referred to this one, or null when there is
	 * no page this site should link back to.
	 *
	 * @param Type $type the url type, default relative
	 */
	public function previousUrl(Type $type = Type::Relative): ?string;
}
