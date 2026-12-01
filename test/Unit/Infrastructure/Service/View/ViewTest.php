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

namespace Webify\Base\Test\Unit\Infrastructure\Service\View;

use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use Webify\Base\Domain\ValueObject\Hash;
use Webify\Base\Infrastructure\Contract\Assets\{OwnerRegistryInterface, PipelineInterface};
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Contract\Template\{LayoutSelection, RendererInterface};
use Webify\Base\Infrastructure\Contract\Url\{CurrentInterface, GeneratorInterface, Type};
use Webify\Base\Infrastructure\Exception\{
	AssetNotFoundException,
	AssetProviderNotFoundException,
	InvalidAssetNameException,
};
use Webify\Base\Infrastructure\Service\View\View;
use Webify\Base\Infrastructure\ValueObject\Assets\{Name, Owner};

/**
 * ViewTest tests the functionality of the View service.
 *
 * @internal
 */
#[CoversClass(View::class)]
#[UsesClass(Name::class)]
#[UsesClass(Owner::class)]
#[UsesClass(Hash::class)]
#[UsesClass(AssetNotFoundException::class)]
#[UsesClass(AssetProviderNotFoundException::class)]
#[UsesClass(InvalidAssetNameException::class)]
#[UsesClass(LayoutSelection::class)]
final class ViewTest extends TestCase
{
	/**
	 * Test that the view exposes no mutable state, so one render's choices
	 * cannot follow the caller into the next.
	 */
	#[Test]
	public function testViewExposesNoMutableProperties(): void
	{
		$properties = new ReflectionClass(View::class)->getProperties(ReflectionProperty::IS_PUBLIC);

		self::assertSame([], $properties);
	}

	/**
	 * Test that render forwards the template and its data to the renderer
	 * unchanged: composing the document is the renderer's work, not the
	 * facade's.
	 */
	#[Test]
	public function testRenderForwardsTheTemplateAndData(): void
	{
		/** @var MockObject&RendererInterface $renderer */
		$renderer = $this->createMock(RendererInterface::class);
		$renderer->expects(self::once())
			->method('render')
			->with('post/view', ['title' => 'Hello'], LayoutSelection::Auto)
			->willReturn('<p>Hello</p>')
		;

		$view = $this->createView($renderer);

		self::assertSame('<p>Hello</p>', $view->render('post/view', ['title' => 'Hello']));
	}

	/**
	 * Test that a render with no layout argument asks for the theme's default,
	 * which is what makes the theme's chrome the document default.
	 */
	#[Test]
	public function testRenderDefaultsToTheAutomaticLayout(): void
	{
		/** @var MockObject&RendererInterface $renderer */
		$renderer = $this->createMock(RendererInterface::class);
		$renderer->expects(self::once())
			->method('render')
			->with('post/view', [], LayoutSelection::Auto)
			->willReturn('')
		;

		$this->createView($renderer)->render('post/view');
	}

	/**
	 * Test that a named layout is forwarded to the renderer for this render.
	 */
	#[Test]
	public function testRenderForwardsANamedLayout(): void
	{
		/** @var MockObject&RendererInterface $renderer */
		$renderer = $this->createMock(RendererInterface::class);
		$renderer->expects(self::once())
			->method('render')
			->with('post/view', self::anything(), 'admin')
			->willReturn('')
		;

		$view = $this->createView($renderer);

		self::assertSame('', $view->render('post/view', [], 'admin'));
	}

	/**
	 * Test that the intentional no-layout escape is forwarded unchanged, so a
	 * page that supplies the whole document is not wrapped in another.
	 */
	#[Test]
	public function testRenderForwardsTheNoLayoutSelection(): void
	{
		/** @var MockObject&RendererInterface $renderer */
		$renderer = $this->createMock(RendererInterface::class);
		$renderer->expects(self::once())
			->method('render')
			->with('mail/welcome', self::anything(), LayoutSelection::None)
			->willReturn('<p>Hi</p>')
		;

		$view = $this->createView($renderer);

		self::assertSame('<p>Hi</p>', $view->render('mail/welcome', [], LayoutSelection::None));
	}

