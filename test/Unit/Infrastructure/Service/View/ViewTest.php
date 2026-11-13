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
use RuntimeException;
use Webify\Base\Domain\ValueObject\Hash;
use Webify\Base\Infrastructure\Contract\Assets\{ImportMapInterface, OwnerRegistryInterface, PipelineInterface};
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Contract\Template\{Layout, RendererInterface};
use Webify\Base\Infrastructure\Contract\Url\{CurrentInterface, GeneratorInterface, Type};
use Webify\Base\Infrastructure\Exception\{
	AssetNotFoundException,
	AssetProviderNotFoundException,
	InvalidAssetNameException,
	NestedRenderException,
};
use Webify\Base\Infrastructure\Service\View\View;
use Webify\Base\Infrastructure\ValueObject\Assets\{Name, Owner};

/**
 * ViewTest tests the functionality of the View service.
 *
 * @internal
 */
#[CoversClass(View::class)]
#[CoversClass(NestedRenderException::class)]
#[UsesClass(Name::class)]
#[UsesClass(Owner::class)]
#[UsesClass(Hash::class)]
#[UsesClass(AssetNotFoundException::class)]
#[UsesClass(AssetProviderNotFoundException::class)]
#[UsesClass(InvalidAssetNameException::class)]
#[UsesClass(Layout::class)]
final class ViewTest extends TestCase
{
	/**
	 * Test that the view exposes no mutable state.
	 *
	 * The layout, the extension and the asset scope used to be public
	 * properties, which is what let one document's choice leak into the next.
	 * The layout is now a render argument and the other two are gone; nothing
	 * about a render is readable from outside it any more.
	 */
	#[Test]
	public function testViewExposesNoMutableProperties(): void
	{
		$properties = new ReflectionClass(View::class)->getProperties(ReflectionProperty::IS_PUBLIC);

		self::assertSame([], $properties);
	}

	/**
	 * Test that render passes the view instance in the data to the renderer.
	 */
	#[Test]
	public function testRenderAddsViewToData(): void
	{
		/** @var MockObject&RendererInterface $renderer */
		$renderer = $this->createMock(RendererInterface::class);
		$renderer->expects(self::once())
			->method('render')
			->with(
				'post/view',
				self::callback(static fn (array $data): bool => $data['view'] instanceof View),
				Layout::Theme
			)
			->willReturn('<p>Hello</p>')
		;

		$view = $this->createView($renderer);

		self::assertSame('<p>Hello</p>', $view->render('post/view', ['title' => 'Hello']));
	}

	/**
	 * Test that a named layout is forwarded to the renderer for this render.
	 */
	#[Test]
	public function testRenderForwardsANamedLayoutToTheRenderer(): void
	{
		/** @var MockObject&RendererInterface $renderer */
		$renderer = $this->createMock(RendererInterface::class);
		$renderer->expects(self::once())
			->method('render')
			->with('post/view', self::anything(), 'layouts/main')
			->willReturn('')
		;

		$view = $this->createView($renderer);

		self::assertSame('', $view->render('post/view', [], 'layouts/main'));
	}

	/**
	 * Test that the intentional no-layout escape is forwarded unchanged.
	 */
	#[Test]
	public function testRenderForwardsTheNoneLayoutToTheRenderer(): void
	{
		/** @var MockObject&RendererInterface $renderer */
		$renderer = $this->createMock(RendererInterface::class);
		$renderer->expects(self::once())
			->method('render')
			->with('mail/welcome', self::anything(), Layout::None)
			->willReturn('<p>Hi</p>')
		;

		$view = $this->createView($renderer);

		self::assertSame('<p>Hi</p>', $view->render('mail/welcome', [], Layout::None));
	}

	/**
	 * Test that a render with no layout argument asks for the theme's layout,
	 * which is what makes the theme's chrome the document default.
	 */
	#[Test]
	public function testRenderDefaultsToTheThemeLayout(): void
	{
		/** @var MockObject&RendererInterface $renderer */
		$renderer = $this->createMock(RendererInterface::class);
		$renderer->expects(self::once())
			->method('render')
			->with('post/view', self::anything(), Layout::Theme)
			->willReturn('')
		;

		$this->createView($renderer)->render('post/view');
	}

