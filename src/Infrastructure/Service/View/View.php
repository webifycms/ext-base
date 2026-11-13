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

namespace Webify\Base\Infrastructure\Service\View;

use Closure;
use Webify\Base\Infrastructure\Contract\Assets\{ImportMapInterface, OwnerRegistryInterface, PipelineInterface};
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Contract\Template\{Layout, RendererInterface};
use Webify\Base\Infrastructure\Contract\Url\{CurrentInterface, GeneratorInterface, Type};
use Webify\Base\Infrastructure\Contract\View\ViewInterface;
use Webify\Base\Infrastructure\Exception\{
	AssetNotFoundException,
	AssetProviderNotFoundException,
	NestedRenderException,
};
use Webify\Base\Infrastructure\ValueObject\Assets\Name;

use function array_values;

/**
 * Implementation of view service.
 */
final class View implements ViewInterface
{
	/**
	 * Whether a document is being rendered right now.
	 *
	 * Templates execute inside {@see self::render()}, so this is what tells a call
	 * made from a template apart from one made by the controller that started it.
	 */
	private bool $rendering = false;

	/**
	 * The style blocks registered for the document being rendered, keyed by identity.
	 *
	 * An ordered map rather than a list, so that registering the same block again
	 * is a no-op while registration order survives.
	 *
	 * @var array<string, string>
	 */
	private array $styles = [];

	/**
	 * The script blocks registered for the document being rendered, keyed by identity.
	 *
	 * @var array<string, string>
	 */
	private array $scripts = [];

	public function __construct(
		private readonly GeneratorInterface $urlGenerator,
		private readonly PipelineInterface $assetPipeline,
		private readonly RendererInterface $renderer,
		private readonly OwnerRegistryInterface $ownerRegistry,
		private readonly ImportMapInterface $importMap,
		private readonly CurrentInterface $currentUrl
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function partial(string $template, array $data = []): string
	{
		$data['view'] = $this;

		// There is nothing to forward: a fragment is resolved beside the template
		// that asked for it and carries no layout of its own, so passing a layout
		// through — as this used to — would give a layout in effect a way to attach
		// itself to a fragment and nest a document inside the one being built.
		return $this->renderer->partial($template, $data);
	}

	/**
	 * {@inheritDoc}
	 */
	public function pushScript(string $code, ?string $key = null): void
	{
		$this->scripts[$key ?? $code] ??= $code;
	}

	/**
	 * {@inheritDoc}
	 */
	public function scripts(): array
	{
		return array_values($this->scripts);
	}

	/**
	 * {@inheritDoc}
	 */
	public function pushStyle(string $code, ?string $key = null): void
	{
		$this->styles[$key ?? $code] ??= $code;
	}

	/**
	 * {@inheritDoc}
	 */
	public function styles(): array
	{
		return array_values($this->styles);
	}

	/**
	 * {@inheritDoc}
	 */
	public function asset(string $name): string
	{
		return $this->resolveAsset(
			$name,
			fn (AssetsInterface $owner, string $path): string => $this->assetPipeline->url($owner, $path)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function path(string $path, array $query = [], Type $type = Type::Relative): string
	{
		return $this->urlGenerator->path($path, $query, $type);
	}

	/**
	 * {@inheritdoc}
	 */
	public function url(string $name, array $parameters = [], Type $type = Type::Relative): string
	{
		return $this->urlGenerator->route($name, $parameters, $type);
	}

	/**
	 * {@inheritDoc}
	 */
	public function assetEntrypoint(string $entry): string
	{
		return $this->resolveAsset(
			$entry,
			fn (AssetsInterface $owner, string $path): string => $this->assetPipeline->entrypoint($owner, $path)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function importMap(): string
	{
		return $this->importMap->render();
	}

	/**
	 * {@inheritDoc}
	 *
	 * The layout is a render argument, not view state: it wraps this one document
	 * and is gone when the call returns, so a later render in the same process —
	 * an error page raised after a controller's page failed — starts fresh rather
	 * than inheriting it.
	 *
	 * @throws NestedRenderException
	 */
	public function render(
		string $template,
		array $data = [],
		Layout|string $layout = Layout::Theme
	): string {
		if ($this->rendering) {
			throw NestedRenderException::reentrantRender($template);
		}

		$data['view'] = $this;
		// Everything a template registers belongs to the document it renders into,
		// so the registration state is taken before the render and put back after.
		// Restoring rather than clearing matters in both directions: a block the
		// controller registered beforehand is still there for the layout, and a
		// block registered by this document does not follow the caller into the
		// next one — which is what keeps a process that renders several documents,
		// such as a mailer working through a queue, from accumulating them.
		$registered      = [$this->scripts, $this->styles];
		$this->rendering = true;

		try {
			return $this->renderer->render($template, $data, $layout);
		} finally {
			[$this->scripts, $this->styles] = $registered;
			$this->rendering                = false;
		}
	}

	/**
	 * {@inheritdoc}
	 */
	public function currentUrl(Type $type = Type::Relative, bool $withQuery = true): string
	{
		return $this->currentUrl->current($type, $withQuery);
	}

	/**
	 * {@inheritdoc}
	 */
	public function previousUrl(Type $type = Type::Relative): ?string
	{
		return $this->currentUrl->previous($type);
	}

	/**
	 * Resolves an asset name against the owner it names or, unpinned, against
	 * the asset ladder — probing every rung before committing, so the URL handed
	 * to the browser is known to exist rather than merely constructible.
	 *
	 * @param Closure(AssetsInterface, string): string $resolve turns the
	 *                                                          winning owner and path into a URL or entry point
	 *                                                          tags
	 *
	 * @throws AssetNotFoundException         when no owner publishes the file
	 * @throws AssetProviderNotFoundException when a pinned owner does not exist
	 */
	private function resolveAsset(string $name, Closure $resolve): string
	{
		$asset = Name::fromString($name);
		$owner = $asset->pinnedOwner();

		// Pinned: one named owner, no ladder — a typo in the id is an error
		// rather than a silent fallback to whoever else ships that path.
		if (null !== $owner) {
			$provider = $this->ownerRegistry->byId($owner->toNative())
				?? throw AssetProviderNotFoundException::unknownOwner($owner->toNative());

			if (!$this->assetPipeline->has($provider, $asset->path())) {
				throw AssetNotFoundException::missingFromOwner($name, $owner->toNative());
			}

			return $resolve($provider, $asset->path());
		}

		// Unpinned: the ladder decides who overrides whom, so the application
		// can shadow a theme, a theme the default theme, and any of them an
		// extension — the same order templates themselves resolve in.
		foreach ($this->ownerRegistry->ladder() as $provider) {
			if ($this->assetPipeline->has($provider, $asset->path())) {
				return $resolve($provider, $asset->path());
			}
		}

		throw AssetNotFoundException::unresolvedInLadder($name);
	}
}
