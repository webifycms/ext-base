# WebifyCMS Base Extension (shared-kernel)

Package `webifycms/ext-base` (composer type `webifycms-extension`). The foundation
layer of WebifyCMS. Every other extension depends on it. It is NOT a standalone
application — it provides the bootstrap lifecycle, domain building blocks, the
infrastructure stack, and the contracts that make extensions composable.

## Layout

```
src/Application/        # application-layer service contracts (ConfigInterface)
src/Contract/           # shared contracts: Collection, Translation, Exception, helpers
src/Domain/
  Contract/             # Authorization, Authentication, Identity
  Entity/AggregateRoot.php
  Event/                # DomainEventInterface, DomainEventPublisherInterface
  Exception/
  Service/              # SlugifyInterface, UlidGeneratorInterface
  ValueObject/          # AggregateId, Email, Slug, DateTime, SecureToken
src/Infrastructure/
  Container/            # PhpDiContainerBuilder
  Container/Definitions/# Console, Event, Http, Logging definition groups
  Contract/             # ExtensionInterface, ServiceProviderInterface, bootstrap,
                        # definition groups, error handler, escaper
  Environment/
  Event/                # LeagueDomainEventPublisher (PSR-14 bridge)
  Helper/               # Escaper
  Kernel/               # Http + Console kernels
  Provider/             # BaseServiceProvider
  Service/              # Application, Config, SymfonyAsciiSlugify, SymfonyUlidGenerator
```

## Conventions

