# WebifyCMS Base Extension (shared-kernel)

Package `webifycms/ext-base` (composer type `webifycms-extension`). The foundation
layer of WebifyCMS. Every other extension depends on it. It is NOT a standalone
application — it provides the bootstrap lifecycle, domain building blocks, the
infrastructure stack, the HTML template engine, and the contracts that make
extensions composable.

## Layout

```
src/Application/        # application layer: Assets/{ProviderInterface, PublisherInterface,
                        #   ProviderQueryInterface, PublishAssetsAction, PublishAssetsResult}
                        #   and Service/ConfigInterface
src/Contract/           # shared contracts: Collection, Translation, Exception, helpers,
                        #   Html/SafeHtml (the only acceptable input to a raw-HTML binding)
src/Domain/
  Contract/             # Authorization, Authentication, Identity
  Entity/AggregateRoot.php
  Event/                # DomainEventInterface, DomainEventPublisherInterface
  Exception/
  Service/              # SlugifyInterface, UlidGeneratorInterface
  ValueObject/          # AggregateId, Email, Slug, DateTime, SecureToken
src/Infrastructure/
  Container/            # PhpDiBuilder
  Container/Definitions/# Console, Event, Http, Logging definition groups
  Contract/             # ExtensionInterface, ServiceInterface, definition groups,
                        # HttpBootstrapperInterface, ConsoleBootstrapperInterface,
                        # error handler, escaper,
                        # Assets/{ImportMapInterface, OwnerRegistryInterface,
                        #   PipelineInterface, WatcherInterface},
                        # File/WatcherInterface, Signal/StopSignalInterface,
                        # Template/{RendererInterface, ResolverInterface, LayoutSelection,
                        #   LayoutResolverInterface, DocumentInjectorInterface}
  Environment/
  Event/                # LeagueDomainEventPublisher (PSR-14 bridge)
  Exception/            # includes LayoutNotFoundException, InvalidLayoutIdentifierException,
                        #   InvalidThemeLayoutException, TemplateBindingException
  Helper/               # Escaper
  Kernel/               # Http + Console kernels
  Presentation/
    Console/Command/    # PublishAssets, ClearCache, WarmCache, ValidateTheme, WatchAssets
  Provider/             # Service (the base service provider)
  Service/
    Template/           # the HTML engine: HtmlRenderer, DocumentParser, RegionComposer,
                        #   PartialIncluder, DataBinder, NodeOrigin, LayoutResolver,
                        #   Binding/{PathExpression, RepeatExpression,
                        #   ValueReader}, Resolver
    Assets/             # OwnerRegistry, Publisher, NativeModulePipeline, ImportMap,
                        #   Watcher (republishes when a published file changes),
                        #   AssetReferenceRewriter, ImportMapDocumentInjector,
                        #   CompositeDocumentInjector
    File/               # Watcher (reports that a file changed; knows nothing
                        #   about assets)
    Theme/              # Theme\Config, Loader, Resolver
    View/               # View (the controller-facing facade)
    Signal/             # StopSignal (remembers Ctrl+C for long-running work)
    Url/, Application.php, Config.php, Routing/LeagueRouter.php, ...
  Theme/                # Theme, ThemeManifestValidator, ThemeFactory
  ValueObject/          # Owner, AssetName, TemplateSource, ResolvedTemplate,
                        #   LayoutIdentifier, LayoutDefinition, ResolvedLayout
```

## Conventions

