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
  Container/            # PhpDiBuilder
  Container/Definitions/# Console, Event, Http, Logging definition groups
  Contract/             # ExtensionInterface, ServiceInterface, BootstrapperInterface,
                        # definition groups, error handler, escaper
  Environment/
  Event/                # LeagueDomainEventPublisher (PSR-14 bridge)
  Helper/               # Escaper
  Kernel/               # Http + Console kernels
  Provider/             # Service (the base service provider)
  Service/              # Application, Config, SymfonyAsciiSlugify, SymfonyUlidGenerator
  ValueObject/          # Owner, AssetName — asset identity/parsing, kept in
                        # Infrastructure because its validation raises Infrastructure
                        # exceptions and it feeds Infrastructure services.
                        # TemplateSource — one source of the template resolution
                        # (a templates path); ResolvedTemplate — the answer:
                        # the supplying source plus the file. The template-side
                        # counterparts of the asset VOs above
```

## Conventions

- Namespace `Webify\Base\*` (autoload `Webify\Base\` → `src/`); tests `Webify\Base\Test\` → `test/`.
- Two provider styles: `ServiceInterface::getDefinitions()` (pre-build) and
  `BootstrapperInterface::bootstrap()` (post-build).
- Extension entry points implement `ExtensionInterface`.
- ARCHITECTURE IS ENFORCED by PHPat (`test/Architecture/ArchitectureSpec.php`):
  dependency direction must be Domain → Application → Infrastructure.
- VOs immutable + `fromNative()`/`toNative()` (string-backed enums allowed); aggregates extend `AggregateRoot`.

## Comment rules

Every comment in this package follows the project rules in
[`docs/comment-rules.md`](../../docs/comment-rules.md): a comment says what the
code does and why it exists, in plain words a non-programmer can follow. A
comment that only restates the code is deleted.

## Notes

- **A theme is its `theme.json`.** The manifest carries the theme's identity
  (id/name/version), its `layout` name, and the PHP it declares: an optional
  `serviceProvider` class — a `ServiceInterface` built with no constructor
  arguments, failing loudly when the class cannot be resolved. The application
  configures a theme by **id** (or a directory path), never a class name: the
  `ThemeFactory` locates the id under the themes directory by matching each
  manifest's `id` (only the chosen manifest is validated), and the generic
  `Theme` here is the only theme class in existence. This package owns the
  theming contracts and the extension-agnostic parts:
  `ThemeInterface`/`ThemeFactory`/`Theme\Resolver`, `Theme\ConfigInterface`, the
  asset contracts (`Provider\AssetsInterface`, `Assets\PipelineInterface`,
  `Assets\PublisherInterface`, `Assets\OwnerRegistryInterface`,
  `Assets\ImportMapInterface`), and `ViewInterface`/`View`.
- Deliberately **not** in this package: any build tool. There is no bundler in the stack at
  all: an owner ships plain files under its conventional `assets/` directory and the kernel's
  `NativeModulePipeline` serves them — URLs with `?v=` cache-busting, `<link>` for `.css`
  and `<script type="module">` for `.js`. An owner that builds elsewhere (any bundler it likes)
  commits or releases the output under `assets/`; the pipeline only copies files, so it never
  needs to know how they were produced. Keep the kernel free of bundler-specific types, flags
  or vocabulary.
- **Assets resolve through the same ladder as templates, and ownership is pinned, not scoped
  (DP11 retired).** `asset()`/`assetEntrypoint()` take an asset name, never a provider.
  Unpinned, `foo.css` walks `OwnerRegistryInterface::ladder()` — application, active
  theme, default theme, configured extensions — and commits to the first owner that actually
  publishes the file (`PipelineInterface::has()`), so the application overrides the theme,
  the theme overrides the default theme, and all of them override an extension. Pinned,
  `canvas:foo.css` names one owner by id and resolves there only: an unknown id raises
  `AssetProviderNotFoundException` and a missing file `AssetNotFoundException`, never a silent
  fallback to another owner shipping the same path. The template that renders a file no longer
  decides where its assets come from. An extension that ships assets implements
  `getAssetsProvider()`; one that ships none declares none.
- **An asset name is `owner:path`, and an owner id is a slug** (`app`, `canvas`, `ext-admin`);
  the id is what a pin names and the only input to the published directory — see
  `AssetName`/`Owner`. User-supplied names are validated, not trusted: an id outside the
  slug charset or a path that climbs (`..`) is refused rather than resolved.
- **The published directory is an opaque hash of the owner id alone** — `Owner::directory()`,
  the single hashing policy: crc32 of the id, six hex chars (`Hash::identity()`). Never id, name
  or version joined together: the directory stays put across asset edits and version bumps, so
  an upgrade reconciles the same directory (the publisher's digest notices the content change)
  instead of orphaning one per release, and a URL never advertises which theme or extension
  produced it. Only a change to the owner id moves the directory; `rm -rf public/assets/*`
  clears whatever an earlier id left behind.
- **An owner's assets are a convention, not a declaration.** The kernel discovers
  `<package-root>/assets/` for every owner — the application, the active theme, the default
  theme and each configured extension — and backs it with a `DirectoryProvider`; an
  owner that ships no such directory is simply skipped. Nothing in `theme.json` or
  `ExtensionInterface` declares assets: there is no `vite` section, no `dist/` existence check
  and no "declared but never built" failure mode, because there is no build. `assets.php`
  (the import map) and dotfiles live in that directory but are never published into the web
  root.
- **Publishing is a command, not a request step (DP4).** The kernel performs **zero** filesystem
  work at bootstrap: `Service` only contributes container definitions and has no `bootstrap()`.
  The application's `assets:publish` command walks `OwnerRegistryInterface::ladder()` —
  the app's provider, the active theme, the default theme and every configured extension — and
  publishes each in turn through `PublisherInterface`, so discovery and runtime resolution
  share one ladder. Run it after installing and after building a theme's assets — a
  deployment that skips it serves only what an earlier publish left in `public/assets/<hash>/`.
- URL generation and the URL of the request are **two services on purpose**.
  `Url\GeneratorInterface` is a pure function of its arguments and works anywhere;
  `Url\CurrentInterface` reads mutable state belonging to the request in flight and means
  nothing in the console or a queue worker, where `current()` throws rather than inventing
  an answer. Do not fold them together: that is what forces every caller to answer "which
  URL is current?" even when generating a route URL.
- `CurrentRequestInterface` is **read-only by design** — the write lives on a separate
  `CurrentRequestWriterInterface`, implemented by `CurrentRequest` and given only to
  `CaptureCurrentRequest`, which the router stack runs first. Nothing else is wired to the
  concrete holder, and a PHPat rule rejects any other class that names it.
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
  **generated from a route** does not. That is why `Url\BaseInterface` has both `toNative()`
  (with prefix) and `toOrigin()` (without): passing a request path to `toNative()` yields
  `/cms/cms/blog`. Use `toOrigin()` for anything derived from the incoming URI.
- `previous()` returns `?string`, and null is an ordinary outcome — no referring page on a
  direct visit, a header withheld by privacy settings or `Referrer-Policy`. It validates the
  referer's scheme, host and effective port against the live request and drops a mismatch
  instead of returning it: the header is chosen by whoever sent the request, so returning an
  off-site referer would leave any caller redirecting to it an open redirect. Never treat a
  null from it as an error.
- `Url\Scheme` enumerates the schemes an **installation is configured to speak**, which is a
  closed set — it is not "every scheme that exists". It owns the config default (including
  correcting a misspelt `defaultUrlScheme`) and the 80/443 port map. Protocol-relative output
  is deliberately absent from it: that is a shape of URL, and `Url\Type::NetworkPath` already
  says so.
- **Never resolve a request's or a header's scheme through `Url\Scheme`.** Comparing
  `Url\Scheme::tryFrom($a) === Url\Scheme::tryFrom($b)` makes every unrecognised scheme collapse
  to the same value, so `gopher://evil.test/x` on a request served over `ftp://` compares
  *equal* and `previous()` hands back an off-origin path. Wire schemes are arbitrary and must
  be compared as strings; the enum is for configured values only. `Url\Base` makes the same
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
- One set of sources, first file wins — and **this package owns the walk**. A **view**
  resolves over the configured sources, highest priority first: application → active theme →
  default theme → configured extensions, in config order, through `Template\ResolverInterface`
  (bound beside its asset twin, `OwnerRegistryInterface`). A leading `/` is tolerance,
  not a mode — `'/home'` and `'home'` are the same request — and `render()` has no `$extension`
  parameter; resolution is global. The app and the themes therefore override every extension;
  a same-path collision between two extensions resolves by config order (the first listed
  wins). The **file suffix is the renderer's**, passed in on every resolve call: this package
  never assumes an extension (Canvas passes `.php`), so another engine inherits the standard
  instead of reimplementing it. A renderer only escapes the standard by an explicit
  app-level rebinding of the resolver (the composition root) — never by a theme quietly
  resolving its own way.
- A **fragment is local, full stop** — resolved relative to the file that asks for it, with no
  root and no fallback sources, and therefore **not overridable by an extension or theme**. That
  is the accepted price of a fragment belonging to its includer: a shared partial means the same
  thing everywhere it appears. Fragment assets are inherited from the enclosing template. A `..`
  segment or leading `/` is refused, and a fragment asked for with nothing being rendered raises
  `PartialWithoutTemplateException`.
- A **layout is a render argument, not a view property.** `Template\Layout::Theme` (the default) wraps
  the view in the active theme's declared layout (its `theme.json` `layout` name), resolved
  inside the theme only — a same-path file elsewhere cannot shadow it. `Template\Layout::None` renders
  bare. A `string` names a layout in the fixed `layouts/` folder, in mixed form: top-level bare
  (`'main'` → inside `layouts/`), namespaced explicit (`'admin/layouts/main'` → from the
  templates root), a leading `/` stripped — each appended with the renderer's own suffix, and
  a namespaced name missing the `layouts/` segment refused so a layout name cannot address a
  view (`Template\ResolverInterface::resolveLayout()` owns all of this). A named layout
  resolves owner → active theme → default theme, then `TemplateNotFoundException`. Passing
  the layout on each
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
composer analyse       # PHPStan level 10
composer sniff         # PHP-CS-Fixer dry-run
composer code-check    # analyse + sniff
composer code-format   # PHP-CS-Fixer fix
```