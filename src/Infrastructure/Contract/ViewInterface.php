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

use Webify\Base\Infrastructure\Exception\{CurrentUrlUnavailableException, NestedRenderException};

/**
 * Contract for view.
 */
interface ViewInterface
{
	/**
	 * Renders a complete document: the view, wrapped in the given layout.
	 *
	 * Call this from a controller. Call {@see self::partial()} from a template —
	 * a layout is already being produced by then, and starting a second one would
	 * embed a whole document inside the first. Doing so raises
	 * {@see NestedRenderException}.
	 *
	 * The layout applies to this document alone: a later, unrelated render in the
	 * same process — an error page after a controller's page failed, say — starts
	 * without one.
	 *
	 * @param string               $template the view path or name, file extension not required
	 * @param array<string, mixed> $data     the data to pass to the view
	 * @param Layout|string        $layout   how the view is wrapped; defaults to the active theme's layout
	 *
	 * @throws NestedRenderException when called from inside a
	 *                               template that is being rendered
	 */
	public function render(string $template, array $data = [], Layout|string $layout = Layout::Theme): string;

	/**
	 * Renders a fragment of markup, resolved relative to the file that asks for it.
	 *
	 * The path is resolved against the directory of the template currently being
	 * rendered and nothing else: no root, no fallback ladder, and no template-map
	 * override. A fragment is therefore private to the context that owns it, which
	 * means an extension cannot override a fragment the way it overrides a page — that
	 * is the price of a fragment belonging to whoever included it, and it is also what
	 * makes a shared partial mean the same thing everywhere it appears.
	 *
	 * There is no layout parameter, and no layout is consulted: a fragment is rendered
	 * bare, so a document cannot end up nested inside the document already being built.
	 * That makes this the only way to compose markup from inside a template.
	 *
	 * The fragment sees exactly the data it is given plus `$view`. It does not
	 * inherit the enclosing template's variables, so what a fragment renders from
	 * is stated at the call site instead of depending on what happens to be in
	 * scope around it.
	 *
	 * Assets are inherited rather than resolved: a fragment uses the asset provider of
	 * the template that included it, which is the owner that put the fragment on the
	 * page in the first place.
	 *
	 * @param string               $template the fragment path, relative to the directory of the
	 *                                       template asking for it, file extension not required
	 * @param array<string, mixed> $data     the data the fragment renders from
	 */
	public function partial(string $template, array $data = []): string;

	/**
	 * Registers a script block for the layout of the document being rendered.
	 *
	 * A template states the script it needs instead of writing a `<script>` tag
	 * into its own output. That matters beyond tidiness: script elements
	 * introduced through `innerHTML` never execute, so markup carrying its own
	 * inline scripts cannot be swapped into a page that is already open. The
	 * layout emits these blocks as real script elements, which a client-side
	 * navigation library will run.
	 *
	 * The blocks are emitted once each, in registration order, and only to the
	 * layout of the {@see self::render()} call they were registered during, so
	 * rendering a second document in the same process starts from a clean slate.
	 *
	 * @param string      $code the script body, without the surrounding tag
	 * @param null|string $key  identity used to deduplicate; defaults to `$code`,
	 *                          so registering the same body twice emits it once
	 */
	public function pushScript(string $code, ?string $key = null): void;

	/**
	 * The script blocks registered so far, each once, in registration order.
	 *
	 * @return list<string>
	 */
	public function scripts(): array;

	/**
	 * Registers a style block for the layout of the document being rendered.
	 *
	 * The counterpart of {@see self::pushScript()}, and the reason a template that
	 * is swapped into an open page can bring its styling with it.
	 *
	 * @param string      $code the style body, without the surrounding tag
	 * @param null|string $key  identity used to deduplicate; defaults to `$code`
	 */
	public function pushStyle(string $code, ?string $key = null): void;

	/**
	 * The style blocks registered so far, each once, in registration order.
	 *
	 * @return list<string>
	 */
	public function styles(): array;

	/**
	 * Helper method to resolve a name route URL.
	 *
	 * @param string            $name       the name to get the route
	 * @param array<int|string> $parameters route values to substitute into placeholders; any
	 *                                      parameter that does not match a placeholder is
	 *                                      appended as a query string parameter
	 * @param UrlType           $type       the url type, default relative
	 */
	public function url(string $name, array $parameters = [], UrlType $type = UrlType::Relative): string;

	/**
	 * Helper method to resolve asset file Url.
	 *
	 * @param string                       $file     asset file or file path
	 * @param null|AssetsProviderInterface $provider optional provider owning the
	 *                                               file, defaults to the
	 *                                               current template's owner
	 */
	public function asset(string $file, ?AssetsProviderInterface $provider = null): string;

	/**
	 * Helper method to resolve asset entrypoint Url.
	 *
	 * @param string                       $entry    the build entry point
	 * @param null|AssetsProviderInterface $provider optional provider owning the
	 *                                               entry, defaults to the
	 *                                               current template's owner
	 */
	public function assetEntrypoint(string $entry, ?AssetsProviderInterface $provider = null): string;

	/**
	 * Helper method to resolve a plain path-based URL (e.g. a static asset or a
	 * direct path), in contrast to {@link self::url()} which resolves a named route.
	 *
	 * @param string                   $path  the path to resolve, typically starting with `/`
	 * @param array<int|string, mixed> $query the query parametrs
	 * @param UrlType                  $type  the URL type, default relative
	 */
	public function path(string $path, array $query = [], UrlType $type = UrlType::Relative): string;

	/**
	 * Resolves the URL of the request being handled.
	 *
	 * Named for what it returns, where {@see self::url()} and {@see self::path()} are
	 * named for what they are given: those two generate from a route name or a literal
	 * path, and this one has no argument of that kind to be named after. The `Url`
	 * suffix is also what keeps it distinct from the template this class already tracks
	 * as "current".
	 *
	 * Unlike {@see self::url()} and {@see self::path()}, nothing about this one is
	 * chosen by the caller: the answer is whatever was requested. That makes it a
	 * request-time value and not a pure function of its arguments, which is why it
	 * is reached through a separate service rather than through the URL generator.
	 *
	 * The path comes from the request as it arrived, so an application mounted
	 * below a subdirectory already includes that prefix and is not given it twice.
	 *
	 * @param UrlType $type      the url type, default relative
	 * @param bool    $withQuery whether to keep the query string, default true
	 *
	 * @throws CurrentUrlUnavailableException when there is no request being
	 *                                        handled — the console, or a queue
	 *                                        worker rendering mail
	 */
	public function currentUrl(UrlType $type = UrlType::Relative, bool $withQuery = true): string;

	/**
	 * Resolves the URL of the page that referred to this one.
	 *
	 * Returns `null` when there is no such page this application should link back
	 * to: no referring page on a direct visit, a header withheld by privacy
	 * settings or by `Referrer-Policy`, or one naming another origin. That last
	 * case is dropped rather than returned, so a template linking to this value
	 * cannot be made to point off-site by whoever sent the request.
	 *
	 * There is no history stack behind this: the value is the request's `Referer`
	 * header, and nothing more. A null is the ordinary outcome on a direct visit,
	 * not a failure.
	 *
	 * @param UrlType $type the url type, default relative
	 */
	public function previousUrl(UrlType $type = UrlType::Relative): ?string;
}