	/**
	 * Test that each render carries only the layout it was given.
	 *
	 * The error page is the case this protects: it is rendered once a page has
	 * already failed, and since the view is shared for the whole request the
	 * failed page's layout must not still be in force.
	 */
	#[Test]
	public function testEachRenderCarriesOnlyItsOwnLayout(): void
	{
		$layouts  = [];
		$renderer = self::createStub(RendererInterface::class);

		$renderer->method('render')->willReturnCallback(
			static function (string $template, array $data, LayoutSelection|string $layout) use (&$layouts): string {
				$layouts[] = $layout;

				return '';
			}
		);

		$view = $this->createView($renderer);

		$view->render('admin/dashboard', [], 'admin');
		$view->render('error', [], LayoutSelection::None);

		self::assertSame(['admin', LayoutSelection::None], $layouts);
	}

	/**
	 * Test that url delegates to the url generator.
	 */
	#[Test]
	public function testUrlDelegatesToUrlGenerator(): void
	{
		/** @var GeneratorInterface&MockObject $urlGenerator */
		$urlGenerator = $this->createMock(GeneratorInterface::class);
		$urlGenerator->expects(self::once())
			->method('route')
			->with('post', ['id' => 5], Type::Absolute)
			->willReturn('https://example.com/post/5')
		;

		$view = $this->createViewWith(
			urlGenerator: $urlGenerator
		);

		self::assertSame(
			'https://example.com/post/5',
			$view->url('post', ['id' => 5], Type::Absolute)
		);
	}

	/**
	 * Test that path delegates to the url generator.
	 */
	#[Test]
	public function testPathDelegatesToUrlGenerator(): void
	{
		/** @var GeneratorInterface&MockObject $urlGenerator */
		$urlGenerator = $this->createMock(GeneratorInterface::class);
		$urlGenerator->expects(self::once())
			->method('path')
			->with('/about', [], Type::Relative)
			->willReturn('/about')
		;

		$view = $this->createViewWith(
			urlGenerator: $urlGenerator
		);

		self::assertSame('/about', $view->path('/about'));
	}

	/**
	 * Test that currentUrl reaches the current-URL service, which is a
	 * different one from the generator — the answer is not a function of what
	 * the caller asked for.
	 */
	#[Test]
	public function testCurrentUrlDelegatesToCurrentUrl(): void
	{
		/** @var CurrentInterface&MockObject $currentUrl */
		$currentUrl = $this->createMock(CurrentInterface::class);
		$currentUrl->expects(self::once())
			->method('current')
			->with(Type::Absolute, false)
			->willReturn('https://example.com/blog')
		;

		$view = $this->createViewWith(
			currentUrl: $currentUrl
		);

		self::assertSame('https://example.com/blog', $view->currentUrl(Type::Absolute, false));
	}

	/**
	 * Test that previousUrl passes the service's null straight through.
	 *
	 * There is no referring page on a direct visit, so a null here is the
	 * ordinary answer and must not be turned into a string by the view.
	 */
	#[Test]
	public function testPreviousUrlPassesNullThrough(): void
	{
		/** @var CurrentInterface&MockObject $currentUrl */
		$currentUrl = $this->createMock(CurrentInterface::class);
		$currentUrl->expects(self::once())
			->method('previous')
			->with(Type::Relative)
			->willReturn(null)
		;

		$view = $this->createViewWith(
			currentUrl: $currentUrl
		);

		self::assertNull($view->previousUrl());
	}

	/**
	 * Test that previousUrl returns the service's value.
	 */
	#[Test]
	public function testPreviousUrlReturnsTheServiceValue(): void
	{
		$currentUrl = self::createStub(CurrentInterface::class);
		$currentUrl->method('previous')->willReturn('/blog?page=2');

		$view = $this->createViewWith(
			currentUrl: $currentUrl
		);

		self::assertSame('/blog?page=2', $view->previousUrl());
	}