- Namespace `Webify\Base\*` (autoload `Webify\Base\` → `src/`); tests `Webify\Base\Test\` → `test/`.
- Two provider styles: `ServiceInterface::getDefinitions()` (pre-build) and
  `HttpBootstrapperInterface::bootstrap()` / `ConsoleBootstrapperInterface::bootstrap()` (post-build).
- Extension entry points implement `ExtensionInterface`.
- ARCHITECTURE IS ENFORCED by PHPat (`test/Architecture/ArchitectureSpec.php`):
  dependency direction must be Domain → Application → Infrastructure.
- Kernel commands are added by `Infrastructure\Bootstrap\RegisterConsoleCommands`,
  which is registered by `Application` itself: it lists command class names and
  the container builds each one, so a command's dependencies stay in its
  constructor. A site or an extension adds its own commands the same way, from
  its own console bootstrapper — names only, never dependencies.
- A bootstrapper can be registered by class name instead of an object; the
  application then builds it only after the entry point is known, so a console
  bootstrapper is not even created while answering a web request. Keep
  bootstrapper constructors empty and read what you need from the container in
  `bootstrap()`: a constructor that does work charges every request, because
  objects passed in by hand are created as soon as they are registered.
- VOs immutable + `fromNative()`/`toNative()` (string-backed enums allowed); aggregates extend `AggregateRoot`.

## Comment rules

Every comment in this package follows the project rules in
[`docs/comment-rules.md`](../../docs/comment-rules.md): a comment says what the
code does and why it exists, in plain words a non-programmer can follow. A
comment that only restates the code is deleted.

## Notes: templates and layouts

- **A theme is its `theme.json`.** The manifest carries identity (id/name/version)
  and `layouts`; it declares no PHP. There is no `serviceProvider` and no `layout`
  key any more — a theme contributes **no container definitions**, because the
  renderer, the asset rewriting and the injectors belong to the kernel. The
  application configures a theme by **id** (or a directory path), never a class
  name; `ThemeFactory` locates the id by matching each manifest's `id` (only the
  chosen manifest is validated).
- **A layout is one entry in `layouts` and one complete HTML document.** Each
  entry has an `identifier` (a slug, unique), a `file` under the theme's
  `templates/` (must exist, end in `.html`, may not climb out), a non-empty
  `regions` list, optional `templateTypes` and `requiredData`, and a `default`
  flag — exactly one entry must be `true`. `ThemeManifestValidator` reads the
  layout file and refuses a region named in only one place, in either direction
  (`document-head` is exempt). `requiredData` lists unique dotted paths the
  shared layout needs from the controller. The manifest is the only authority on
  layouts: no application file and no extension can supply one, because a layout
  is the theme's identity.
- **The layout is chosen per render**, not per theme:
  `LayoutSelection::Auto` → the manifest default; a `string` → that identifier
  (`LayoutResolver`); `LayoutSelection::None` → no layout at all, because the
  template is already a complete document. A name the theme does not offer is an
  error while debugging and a logged warning plus the default in production — a
  stored name must not take a public page down.
- **Layout data is checked before binding.** `LayoutResolver` carries the
  manifest's `requiredData` onto the chosen layout; `LayoutDataGuard` looks for
  each path in the controller's data. A missing path is reported while
  debugging and logged as a warning in production, where the page still renders.
- **A template is plain HTML.** `HtmlRenderer` parses it (and its layout) with
  `Dom\HTMLDocument`; nothing is executed. A template under a layout fills the
  layout's regions; under `None` it is the whole document. The renderer passes
  `.html` to `ResolverInterface::resolveView()`, so the resolver still knows
  nothing about file contents.
- **The pipeline order is fixed** (see `HtmlRenderer`): resolve → check the
  layout's required data → rewrite each file's `assets/…` references against its
  own package → compose regions → includes → conditions → repeats →
  text/attribute bindings → remove preview nodes → strip `data-webify-*` → run
  injectors → serialize. Rewriting before anything moves is what keeps an
  owner's assets with the owner's markup; includes before binding is what lets a
  partial read the page's data.
- **Regions**: a lane marked `data-webify-region` in a layout keeps its preview
  content when the file is opened directly and loses it on a render. A template
  fills it with `data-webify-fill`; the element moves with its whole subtree and
  keeps its own attribute. A fill must be a direct child of `<head>` or `<body>`:
  a nested or wrapped fill is reported while debugging and ignored in
  production, where the element stays in place. A template that fills nothing
  sends its ordinary top-level nodes to `content`. `document-head` is reserved:
  the layout marks its `<title>` with it, and a template replaces it with its own
  marked `<head>` nodes; unmarked head nodes of a template are not copied.
- **Partials** are `data-webify-include="name"` → `partials/name.html` through the
  normal sources, so unlike the old `partial()`, a partial **is** overridable. On
  a normal element the element stays and its children are replaced; on a
  `<template>` the template itself is replaced (the only binding allowed on one).
  Includes are depth-first, cycle-checked by resolved path, capped at 16, and a
  missing partial is a hard error in every environment.
- **The attribute language is closed**: `text`, `html`, `attr-*`, `each`, `if`,
  `unless`, `include`, `region`, `fill`, `preview`. Paths are dot notation only —
  no comparisons, arithmetic, filters or calls; a value that needs working out is
  computed by the controller. `data-webify-html` accepts only a
  `Webify\Base\Contract\Html\SafeHtml`; a plain string is refused in every
  environment. Untrusted markup is cleaned through
  `Contract\Html\HtmlSanitizerInterface` before it is wrapped; the implementation
  removes active tags, attributes, addresses and injected binding attributes.
  Any other `data-webify-*` attribute is an error while debugging and
  stripped in production. `data-webify-attr-*` may write only a closed set of
  inert HTML and SVG names; code-running names and unsupported names are refused
  while debugging and skipped with a warning in production. Written addresses
  are checked too: relative paths, `http`/`https` and `mailto`/`tel` in `href`
  are allowed, while hidden control characters are removed before the scheme is
  read. A refresh header's `content` and any binding on or inside a raw-text
  element (`script`, `style`, `xmp`, `iframe`, `noembed`, `noframes`, `plaintext`,
  `noscript`) are refused in the same way. `DataBinder` walks element by element
  (conditions → repeat → text/attributes → children) so a repeated item reads
  its own scope.
- **The error page is not special-cased.** It is a template resolved through the
  normal sources and rendered with `LayoutSelection::None`. The active theme
  supplies Canvas's designed `error.html`, and the application or an extension may
  override it.
- **One set of sources, first file wins** — application → active theme → default
  theme → configured extensions, in config order, through
  `Template\ResolverInterface` (bound beside its asset twin,
  `OwnerRegistryInterface`). A leading `/` is tolerance, not a mode — `'/home'`
  and `'home'` are the same request — and `render()` has no `$extension`
  parameter. The suffix belongs to the renderer, so another engine inherits the
  standard instead of reimplementing it.
- `ViewInterface::render($template, $data, $layout)` is the **only** way in from a
  controller; there is no `partial()`, no `pushScript()`/`pushStyle()` and no
  `importMap()` for a template to call. The import map is injected into the
  document by `ImportMapDocumentInjector`, and the injector list stays closed.

## Notes: assets

- **An owner's assets are a convention, not a declaration.** The kernel discovers
  `<package-root>/assets/` for every owner — the application, the active theme,
  the default theme and each configured extension — and backs it with a
  `DirectoryProvider`; an owner that ships no such directory is simply skipped.
  Nothing in `theme.json` or `ExtensionInterface` declares assets: there is no
  `vite` section and no "declared but never built" failure mode, because there is
  no build. `imports.json` (the import map) and dotfiles live in that directory
  but are never published into the web root, and the publisher skips any file a
  PHP-enabled host could execute.
- **A template reference is a plain path.** `assets/css/main.css` in a file is
  rewritten by `AssetReferenceRewriter` against **the package that wrote that
  file**, before any node moves between documents. The whole post-prefix
  reference — query and fragment included — goes to `PipelineInterface`, which
  owns the `?v=` content hash. Static `srcset` and `imagesrcset` candidates are
  rewritten the same way while their size descriptors stay as written; they
  cannot be data-bound in v1. `assets/…` is the only rewritten form, and a value
  written by `data-webify-attr-*` is already final. There is no template-side
  asset helper, and a missing file is `AssetNotFoundException` in every
  environment.
- **Assets resolve through the same ladder as templates, and ownership is pinned,
  not scoped.** `ViewInterface::asset()` takes a name, never a provider. Unpinned,
  `foo.css` walks `OwnerRegistryInterface::ladder()` and commits to the first owner
  that actually publishes the file, so the application overrides the theme, the
  theme the default theme, and all of them an extension. Pinned, `canvas:foo.css`
  names one owner by id and resolves there only: an unknown id raises
  `AssetProviderNotFoundException` and a missing file `AssetNotFoundException`,
  never a silent fallback.
- **An asset name is `owner:path`, and an owner id is a slug** (`app`, `canvas`,
  `ext-admin`); the id is what a pin names and the only input to the published
  directory — see `Assets\Name`/`Owner`. User-supplied names are validated, not
  trusted: an id outside the slug charset or a path that climbs (`..`) is refused.
- **The published directory is an opaque hash of the owner id alone** —
  `Owner::directory()`, the single hashing policy: crc32 of the id, six hex chars
  (`Hash::identity()`). Never id, name and version joined: the directory stays put
  across asset edits and version bumps, so an upgrade reconciles the same
  directory instead of orphaning one per release, and a URL never advertises which
  theme or extension produced it. Only a change to the owner id moves the
  directory.
- **Publishing is a command, not a request step.** The kernel performs **zero**
  filesystem work at bootstrap. The kernel's `assets:publish` command runs
  `Application\Assets\PublishAssetsAction`, which asks `ProviderQueryInterface`
  for `OwnerRegistryInterface::ladder()` and publishes each owner through
  `Application\Assets\PublisherInterface`, so discovery and runtime resolution
  share one ladder. A deployment that skips it serves only what an earlier
  publish left in `public/assets/<hash>/`.
- **Watching is that command in a loop, in two pieces.** `File\Watcher` notices
  that a file changed: it compares sizes and edit times before and after a 700 ms
  wait, and knows nothing about assets — it takes the folders, a callback and an
  optional "which files count" filter. `Assets\Watcher` supplies all three:
  the folders come from the same `ProviderQueryInterface` the publisher uses (so
  an extension's assets are watched too), the filter is the publisher's own set
  (`imports.json`, dotfiles and script extensions never count), and the callback
  runs `PublishAssetsAction`. It only runs while developing. The loop ends on
  Ctrl+C through `Signal\StopSignal`; the command prints what happened, so a
  change to the wording cannot change the behaviour. Neither watcher finishes on
  its own, so neither may be reached from a web request: a PHPat rule rejects any
  controller, HTTP kernel or HTTP bootstrapper that names a watcher or the stop
  signal. The stop signal is not a console contract even though only the console
  uses it today — it reads PHP's process signals (`pcntl`), so a queue worker
  could use the same loop.
- **The import map is injected, not printed.** `ImportMap` merges every owner's
  `imports.json` in ladder order (first declaration wins) and resolves each target
  through the pipeline; `ImportMapDocumentInjector` adds one
  `<script type="importmap">` to `<head>`, and nothing when no owner declares
  anything. `CompositeDocumentInjector` is what the renderer calls.

## Notes: URLs and requests

- URL generation and the URL of the request are **two services on purpose**.
  `Url\GeneratorInterface` is a pure function of its arguments and works anywhere;
  `Url\CurrentInterface` reads mutable state belonging to the request in flight and
  means nothing in the console or a queue worker, where `current()` throws rather
  than inventing an answer.
- `CurrentRequestInterface` is **read-only by design** — the write lives on a
  separate `CurrentRequestWriterInterface`, implemented by `CurrentRequest` and
  given only to `CaptureCurrentRequest`, which the router stack runs first.
  Nothing else is wired to the concrete holder, and a PHPat rule rejects any other
  class that names it.
- **Group prefixes are composed by the router adapter, not by league.**
  `LeagueRouter::group()` normalizes the configured prefix and runs the callback
  against a child adapter carrying the composed scope, so `admin`, `/admin` and
  `admin/` all reach the same paths and a nested group cannot apply a prefix
  twice. A caller that needs to know whether the request is the administration
  compares its configured prefix against the request path **on segment
  boundaries** (`/admin/users` is the administration, `/administrator` is not).
- A path taken from the **request** already carries the subdirectory prefix; a path
  **generated from a route** does not. `Url\BaseInterface` therefore has both
  `toNative()` (with prefix) and `toOrigin()` (without): passing a request path to
  `toNative()` yields `/cms/cms/blog`.
- `previous()` returns `?string`, and null is an ordinary outcome — no referring
  page, a withheld header, `Referrer-Policy`. It validates the referer's scheme,
  host and effective port against the live request and drops a mismatch instead of
  returning it, because the header is chosen by whoever sent the request. Never
  treat a null from it as an error.
- `Url\Scheme` enumerates the schemes an **installation is configured to speak**, a
  closed set. It owns the config default (including correcting a misspelt
  `defaultUrlScheme`) and the 80/443 port map. Protocol-relative output is
  deliberately absent: that is a shape of URL, and `Url\Type::NetworkPath` says so.
- **Never resolve a request's or a header's scheme through `Url\Scheme`.** Making
  every unrecognised scheme collapse to the same value lets `gopher://evil.test/x`
  compare equal to the request's scheme, so `previous()` hands back an off-origin
  path. Wire schemes are arbitrary and must be compared as strings; the enum is for
  configured values only.

## Verification

```bash
composer test          # PHPUnit (incl. architecture spec)
composer analyse       # PHPStan level 10
composer sniff         # PHP-CS-Fixer dry-run
composer code-check    # analyse + sniff
composer code-format   # PHP-CS-Fixer fix
```