- Namespace `Webify\Base\*` (autoload `Webify\Base\` → `src/`); tests `Webify\Base\Test\` → `test/`.
- Two provider styles: `ServiceProviderInterface::getDefinitions()` (pre-build) and
  `BootstrapServiceProviderInterface::bootstrap()` (post-build).
- Extension entry points implement `ExtensionInterface`.
- ARCHITECTURE IS ENFORCED by PHPat (`test/Architecture/ArchitectureSpec.php`):
  dependency direction must be Domain → Application → Infrastructure.
- VOs immutable + `fromNative()`/`toNative()` (string-backed enums allowed); aggregates extend `AggregateRoot`.

## Notes

- **A theme is its `theme.json`.** The manifest carries the theme's identity
  (id/name/version), its `layout` name, and the PHP it declares: an optional
  `serviceProvider` class — a `ServiceProviderInterface` built with no constructor
  arguments, failing loudly when the class cannot be resolved. The application
  configures a theme by **id** (or a directory path), never a class name: the
  `ThemeFactory` locates the id under the themes directory by matching each
  manifest's `id` (only the chosen manifest is validated), and the generic
  `Theme` here is the only theme class in existence. This package owns the
  theming contracts and the extension-agnostic parts:
  `ThemeInterface`/`ThemeFactory`/`ThemeResolver`, `ThemeConfigInterface`, the
  asset contracts (`AssetsProviderInterface`, `AssetsPipelineInterface`,
  `AssetsPublisherInterface`), `AssetsScope`/`AssetsScopeInterface`, and
  `ViewInterface`/`View`.
- Deliberately **not** in this package: any build tool. A theme picks its own bundler, dev
  server and manifest format and registers the pipeline for it (see
  `themes/theme-canvas/src/Service/ViteAssetPipeline.php`). Keep the kernel free of
  bundler-specific types, flags or vocabulary.
- **Each source resolves its own assets; nothing reaches across sources (DP11).** Ownership is
  a property of the **template**, not the request: `PhpRenderer` pushes the owner of each file
  it includes onto `AssetsScopeInterface`, and `asset()`/`assetEntrypoint()` resolve against
  the top of that stack — the provider of the template being rendered. A theme's templates
  resolve against the theme's provider, an extension's against that extension's, the app's
  against the app's. The only override is `asset()`'s explicit `$provider` argument. An
  extension that ships assets implements `getAssetsProvider()`; one that ships none declares
  none.
- **The published directory is named by one identity hash** — `Hash::identity()` (crc32, six
  hex chars) over the provider's identity string, theme's or app's. The directory is the
  version identity; noticing that contents changed is the publisher's reconciliation digest's
  job. When upgrading, `rm -rf public/assets/*` clears directories left by earlier hashes.
- A theme's assets provider is built whenever its manifest declares a `vite` section — with no
  `dist/` existence check — so a theme that declares assets but was never built fails loudly
  at publish or render time, never silently.
- **Publishing is a command, not a request step (DP4).** The kernel performs **zero** filesystem
  work at bootstrap: `BaseService` only contributes container definitions and has no `bootstrap()`.
  The application's `assets:publish` command publishes the active theme's provider, every
  configured extension's provider and the app's own, in that order, through
  `AssetsPublisherInterface`. Run it after installing and after building a theme's assets — a
  deployment that skips it serves only what an earlier publish left in `public/assets/<hash>/`.
- URL generation and the URL of the request are **two services on purpose**.
  `UrlGeneratorInterface` is a pure function of its arguments and works anywhere;
  `CurrentUrlInterface` reads mutable state belonging to the request in flight and means
  nothing in the console or a queue worker, where `current()` throws rather than inventing
  an answer. Do not fold them together: that is what forces every caller to answer "which
  URL is current?" even when generating a route URL.
- `CurrentRequestInterface` is **read-only by design** — `set()` lives on the concrete
  `CurrentRequest` and is reached only by `CaptureCurrentRequest`, which the router stack
  runs first. Nothing resolved through DI can redefine what "the current request" means.
- **Group prefixes are composed by the router adapter, not by league.** `LeagueRouter::group()`
  normalizes the configured prefix and runs the callback against a child adapter carrying the
  composed scope, so `admin`, `/admin` and `admin/` all reach the same paths and a nested group
  cannot apply a prefix twice — there is no league `RouteGroup` to hang middleware from, and
  `Route::setParentGroup()` would otherwise prepend a prefix to an already-composed path.
  A caller that needs to know whether the request is the administration compares its configured
  prefix against the request path **on segment boundaries** (`/admin/users` is the administration,
  `/administrator` is not): a bare `str_starts_with()` cannot tell a segment from a substring, and
  relative against absolute or a subdirectory prefix applied twice are the other ways this goes
  wrong.
- A path taken from the **request** already carries the subdirectory prefix; a path
  **generated from a route** does not. That is why `BaseUrlInterface` has both `toNative()`
  (with prefix) and `toOrigin()` (without): passing a request path to `toNative()` yields
  `/cms/cms/blog`. Use `toOrigin()` for anything derived from the incoming URI.
- `previous()` returns `?string`, and null is an ordinary outcome — no referring page on a
  direct visit, a header withheld by privacy settings or `Referrer-Policy`. It validates the
  referer's scheme, host and effective port against the live request and drops a mismatch
  instead of returning it: the header is chosen by whoever sent the request, so returning an
  off-site referer would leave any caller redirecting to it an open redirect. Never treat a
  null from it as an error.
- `UrlScheme` enumerates the schemes an **installation is configured to speak**, which is a
  closed set — it is not "every scheme that exists". It owns the config default (including
  correcting a misspelt `defaultUrlScheme`) and the 80/443 port map. Protocol-relative output
  is deliberately absent from it: that is a shape of URL, and `UrlType::NetworkPath` already
  says so.
- **Never resolve a request's or a header's scheme through `UrlScheme`.** Comparing
  `UrlScheme::tryFrom($a) === UrlScheme::tryFrom($b)` makes every unrecognised scheme collapse
  to the same value, so `gopher://evil.test/x` on a request served over `ftp://` compares
  *equal* and `previous()` hands back an off-origin path. Wire schemes are arbitrary and must
  be compared as strings; the enum is for configured values only. `BaseUrl` makes the same
  distinction in reverse — a misspelt `defaultUrlScheme` is corrected, because it is a setting
  from a closed set, while a misspelt scheme inside `baseUrl` is rendered verbatim, because it
  is an observation of where the site lives and quietly rewriting it would point a plausible
  URL at the wrong protocol.
- Rendering has two entry points, and the difference is the point. `ViewInterface::render()`
  produces a whole document and takes a layout; `ViewInterface::partial()` produces markup and
  has no way to be given one, so a layout in effect cannot reach a fragment. Templates
  compose with `partial()`; controllers render with `render()`. Calling `render()` from inside
  a template raises `NestedRenderException`: one shared entry point would let a fragment nest a
  complete document inside the one being built — it renders without complaint and is very hard
  to trace. Two methods make that unrepresentable.
- One ladder, first file wins. A **view** resolves over the configured sources, highest
  priority first: application → active theme → default theme → configured extensions, in config
  order. A leading `/` is tolerance, not a mode — `'/home'` and `'home'` are the same request —
  and `render()` has no `$extension` parameter; the ladder is global. The app and the themes
  therefore override every extension; a same-path collision between two extensions resolves by
  config order (the first listed wins).
- A **fragment is local, full stop** — resolved relative to the file that asks for it, with no
  root and no fallback ladder, and therefore **not overridable by an extension or theme**. That
  is the accepted price of a fragment belonging to its includer: a shared partial means the same
  thing everywhere it appears. Fragment assets are inherited from the enclosing template. A `..`
  segment or leading `/` is refused, and a fragment asked for with nothing being rendered raises
  `PartialWithoutTemplateException`.
- A **layout is a render argument, not a view property.** `Layout::Theme` (the default) wraps
  the view in the active theme's declared layout (its `theme.json` `layout` name), resolved
  inside the theme only — a same-path file elsewhere cannot shadow it. `Layout::None` renders
  bare. A `string` names a layout in the fixed `layouts/` folder, in mixed form: top-level bare
  (`'main'` → `layouts/main.php`), namespaced explicit (`'admin/layouts/main'` →
  `admin/layouts/main.php`), a leading `/` stripped. A named layout resolves owner → active
  theme → default theme, then `TemplateNotFoundException`. Passing the layout on each
  `render()` call is what keeps one document's chrome from leaking into whatever renders next in
  the same process — most visibly the error page raised after a controller's page failed.
- `pushScript()`/`pushStyle()` (and their `scripts()`/`styles()` readers) are how a template
  contributes behaviour to its document: deduplicated, emitted in registration order, and
  scoped to the render they were registered during, so two documents rendered in one process
  cannot accumulate each other's. It is also the only way for a fragment to survive being
  swapped into a page already open — a `<script>` written into `innerHTML` markup never
  executes. The render guard is released in a `finally` block, so a throw mid-render cannot
  wedge the next one.

## Verification

```bash
composer test          # PHPUnit (incl. architecture spec)
composer analyse       # PHPStan level 8
composer sniff         # PHP-CS-Fixer dry-run
composer code-check    # analyse + sniff
composer code-format   # PHP-CS-Fixer fix
```