	/**
	 * Test that a pinned name resolves against the named owner alone: the owner
	 * is looked up by id and the pipeline answers with the URL.
	 */
	#[Test]
	public function testPinnedAssetResolvesThroughTheNamedOwner(): void
	{
		$provider = self::createStub(AssetsInterface::class);

		/** @var MockObject&OwnerRegistryInterface $ownerRegistry */
		$ownerRegistry = $this->createMock(OwnerRegistryInterface::class);
		$ownerRegistry->expects(self::once())
			->method('byId')
			->with('canvas')
			->willReturn($provider)
		;
		$ownerRegistry->expects(self::never())->method('ladder');

		/** @var MockObject&PipelineInterface $assetPipeline */
		$assetPipeline = $this->createMock(PipelineInterface::class);
		$assetPipeline->expects(self::once())
			->method('has')
			->with($provider, 'css/app.css')
			->willReturn(true)
		;
		$assetPipeline->expects(self::once())
			->method('url')
			->with($provider, 'css/app.css')
			->willReturn('/assets/deadbeef/css/app.css?v=1234567890')
		;

		$view = $this->createViewWith(
			assetPipeline: $assetPipeline,
			ownerRegistry: $ownerRegistry
		);

		self::assertSame('/assets/deadbeef/css/app.css?v=1234567890', $view->asset('canvas:css/app.css'));
	}

	/**
	 * Test that a pinned name whose owner does not exist fails loudly instead
	 * of falling back to whoever else publishes that path — a typo in the id
	 * must not silently resolve against another owner.
	 */
	#[Test]
	public function testPinnedAssetWithUnknownOwnerThrows(): void
	{
		/** @var MockObject&OwnerRegistryInterface $ownerRegistry */
		$ownerRegistry = $this->createMock(OwnerRegistryInterface::class);
		$ownerRegistry->expects(self::once())
			->method('byId')
			->with('ghost')
			->willReturn(null)
		;

		/** @var MockObject&PipelineInterface $assetPipeline */
		$assetPipeline = $this->createMock(PipelineInterface::class);
		$assetPipeline->expects(self::never())->method('has');
		$assetPipeline->expects(self::never())->method('url');

		$view = $this->createViewWith(
			assetPipeline: $assetPipeline,
			ownerRegistry: $ownerRegistry
		);

		$this->expectException(AssetProviderNotFoundException::class);
		$this->expectExceptionMessageMatches('/No asset owner with id "ghost"/');

		$view->asset('ghost:css/app.css');
	}

	/**
	 * Test that a pinned name whose owner does not publish the file is an
	 * asset-not-found naming both the name and the owner, not a silent miss.
	 */
	#[Test]
	public function testPinnedAssetMissingFromOwnerThrows(): void
	{
		$provider = self::createStub(AssetsInterface::class);

		/** @var MockObject&OwnerRegistryInterface $ownerRegistry */
		$ownerRegistry = $this->createMock(OwnerRegistryInterface::class);
		$ownerRegistry->expects(self::once())
			->method('byId')
			->with('canvas')
			->willReturn($provider)
		;

		/** @var MockObject&PipelineInterface $assetPipeline */
		$assetPipeline = $this->createMock(PipelineInterface::class);
		$assetPipeline->expects(self::once())
			->method('has')
			->with($provider, 'css/app.css')
			->willReturn(false)
		;
		$assetPipeline->expects(self::never())->method('url');

		$view = $this->createViewWith(
			assetPipeline: $assetPipeline,
			ownerRegistry: $ownerRegistry
		);

		$this->expectException(AssetNotFoundException::class);
		$this->expectExceptionMessageMatches('/canvas:css\/app.css/');
		$this->expectExceptionMessageMatches('/owner "canvas"/');

		$view->asset('canvas:css/app.css');
	}