	/**
	 * Test that each render carries only the layout it was given.
	 *
	 * The error page is the case this protects. It is rendered once a
	 * controller's page has already failed, and since the view is shared for
	 * the whole request the layout of the failed page must not still be in
	 * force — that would put a complete document inside another.
	 */
	#[Test]
	public function testEachRenderCarriesOnlyItsOwnLayout(): void
	{
		$layouts  = [];
		$renderer = self::createStub(RendererInterface::class);

		$renderer->method('render')->willReturnCallback(
			static function (string $templatePath, array $data, Layout|string $layout) use (&$layouts): string {
				$layouts[] = $layout;

				return '';
			}
		);

		$view = $this->createView($renderer);

		$view->render('admin/dashboard/index', [], 'admin/layouts/main');
		$view->render('error');

		self::assertSame(['admin/layouts/main', Layout::Theme], $layouts);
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
	 * Test that currentUrl reaches the current-URL service, which is a different one
	 * from the generator — the answer is not a function of what the caller asked for.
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
	 * There is no referring page on a direct visit, so a null here is the ordinary
	 * answer and must not be turned into a string by the view.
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
	 * Test that an entry point resolves through the same owner rules but asks
	 * the pipeline for tags instead of a URL.
	 */
	#[Test]
	public function testAssetEntrypointDelegatesToThePipelineEntrypoint(): void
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
			->with($provider, 'js/app.js')
			->willReturn(true)
		;
		$assetPipeline->expects(self::once())
			->method('entrypoint')
			->with($provider, 'js/app.js')
			->willReturn('<script type="module" src="/assets/deadbeef/js/app.js?v=1234567890"></script>')
		;
		$assetPipeline->expects(self::never())->method('url');

		$view = $this->createViewWith(
			assetPipeline: $assetPipeline,
			ownerRegistry: $ownerRegistry
		);

		self::assertSame(
			'<script type="module" src="/assets/deadbeef/js/app.js?v=1234567890"></script>',
			$view->assetEntrypoint('canvas:js/app.js')
		);
	}

	/**
	 * Test that importMap delegates to the import-map service, which owns the
	 * merging and rendering of every owner's declarations.
	 */
	#[Test]
	public function testImportMapDelegatesToTheImportMapService(): void
	{
		/** @var ImportMapInterface&MockObject $importMap */
		$importMap = $this->createMock(ImportMapInterface::class);
		$importMap->expects(self::once())
			->method('render')
			->willReturn('<script type="importmap">{"imports":{}}</script>')
		;

		$view = $this->createViewWith(
			importMap: $importMap
		);

		self::assertSame('<script type="importmap">{"imports":{}}</script>', $view->importMap());
	}

	/**
	 * Test that partial() is delegated without a layout.
	 *
	 * A layout is a parameter of `render()` alone, so a fragment cannot be given
	 * one at all — which is what stops a layout in effect from attaching itself
	 * to a fragment and nesting a document inside the one being built.
	 */
	#[Test]
	public function testPartialDelegatesToTheRendererWithoutALayout(): void
	{
		/** @var MockObject&RendererInterface $renderer */
		$renderer = $this->createMock(RendererInterface::class);
		$renderer->expects(self::once())
			->method('partial')
			->with('partials/sidebar', self::anything())
			->willReturn('<nav></nav>')
		;
		$renderer->expects(self::never())->method('render');

		self::assertSame('<nav></nav>', $this->createView($renderer)->partial('partials/sidebar'));
	}

	/**
	 * Test that a fragment receives the view and the data it was given.
	 */
	#[Test]
	public function testPartialAddsViewAndForwardsData(): void
	{
		/** @var MockObject&RendererInterface $renderer */
		$renderer = $this->createMock(RendererInterface::class);
		$renderer->expects(self::once())
			->method('partial')
			->with(
				'partials/nav',
				self::callback(static fn (array $data): bool => $data['view'] instanceof View
					&& 'articles' === $data['currentPage'])
			)
			->willReturn('')
		;

		$this->createView($renderer)->partial('partials/nav', ['currentPage' => 'articles']);
	}

