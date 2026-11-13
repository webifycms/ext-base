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

use Webify\Base\Infrastructure\Contract\Template\Layout;
use Webify\Base\Infrastructure\Contract\Url\Type;
use Webify\Base\Infrastructure\Exception\{
	AssetNotFoundException,
	AssetProviderNotFoundException,
	CurrentUrlUnavailableException,
	InvalidAssetImportsException,
	InvalidAssetNameException,
	NestedRenderException,
};

/**
 * Builds a page out of template files.
 */
interface ViewInterface
{
	/**
	 * Renders a whole document: the view, wrapped in the given layout.
	 *
	 * Call this from a controller. Call {@see self::partial()} from a template:
	 * a layout is already being produced by then, and starting a second one
	 * would put a whole document inside the first. Doing that raises
	 * {@see NestedRenderException}.
	 *
	 * The layout belongs to this document alone. A later, unrelated render in
	 * the same process — the error page raised after a controller's page
	 * failed, say — starts without one.
	 *
	 * @param string               $template the view path or name, file extension not required
	 * @param array<string, mixed> $data     the data to pass to the view
	 * @param Layout|string        $layout   how the view is wrapped; defaults to the active theme's layout
	 *
	 * @throws NestedRenderException when called from inside a
	 *                               template that is being rendered
	 */
	public function render(
		string $template,
		array $data = [],
		Layout|string $layout = Layout::Theme
	): string;

	/**
	 * Renders a fragment of markup, found next to the file that asks for it.
	 *
	 * The path is resolved against the folder of the template being rendered
	 * and nowhere else: no root, no other places to look, and no way to
	 * override the choice. A fragment therefore belongs to the file that
	 * includes it, so an extension cannot replace a fragment the way it
	 * replaces a page. That is the price of a fragment belonging to whoever
	 * included it, and it is what makes a shared piece of markup mean the same
	 * thing everywhere it appears.
	 *
	 * There is no layout to give it and none is looked up: a fragment is
	 * rendered bare, so a document cannot end up nested inside the document
	 * already being built. This is the only way to compose markup from inside
	 * a template.
	 *
	 * The fragment sees exactly the data it is given, plus `$view`. It does
	 * not inherit the variables of the surrounding template, so what a fragment
	 * shows is decided at the call instead of by whatever happens to be in
	 * scope nearby.
	 *
	 * @param string               $template the fragment path, relative to the directory of the
	 *                                       template asking for it, file extension not required
	 * @param array<string, mixed> $data     the data the fragment renders from
	 */
	public function partial(string $template, array $data = []): string;

	/**
	 * Registers a script for the layout to add to the document.
	 *
	 * A template says which script it needs instead of writing a `<script>`
	 * tag into its own output. That matters beyond tidiness: a script element
	 * inserted through `innerHTML` never runs, so markup carrying its own
	 * scripts cannot be swapped into a page that is already open. The layout
	 * writes these blocks out as real script elements, which a client-side
	 * navigation library will run.
	 *
	 * Each block is written once, in the order it was registered, and only
	 * into the layout of the {@see self::render()} call it was registered
	 * during — so rendering a second document in the same process starts
	 * clean.
	 *
	 * @param string      $code the script body, without the surrounding tag
	 * @param null|string $key  identity used to deduplicate; defaults to `$code`,
	 *                          so registering the same body twice emits it once
	 */
	public function pushScript(string $code, ?string $key = null): void;

	/**
	 * The script blocks registered so far, each one once, in the order they
	 * were registered.
	 *
	 * @return list<string>
	 */
	public function scripts(): array;

	/**
	 * Registers a style for the layout to add to the document.
	 *
	 * The counterpart of {@see self::pushScript()}, and the reason a template
	 * swapped into an open page can bring its styling with it.
	 *
	 * @param string      $code the style body, without the surrounding tag
	 * @param null|string $key  identity used to deduplicate; defaults to `$code`
	 */
	public function pushStyle(string $code, ?string $key = null): void;

	/**
	 * The style blocks registered so far, each one once, in the order they
	 * were registered.
	 *
	 * @return list<string>
	 */
	public function styles(): array;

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
	 * The HTML tags for a file that starts something, such as a stylesheet or
	 * a script module.
	 *
	 * The file is found by the same rules as {@see self::asset()}; a
	 * stylesheet gives a `<link>` tag and a module a `<script type="module">`
	 * tag.
	 *
	 * @param string $entry the entry point path, optionally `owner:path`
	 *
	 * @throws InvalidAssetNameException      when the name is malformed
	 * @throws AssetProviderNotFoundException when a pinned owner does not exist
	 * @throws AssetNotFoundException         when no owner publishes the entry point
	 */
	public function assetEntrypoint(string $entry): string;

	/**
	 * The import map for the document being built.
	 *
	 * One `<script type="importmap">` tag holding every owner's declared
	 * plain names, in the order the owners are asked, to be written out before
	 * any module script. An empty string when nothing is declared.
	 *
	 * @throws InvalidAssetImportsException when a declaration file is malformed
	 * @throws AssetNotFoundException       when a declared target is not published
	 */
	public function importMap(): string;

	/**
	 * The address of a plain path, such as a file or a direct link, in
	 * contrast to {@link self::url()} which takes the name of a route.
	 *
	 * @param string                   $path  the path to resolve, typically starting with `/`
	 * @param array<int|string, mixed> $query the query parametrs
	 * @param Type                     $type  the URL type, default relative
	 */
	public function path(string $path, array $query = [], Type $type = Type::Relative): string;

	/**
	 * The address of the request being handled.
	 *
	 * Named for what it returns, where {@see self::url()} and
	 * {@see self::path()} are named for what they are given: those two build
	 * an address from a route name or a fixed path, and this one has no such
	 * argument to be named after. The `Url` ending also keeps it apart from
	 * the template this class already tracks as "current".
	 *
	 * Unlike the other two, nothing here is chosen by the caller: the answer
	 * is whatever was asked for. That makes it a value belonging to the
	 * request rather than a result of its arguments, which is why it comes
	 * from a separate service instead of the address builder.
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
	 * The address of the page that referred to this one.
	 *
	 * Gives `null` when there is no page this site should link back to: a
	 * direct visit has none, privacy settings or `Referrer-Policy` may hide
	 * it, or it may name another site. That last case is dropped instead of
	 * returned, so a template that links to this value cannot be made to
	 * point off-site by whoever sent the request.
	 *
	 * There is no history behind this: the value is the request's `Referer`
	 * header and nothing more. A null is the ordinary answer on a direct
	 * visit, not a failure.
	 *
	 * @param Type $type the url type, default relative
	 */
	public function previousUrl(Type $type = Type::Relative): ?string;
}
