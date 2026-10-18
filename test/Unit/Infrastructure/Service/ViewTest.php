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

namespace Webify\Base\Test\Unit\Infrastructure\Service;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test, UsesClass};
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;
use Webify\Base\Infrastructure\Contract\{
	AssetsPipelineInterface,
	AssetsProviderInterface,
	AssetsScopeInterface,
	CurrentUrlInterface,
	Layout,
	TemplateRendererInterface,
	UrlGeneratorInterface,
	UrlType,
};
use Webify\Base\Infrastructure\Exception\{
	AssetProviderNotFoundException,
	NestedRenderException,
};
use Webify\Base\Infrastructure\Service\{AssetsScope, View};

/**
 * ViewTest tests the functionality of the View service.
 *
 * @internal
 */
#[CoversClass(View::class)]
#[CoversClass(AssetsScope::class)]
#[CoversClass(NestedRenderException::class)]
#[CoversMethod(View::class, 'render')]
#[CoversMethod(View::class, 'partial')]
#[CoversMethod(View::class, 'url')]
#[CoversMethod(View::class, 'path')]
#[CoversMethod(View::class, 'currentUrl')]
#[CoversMethod(View::class, 'previousUrl')]
#[CoversMethod(View::class, 'asset')]
#[CoversMethod(View::class, 'assetEntrypoint')]
#[CoversMethod(View::class, 'pushScript')]
#[CoversMethod(View::class, 'scripts')]
#[CoversMethod(View::class, 'pushStyle')]
#[CoversMethod(View::class, 'styles')]
#[UsesClass(Layout::class)]
final class ViewTest extends TestCase
{
	/**
	 * Test that the view exposes no mutable state.
	 *
	 * The layout, the extension and the asset override used to be public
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
		/** @var MockObject&TemplateRendererInterface $renderer */
		$renderer = $this->createMock(TemplateRendererInterface::class);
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
		/** @var MockObject&TemplateRendererInterface $renderer */
		$renderer = $this->createMock(TemplateRendererInterface::class);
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
		/** @var MockObject&TemplateRendererInterface $renderer */
		$renderer = $this->createMock(TemplateRendererInterface::class);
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
		/** @var MockObject&TemplateRendererInterface $renderer */
		$renderer = $this->createMock(TemplateRendererInterface::class);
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
		$renderer = self::createStub(TemplateRendererInterface::class);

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
	 * Test that a provider leaked by a failed render is cleared before the next
	 * document renders, so it cannot be inherited.
	 */
	#[Test]
	public function testRenderResetsTheAssetScope(): void
	{
		$leaked = self::createStub(AssetsProviderInterface::class);

		$scope = new AssetsScope();
		$scope->push($leaked);

		$seen = 'the render callback never ran';

		$renderer = self::createStub(TemplateRendererInterface::class);
		$renderer->method('render')->willReturnCallback(
			static function () use ($scope, &$seen): string {
				$seen = $scope->current();

				return '';
			}
		);

		$view = new View(
			self::createStub(UrlGeneratorInterface::class),
			self::createStub(AssetsPipelineInterface::class),
			$renderer,
			$scope,
			self::createStub(CurrentUrlInterface::class)
		);

		$view->render('post/view');

		self::assertNull($seen);
	}

	/**
	 * Test that url delegates to the url generator.
	 */
	#[Test]
	public function testUrlDelegatesToUrlGenerator(): void
	{
		/** @var MockObject&UrlGeneratorInterface $urlGenerator */
		$urlGenerator = $this->createMock(UrlGeneratorInterface::class);
		$urlGenerator->expects(self::once())
			->method('route')
			->with('post', ['id' => 5], UrlType::Absolute)
			->willReturn('https://example.com/post/5')
		;

		$view = $this->createViewWith(
			urlGenerator: $urlGenerator
		);

		self::assertSame('https://example.com/post/5', $view->url('post', ['id' => 5], UrlType::Absolute));
	}

	/**
	 * Test that path delegates to the url generator.
	 */
	#[Test]
	public function testPathDelegatesToUrlGenerator(): void
	{
		/** @var MockObject&UrlGeneratorInterface $urlGenerator */
		$urlGenerator = $this->createMock(UrlGeneratorInterface::class);
		$urlGenerator->expects(self::once())
			->method('path')
			->with('/about', [], UrlType::Relative)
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
		/** @var CurrentUrlInterface&MockObject $currentUrl */
		$currentUrl = $this->createMock(CurrentUrlInterface::class);
		$currentUrl->expects(self::once())
			->method('current')
			->with(UrlType::Absolute, false)
			->willReturn('https://example.com/blog')
		;

		$view = $this->createViewWith(
			currentUrl: $currentUrl
		);

		self::assertSame('https://example.com/blog', $view->currentUrl(UrlType::Absolute, false));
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
		/** @var CurrentUrlInterface&MockObject $currentUrl */
		$currentUrl = $this->createMock(CurrentUrlInterface::class);
		$currentUrl->expects(self::once())
			->method('previous')
			->with(UrlType::Relative)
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
		$currentUrl = self::createStub(CurrentUrlInterface::class);
		$currentUrl->method('previous')->willReturn('/blog?page=2');

		$view = $this->createViewWith(
			currentUrl: $currentUrl
		);

		self::assertSame('/blog?page=2', $view->previousUrl());
	}