	/**
	 * Test that an unpinned name walks the ladder and stops at the first owner
	 * that publishes the file — the override order templates resolve in.
	 */
	#[Test]
	public function testUnpinnedAssetStopsAtTheFirstOwningLadderRung(): void
	{
		$appProvider   = self::createStub(AssetsInterface::class);
		$themeProvider = self::createStub(AssetsInterface::class);
		$extProvider   = self::createStub(AssetsInterface::class);

		/** @var MockObject&OwnerRegistryInterface $ownerRegistry */
		$ownerRegistry = $this->createMock(OwnerRegistryInterface::class);
		$ownerRegistry->expects(self::once())
			->method('ladder')
			->willReturn([$appProvider, $themeProvider, $extProvider])
		;
		$ownerRegistry->expects(self::never())->method('byId');

		// The application misses, the theme wins, and the extension is never
		// probed: the ladder stops at the first published file.
		$probed = [];

		/** @var MockObject&PipelineInterface $assetPipeline */
		$assetPipeline = $this->createMock(PipelineInterface::class);
		$assetPipeline->expects(self::exactly(2))
			->method('has')
			->willReturnCallback(
				static function (
					AssetsInterface $provider,
					string $entry
				) use (&$probed, $themeProvider): bool {
					$probed[] = [$provider, $entry];

					return $provider === $themeProvider;
				}
			)
		;
		$assetPipeline->expects(self::once())
			->method('url')
			->with($themeProvider, 'css/app.css')
			->willReturn('/assets/theme/css/app.css?v=1234567890')
		;

		$view = $this->createViewWith(
			assetPipeline: $assetPipeline,
			ownerRegistry: $ownerRegistry
		);

		self::assertSame('/assets/theme/css/app.css?v=1234567890', $view->asset('css/app.css'));
		self::assertSame(
			[
				[$appProvider, 'css/app.css'],
				[$themeProvider, 'css/app.css'],
			],
			$probed
		);
	}

	/**
	 * Test that a name no ladder owner publishes is an asset-not-found once
	 * every rung has been probed, rather than a URL built from thin air.
	 */
	#[Test]
	public function testUnpinnedAssetExhaustingTheLadderThrows(): void
	{
		$providers = [
			self::createStub(AssetsInterface::class),
			self::createStub(AssetsInterface::class),
			self::createStub(AssetsInterface::class),
		];

		/** @var MockObject&OwnerRegistryInterface $ownerRegistry */
		$ownerRegistry = $this->createMock(OwnerRegistryInterface::class);
		$ownerRegistry->expects(self::once())
			->method('ladder')
			->willReturn($providers)
		;

		/** @var MockObject&PipelineInterface $assetPipeline */
		$assetPipeline = $this->createMock(PipelineInterface::class);
		$assetPipeline->expects(self::exactly(3))
			->method('has')
			->willReturn(false)
		;
		$assetPipeline->expects(self::never())->method('url');

		$view = $this->createViewWith(
			assetPipeline: $assetPipeline,
			ownerRegistry: $ownerRegistry
		);

		$this->expectException(AssetNotFoundException::class);
		$this->expectExceptionMessageMatches('/No published file matches "css\/missing.css"/');

		$view->asset('css/missing.css');
	}

	/**
	 * The view under test, wired to the given renderer.
	 */
	private function createView(RendererInterface $renderer): View
	{
		return $this->createViewWith(renderer: $renderer);
	}

	/**
	 * The view under test, with each collaborator it needs replaceable.
	 *
	 * A named-argument factory rather than a long positional list: the
	 * constructor has five collaborators and most tests care about one or two,
	 * so the names are what keeps a test readable and the wiring honest.
	 */
	private function createViewWith(
		?GeneratorInterface $urlGenerator = null,
		?PipelineInterface $assetPipeline = null,
		?RendererInterface $renderer = null,
		?OwnerRegistryInterface $ownerRegistry = null,
		?CurrentInterface $currentUrl = null,
	): View {
		return new View(
			$urlGenerator ?? self::createStub(GeneratorInterface::class),
			$assetPipeline ?? self::createStub(PipelineInterface::class),
			$renderer ?? self::createStub(RendererInterface::class),
			$ownerRegistry ?? self::createStub(OwnerRegistryInterface::class),
			$currentUrl ?? self::createStub(CurrentInterface::class)
		);
	}
}
