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

use Webify\Base\Infrastructure\Contract\Assets\{OwnerRegistryInterface, PipelineInterface};
use Webify\Base\Infrastructure\Contract\Template\{
	LayoutSelection,
	RendererInterface,
};
use Webify\Base\Infrastructure\Contract\Url\{CurrentInterface, GeneratorInterface, Type};
use Webify\Base\Infrastructure\Contract\View\ViewInterface;
use Webify\Base\Infrastructure\Exception\{AssetNotFoundException, AssetProviderNotFoundException};
use Webify\Base\Infrastructure\ValueObject\Assets\Name;

/**
 * The facade a controller uses to build a page and the addresses it needs.
 *
 * Rendering itself is the renderer's work. This class adds the one thing a
 * controller needs beside it — URL and file addresses — and forwards the
 * render unchanged, so a page's data and layout belong to the call rather than
 * to the object. Two renders in one process therefore cannot inherit each
 * other's choices.
 */
final readonly class View implements ViewInterface
{
	public function __construct(
		private GeneratorInterface $urlGenerator,
		private PipelineInterface $assetPipeline,
		private RendererInterface $renderer,
		private OwnerRegistryInterface $ownerRegistry,
		private CurrentInterface $currentUrl,
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function render(
		string $template,
		array $data = [],
		LayoutSelection|string $layout = LayoutSelection::Auto,
	): string {
		return $this->renderer->render($template, $data, $layout);
	}

	/**
	 * {@inheritDoc}
	 */
	public function asset(string $name): string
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

			return $this->assetPipeline->url($provider, $asset->path());
		}

		// Unpinned: the ladder decides who overrides whom, so the application
		// can shadow a theme, a theme the default theme, and any of them an
		// extension — the same order templates themselves resolve in.
		foreach ($this->ownerRegistry->ladder() as $provider) {
			if ($this->assetPipeline->has($provider, $asset->path())) {
				return $this->assetPipeline->url($provider, $asset->path());
			}
		}

		throw AssetNotFoundException::unresolvedInLadder($name);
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
}