	/**
	 * Test that a layout composes fragments, so composing markup is not limited
	 * to the one level a document can nest.
	 */
	#[Test]
	public function testPartialIsAllowedWhileADocumentIsBeingRendered(): void
	{
		$renderer = self::createStub(RendererInterface::class);
		$view     = $this->createView($renderer);

		$renderer->method('partial')->willReturnCallback(
			static fn (string $template): string => 'partials/sidebar' === $template ? '<nav>' : ''
		);

		$renderer->method('render')->willReturnCallback(
			static function (string $template) use ($view): string {
				// Stands in for a template asking for a fragment while the document
				// that contains it is still being rendered, which is the case the
				// re-entrancy guard must not catch.
				return 'page:' . $view->partial('partials/sidebar');
			}
		);

		self::assertSame('page:<nav>', $view->render('post/view', [], 'layouts/main'));
	}

	/**
	 * Test that rendering a whole document from inside a template fails loudly.
	 *
	 * Left alone this nests a complete document inside the one already being
	 * built: a page that renders without complaint and breaks in ways very hard
	 * to trace back to here.
	 */
	#[Test]
	public function testRenderFromInsideATemplateThrows(): void
	{
		$renderer = self::createStub(RendererInterface::class);
		$view     = $this->createView($renderer);

		$renderer->method('render')->willReturnCallback(
			static function (string $template) use ($view): string {
				$view->render($template);

				return 'unreachable';
			}
		);

		$this->expectException(NestedRenderException::class);

		$view->render('post/view');
	}

	/**
	 * Test that the refusal names the offending template and points at the way out.
	 */
	#[Test]
	public function testNestedRenderRefusalExplainsItself(): void
	{
		$renderer = self::createStub(RendererInterface::class);
		$view     = $this->createView($renderer);

		$renderer->method('render')->willReturnCallback(
			static function (string $template) use ($view): string {
				$view->render($template);

				return 'unreachable';
			}
		);

		try {
			$view->render('layouts/main');
			self::fail('Expected the nested render to be refused.');
		} catch (NestedRenderException $exception) {
			self::assertStringContainsString('Cannot render "layouts/main" as a full page', $exception->getMessage());
			self::assertStringContainsString('partial()', $exception->getMessage());
		}
	}

	/**
	 * Test that the guard is released once a render finishes, leaving the view
	 * able to render the next document.
	 */
	#[Test]
	public function testSuccessiveRendersAreNotMistakenForNestedOnes(): void
	{
		$view = $this->createView(self::createStub(RendererInterface::class));

		self::assertSame('', $view->render('first'));
		self::assertSame('', $view->render('second'));
	}

	/**
	 * Test that the guard is released when a render fails, so the error page the
	 * handler renders is not itself mistaken for a nested one.
	 */
	#[Test]
	public function testGuardIsReleasedWhenARenderThrows(): void
	{
		$stub = self::createStub(RendererInterface::class);
		$stub->method('render')->willReturnCallback(static function (string $template): string {
			if ('broken' === $template) {
				throw new RuntimeException('template exploded');
			}

			return 'error page';
		});

		$view = $this->createView($stub);

		try {
			$view->render('broken');
			self::fail('Expected the failing render to propagate.');
		} catch (RuntimeException) {
			// The point of the assertion is what the next render does.
		}

		self::assertSame('error page', $view->render('error'));
	}

	/**
	 * Test that registered scripts come back in the order they were pushed.
	 */
	#[Test]
	public function testScriptsAreReturnedInRegistrationOrder(): void
	{
		$view = $this->createView(self::createStub(RendererInterface::class));

		$view->pushScript('function a() {}');
		$view->pushScript('function b() {}');

		self::assertSame(['function a() {}', 'function b() {}'], $view->scripts());
	}