	/**
	 * Test that asset delegates to the asset pipeline with the provider of the
	 * template currently being rendered.
	 */
	#[Test]
	public function testAssetDelegatesToAssetPipelineWithScopedProvider(): void
	{
		$provider = self::createStub(AssetsProviderInterface::class);

		$scope = new AssetsScope();
		$scope->push($provider);

		/** @var AssetsPipelineInterface&MockObject $assetPipeline */
		$assetPipeline = $this->createMock(AssetsPipelineInterface::class);
		$assetPipeline->expects(self::once())
			->method('url')
			->with($provider, 'app.js')
			->willReturn('/assets/abc123/app.js')
		;

		$view = $this->createViewWith(
			assetPipeline: $assetPipeline,
			scope: $scope
		);

		self::assertSame('/assets/abc123/app.js', $view->asset('app.js'));
	}

	/**
	 * Test that an explicitly passed provider wins over both the owner of the
	 * template being rendered and the scope's default owner.
	 *
	 * The explicit argument is the only escape hatch left for a template that
	 * deliberately reaches across owners; it outranks everything else.
	 */
	#[Test]
	public function testExplicitProviderWinsOverTheCurrentAndDefaultOwner(): void
	{
		$currentProvider  = self::createStub(AssetsProviderInterface::class);
		$defaultProvider  = self::createStub(AssetsProviderInterface::class);
		$explicitProvider = self::createStub(AssetsProviderInterface::class);

		$scope = new AssetsScope();
		$scope->setDefaultOwner($defaultProvider);
		$scope->push($currentProvider);

		/** @var AssetsPipelineInterface&MockObject $assetPipeline */
		$assetPipeline = $this->createMock(AssetsPipelineInterface::class);
		$assetPipeline->expects(self::once())
			->method('url')
			->with($explicitProvider, 'app.css')
			->willReturn('/assets/explicit/app.css')
		;

		$view = $this->createViewWith(
			assetPipeline: $assetPipeline,
			scope: $scope
		);

		self::assertSame('/assets/explicit/app.css', $view->asset('app.css', $explicitProvider));
	}

	/**
	 * Test that the owner of the template being rendered wins over the scope's
	 * default owner, which is what makes a layout or an extension template
	 * resolve its assets against its own source.
	 */
	#[Test]
	public function testCurrentOwnerWinsOverTheDefaultOwner(): void
	{
		$currentProvider = self::createStub(AssetsProviderInterface::class);
		$defaultProvider = self::createStub(AssetsProviderInterface::class);

		$scope = new AssetsScope();
		$scope->setDefaultOwner($defaultProvider);
		$scope->push($currentProvider);

		/** @var AssetsPipelineInterface&MockObject $assetPipeline */
		$assetPipeline = $this->createMock(AssetsPipelineInterface::class);
		$assetPipeline->expects(self::once())
			->method('url')
			->with($currentProvider, 'app.css')
			->willReturn('/assets/current/app.css')
		;

		$view = $this->createViewWith(
			assetPipeline: $assetPipeline,
			scope: $scope
		);

		self::assertSame('/assets/current/app.css', $view->asset('app.css'));
	}

	/**
	 * Test that an asset call with no template in scope falls back to the
	 * scope's default owner — the application's own provider.
	 */
	#[Test]
	public function testAssetFallsBackToTheDefaultOwner(): void
	{
		$appProvider = self::createStub(AssetsProviderInterface::class);

		$scope = new AssetsScope();
		$scope->setDefaultOwner($appProvider);

		/** @var AssetsPipelineInterface&MockObject $assetPipeline */
		$assetPipeline = $this->createMock(AssetsPipelineInterface::class);
		$assetPipeline->expects(self::once())
			->method('url')
			->with($appProvider, 'app.css')
			->willReturn('/assets/app/app.css')
		;

		$view = $this->createViewWith(
			assetPipeline: $assetPipeline,
			scope: $scope
		);

		self::assertSame('/assets/app/app.css', $view->asset('app.css'));
	}

