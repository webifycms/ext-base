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

namespace Webify\Base\Infrastructure\Service;

use Webify\Base\Infrastructure\Contract\{
	AssetsPipelineInterface,
	AssetsProviderInterface,
	AssetsScopeInterface,
	CurrentUrlInterface,
	Layout,
	TemplateRendererInterface,
	UrlGeneratorInterface,
	UrlType,
	ViewInterface,
};
use Webify\Base\Infrastructure\Exception\{
	AssetProviderNotFoundException,
	NestedRenderException,
};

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

	/**
	 * The constructor.
	 */
	public function __construct(
		private readonly UrlGeneratorInterface $urlGenerator,
		private readonly AssetsPipelineInterface $assetPipeline,
		private readonly TemplateRendererInterface $renderer,
		private readonly AssetsScopeInterface $assetScope,
		private readonly CurrentUrlInterface $currentUrl,
	) {}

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
	public function render(string $template, array $data = [], Layout|string $layout = Layout::Theme): string
	{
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
		$registered = [$this->scripts, $this->styles];

		$this->rendering = true;

		try {
			// A provider leaked by an earlier failed render must not be inherited by
			// this document. The per-include `finally` balances the normal path; this
			// is the defence in depth for the path where it did not.
			$this->assetScope->reset();

			return $this->renderer->render($template, $data, $layout);
		} finally {
			[$this->scripts, $this->styles] = $registered;
			$this->rendering                = false;
		}
	}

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
	 * {@inheritdoc}
	 */
	public function url(string $name, array $parameters = [], UrlType $type = UrlType::Relative): string
	{
		return $this->urlGenerator->route($name, $parameters, $type);
	}

	/**
	 * {@inheritdoc}
	 */
	public function asset(string $file, ?AssetsProviderInterface $provider = null): string
	{
		return $this->assetPipeline->url($this->resolveAssetsProvider($provider), $file);
	}

	/**
	 * {@inheritDoc}
	 */
	public function assetEntrypoint(string $entry, ?AssetsProviderInterface $provider = null): string
	{
		return $this->assetPipeline->entrypoint($this->resolveAssetsProvider($provider), $entry);
	}

	/**
	 * {@inheritdoc}
	 */
	public function path(string $path, array $query = [], UrlType $type = UrlType::Relative): string
	{
		return $this->urlGenerator->path($path, $query, $type);
	}

	/**
	 * {@inheritdoc}
	 */
	public function currentUrl(UrlType $type = UrlType::Relative, bool $withQuery = true): string
	{
		return $this->currentUrl->current($type, $withQuery);
	}

	/**
	 * {@inheritdoc}
	 */
	public function previousUrl(UrlType $type = UrlType::Relative): ?string
	{
		return $this->currentUrl->previous($type);
	}

	/**
	 * Resolves which provider an asset call should be resolved against.
	 *
	 * The precedence is: an explicitly passed provider, then the owner of the
	 * template currently being rendered, then the scope's default owner. The
	 * template owner is correct by construction, so the explicit argument only
	 * exists for templates that deliberately reach across owners.
	 *
	 * @throws AssetProviderNotFoundException when no provider can be determined
	 */
	private function resolveAssetsProvider(?AssetsProviderInterface $provider): AssetsProviderInterface
	{
		return $provider
			?? $this->assetScope->current()
			?? $this->assetScope->defaultOwner()
			?? throw AssetProviderNotFoundException::noProviderInScope();
	}
}