	/**
	 * Test that the same script body is emitted once however often it is
	 * registered, so two templates needing the same component do not define it
	 * twice.
	 */
	#[Test]
	public function testScriptIsDeduplicatedByItsBody(): void
	{
		$view = $this->createView(self::createStub(RendererInterface::class));

		$view->pushScript('function a() {}');
		$view->pushScript('function a() {}');
		$view->pushScript('function b() {}');

		self::assertSame(['function a() {}', 'function b() {}'], $view->scripts());
	}

	/**
	 * Test that an explicit key deduplicates and keeps the first registration,
	 * which is what lets a page and the fragment it includes share one
	 * definition instead of each declaring their own.
	 */
	#[Test]
	public function testScriptIsDeduplicatedByAnExplicitKey(): void
	{
		$view = $this->createView(self::createStub(RendererInterface::class));

		$view->pushScript('function first() {}', 'shared');
		$view->pushScript('function second() {}', 'shared');

		self::assertSame(['function first() {}'], $view->scripts());
	}

	/**
	 * Test that styles are kept apart from scripts and deduplicated the same way.
	 */
	#[Test]
	public function testStylesAreDeduplicatedIndependentlyOfScripts(): void
	{
		$view = $this->createView(self::createStub(RendererInterface::class));

		$view->pushStyle('body { color: red; }');
		$view->pushStyle('body { color: red; }');
		$view->pushScript('body { color: red; }');

		self::assertSame(['body { color: red; }'], $view->styles());
		self::assertSame(['body { color: red; }'], $view->scripts());
	}

	/**
	 * Test that what a template registers reaches the layout of that same render.
	 */
	#[Test]
	public function testBlocksRegisteredByATemplateAreVisibleToTheLayout(): void
	{
		$renderer = self::createStub(RendererInterface::class);
		$view     = $this->createView($renderer);

		$renderer->method('render')->willReturnCallback(
			static function () use ($view): string {
				// Stands in for a template registering a block, and for the layout
				// collecting everything once the page has rendered.
				$view->pushScript('function page() {}');

				return implode(',', $view->scripts());
			}
		);

		self::assertSame('function page() {}', $view->render('post/view', [], 'layouts/main'));
	}

	/**
	 * Test that one document's blocks do not follow the caller into the next.
	 *
	 * Anything rendering more than one document in a single process — a mailer
	 * working through a queue, a page assembling several documents — would
	 * otherwise accumulate every block it ever rendered.
	 */
	#[Test]
	public function testBlocksDoNotLeakIntoTheNextDocument(): void
	{
		$renderer = self::createStub(RendererInterface::class);
		$view     = $this->createView($renderer);

		$renderer->method('render')->willReturnCallback(
			static function (string $template) use ($view): string {
				if ('first' === $template) {
					$view->pushScript('function fromFirst() {}');
				}

				return '';
			}
		);

		$view->render('first');

		self::assertSame([], $view->scripts());

		// The second document sees a clean slate, not the first one's blocks.
		$view->render('second');

		self::assertSame([], $view->scripts());
	}

	/**
	 * Test that a block registered before the render is still there for it.
	 */
	#[Test]
	public function testBlocksRegisteredBeforeTheRenderSurviveIt(): void
	{
		$view = $this->createView(self::createStub(RendererInterface::class));

		$view->pushScript('function fromController() {}');
		$view->render('first');

		self::assertSame(['function fromController() {}'], $view->scripts());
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
	 * constructor has six collaborators and most tests care about one or two,
	 * so the names are what keeps a test readable and the wiring honest.
	 */
	private function createViewWith(
		?GeneratorInterface $urlGenerator = null,
		?PipelineInterface $assetPipeline = null,
		?RendererInterface $renderer = null,
		?OwnerRegistryInterface $ownerRegistry = null,
		?ImportMapInterface $importMap = null,
		?CurrentInterface $currentUrl = null,
	): View {
		return new View(
			$urlGenerator ?? self::createStub(GeneratorInterface::class),
			$assetPipeline ?? self::createStub(PipelineInterface::class),
			$renderer ?? self::createStub(RendererInterface::class),
			$ownerRegistry ?? self::createStub(OwnerRegistryInterface::class),
			$importMap ?? self::createStub(ImportMapInterface::class),
			$currentUrl ?? self::createStub(CurrentInterface::class)
		);
	}
}