	/**
	 * Test that an asset call with no provider in scope fails loudly instead of
	 * silently building a broken URL.
	 */
	#[Test]
	public function testAssetWithoutAnyProviderInScopeThrows(): void
	{
		$view = $this->createViewWith(scope: new AssetsScope());

		$this->expectException(AssetProviderNotFoundException::class);

		$view->asset('app.css');
	}

	/**
	 * Test that an owner is only current while it is on the stack, so a layout
	 * does not inherit the page's owner after it has been popped.
	 */
	#[Test]
	public function testPoppedTemplateOwnerLeavesNoCurrentOwner(): void
	{
		$pageProvider = self::createStub(AssetsProviderInterface::class);

		$scope = new AssetsScope();
		$scope->push($pageProvider);

		self::assertSame($pageProvider, $scope->current());

		$scope->pop();

		self::assertNull($scope->current());
	}

	/**
	 * Test that the default owner is not the current owner: `current()` means
	 * "the template being rendered", and no template is being rendered when the
	 * stack is empty.
	 */
	#[Test]
	public function testDefaultOwnerIsNotCurrent(): void
	{
		$appProvider = self::createStub(AssetsProviderInterface::class);

		$scope = new AssetsScope();
		$scope->setDefaultOwner($appProvider);

		self::assertNull($scope->current());
	}

	/**
	 * Test that a nested template owner is preferred over the enclosing one.
	 */
	#[Test]
	public function testNestedTemplateOwnerWinsOverEnclosingScope(): void
	{
		$pageProvider   = self::createStub(AssetsProviderInterface::class);
		$extensionOwner = self::createStub(AssetsProviderInterface::class);

		$scope = new AssetsScope();
		$scope->push($pageProvider);
		$scope->push($extensionOwner);

		self::assertSame($extensionOwner, $scope->current());
	}

	/**
	 * Test that reset empties the stack.
	 */
	#[Test]
	public function testResetEmptiesTheStack(): void
	{
		$scope = new AssetsScope();
		$scope->push(self::createStub(AssetsProviderInterface::class));
		$scope->push(self::createStub(AssetsProviderInterface::class));

		$scope->reset();

		self::assertNull($scope->current());
	}

	/**
	 * Test that reset leaves the default owner in place: it discards leaked
	 * template scopes, not the application's own provider.
	 */
	#[Test]
	public function testResetKeepsTheDefaultOwner(): void
	{
		$appProvider = self::createStub(AssetsProviderInterface::class);

		$scope = new AssetsScope();
		$scope->setDefaultOwner($appProvider);
		$scope->push(self::createStub(AssetsProviderInterface::class));

		$scope->reset();

		self::assertSame($appProvider, $scope->defaultOwner());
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
		/** @var MockObject&TemplateRendererInterface $renderer */
		$renderer = $this->createMock(TemplateRendererInterface::class);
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
		/** @var MockObject&TemplateRendererInterface $renderer */
		$renderer = $this->createMock(TemplateRendererInterface::class);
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
		$renderer = self::createStub(TemplateRendererInterface::class);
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
		$renderer = self::createStub(TemplateRendererInterface::class);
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
		$renderer = self::createStub(TemplateRendererInterface::class);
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
		$view = $this->createView(self::createStub(TemplateRendererInterface::class));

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
		$stub = self::createStub(TemplateRendererInterface::class);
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
		$view = $this->createView(self::createStub(TemplateRendererInterface::class));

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
		$view = $this->createView(self::createStub(TemplateRendererInterface::class));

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
		$view = $this->createView(self::createStub(TemplateRendererInterface::class));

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
		$view = $this->createView(self::createStub(TemplateRendererInterface::class));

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
		$renderer = self::createStub(TemplateRendererInterface::class);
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
		$renderer = self::createStub(TemplateRendererInterface::class);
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
		$view = $this->createView(self::createStub(TemplateRendererInterface::class));

		$view->pushScript('function fromController() {}');
		$view->render('first');

		self::assertSame(['function fromController() {}'], $view->scripts());
	}

	/**
	 * The view under test, wired to the given renderer.
	 */
	private function createView(TemplateRendererInterface $renderer): View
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
		?UrlGeneratorInterface $urlGenerator = null,
		?AssetsPipelineInterface $assetPipeline = null,
		?TemplateRendererInterface $renderer = null,
		?AssetsScopeInterface $scope = null,
		?CurrentUrlInterface $currentUrl = null,
	): View {
		return new View(
			$urlGenerator ?? self::createStub(UrlGeneratorInterface::class),
			$assetPipeline ?? self::createStub(AssetsPipelineInterface::class),
			$renderer ?? self::createStub(TemplateRendererInterface::class),
			$scope ?? new AssetsScope(),
			$currentUrl ?? self::createStub(CurrentUrlInterface::class)
		);
	}
}
