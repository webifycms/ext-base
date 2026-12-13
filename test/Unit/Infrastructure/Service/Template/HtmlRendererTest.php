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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Template;

use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Webify\Base\Domain\ValueObject\TemplatePath;
use Webify\Base\Infrastructure\Contract\Assets\{OwnerRegistryInterface, PipelineInterface};
use Webify\Base\Infrastructure\Contract\Extension\ExtensionRegistryInterface;
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Contract\Template\LayoutSelection;
use Webify\Base\Infrastructure\Contract\Theme\{ResolverInterface as ThemeResolverInterface, ThemeInterface};
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\{LayoutNotFoundException, TemplateBindingException, TemplateNotFoundException};
use Webify\Base\Infrastructure\Service\Assets\AssetReferenceRewriter;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Service\Template\{
	DataBinder,
	DocumentParser,
	HtmlRenderer,
	LayoutDataGuard,
	LayoutResolver,
	NodeOrigin,
	PartialIncluder,
	RegionComposer,
	Resolver as TemplateResolver,
};
use Webify\Base\Infrastructure\Service\Template\Binding\ValueReader;
use Webify\Base\Infrastructure\ValueObject\{LayoutDefinition, LayoutIdentifier, TemplateSource};
use Webify\Base\Test\Unit\Infrastructure\Service\Template\Fixture\MarkingInjector;

use function array_diff;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function rmdir;
use function scandir;
use function substr_count;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * Proves a page is rendered from a layout and a template by plain files, in
 * the fixed order the engine promises.
 *
 * @internal
 */
#[CoversClass(HtmlRenderer::class)]
#[UsesClass(LayoutResolver::class)]
#[UsesClass(RegionComposer::class)]
#[UsesClass(PartialIncluder::class)]
#[UsesClass(DataBinder::class)]
#[UsesClass(DocumentParser::class)]
#[UsesClass(NodeOrigin::class)]
#[UsesClass(AssetReferenceRewriter::class)]
#[UsesClass(Environment::class)]
#[UsesClass(Config::class)]
#[UsesClass(LayoutDefinition::class)]
#[UsesClass(LayoutIdentifier::class)]
#[UsesClass(TemplateSource::class)]
#[UsesClass(MarkingInjector::class)]
#[UsesClass(LayoutNotFoundException::class)]
#[UsesClass(TemplateBindingException::class)]
#[UsesClass(TemplateNotFoundException::class)]
final class HtmlRendererTest extends TestCase
{
	/**
	 * Temporary root holding the application and the theme.
	 */
	private string $root;

	/**
	 * The application's templates folder.
	 */
	private string $appTemplates;

	/**
	 * The theme's templates folder.
	 */
	private string $themeTemplates;

	/**
	 * The theme under test.
	 */
	private ThemeInterface $theme;

	/**
	 * The application's assets provider.
	 */
	private AssetsInterface $appAssets;

	/**
	 * The theme's assets provider.
	 */
	private AssetsInterface $themeAssets;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->root           = sys_get_temp_dir() . '/webify_renderer_' . uniqid('', true);
		$this->appTemplates   = $this->root . '/app/templates';
		$this->themeTemplates = $this->root . '/theme/templates';

		mkdir($this->appTemplates . '/partials', 0o755, true);
		mkdir($this->themeTemplates . '/layouts', 0o755, true);
		mkdir($this->themeTemplates . '/partials', 0o755, true);

		$this->appAssets   = self::createStub(AssetsInterface::class);
		$this->themeAssets = self::createStub(AssetsInterface::class);
		$this->theme       = self::createStub(ThemeInterface::class);

		$this->appAssets->method('getId')->willReturn('app');
		$this->themeAssets->method('getId')->willReturn('canvas');
		$this->theme->method('getId')->willReturn('canvas');
		$this->theme->method('getTemplatePath')->willReturn(TemplatePath::fromString($this->themeTemplates));
		$this->theme->method('getAssetsProvider')->willReturn($this->themeAssets);
		$this->theme->method('getLayouts')->willReturn([
			new LayoutDefinition(
				LayoutIdentifier::fromString('default'),
				'Default',
				'layouts/default.html',
				['content', 'sidebar'],
				[],
				true
			),
			new LayoutDefinition(
				LayoutIdentifier::fromString('admin'),
				'Administration',
				'layouts/admin.html',
				['content'],
				[],
				false,
				['year']
			),
		]);

		$this->write($this->themeTemplates . '/layouts/default.html', <<<'HTML'
			<!DOCTYPE html>
			<html lang="en">
			<head>
				<meta charset="utf-8">
				<title data-webify-region="document-head">Canvas</title>
				<link rel="stylesheet" href="assets/css/theme.css">
			</head>
			<body>
				<header data-webify-include="nav"></header>
				<main data-webify-region="content"><p data-webify-preview>Layout preview</p></main>
				<aside data-webify-region="sidebar"></aside>
			</body>
			</html>
			HTML);

		$this->write($this->themeTemplates . '/layouts/admin.html', <<<'HTML'
			<!DOCTYPE html>
			<html lang="en">
			<head>
				<meta charset="utf-8">
				<title data-webify-region="document-head">Administration</title>
			</head>
			<body>
				<main data-webify-region="content"></main>
			</body>
			</html>
			HTML);

		$this->write($this->themeTemplates . '/partials/nav.html', '<nav>Theme menu</nav>');
		$this->write($this->appTemplates . '/partials/nav.html', '<nav>App menu</nav>');
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->root);
	}

	/**
	 * Test the ordinary render: the layout's chrome, the template's content in
	 * the content region, an include filled in, the preview removed and no
	 * engine attribute left behind.
	 */
	#[Test]
	public function testRendersTheTemplateInsideTheDefaultLayout(): void
	{
		$this->write($this->appTemplates . '/home.html', <<<'HTML'
			<title data-webify-fill="document-head">Welcome</title>
			<h1 data-webify-text="title"></h1>
			<p data-webify-if="shown">Shown</p>
			HTML);

		$html = $this->renderer()->render('home', ['title' => 'Hello', 'shown' => true]);

		self::assertStringContainsString('App menu', $html);
		self::assertStringContainsString('<h1>Hello</h1>', $html);
		self::assertStringContainsString('<p>Shown</p>', $html);
		self::assertStringContainsString('<title>Welcome</title>', $html);
		self::assertStringNotContainsString('Layout preview', $html);
		self::assertStringNotContainsString('data-webify-', $html);
	}

	/**
	 * Test that each file's `assets/…` references become its own package's
	 * published addresses: the layout's stylesheet is the theme's, while the
	 * template's image is the application's, even though both end up in one
	 * document.
	 */
	#[Test]
	public function testAssetsAreRewrittenAgainstTheFileThatWroteThem(): void
	{
		$this->write($this->appTemplates . '/home.html', '<img src="assets/img/app.png" alt=""><p>Body</p>');

		$html = $this->renderer()->render('home');

		self::assertStringContainsString('/assets/canvas/css/theme.css', $html);
		self::assertStringContainsString('/assets/app/img/app.png', $html);
	}

	/**
	 * Test that a value written by a binding is the final address: only the
	 * reference the author wrote in the file is treated as an asset reference.
	 */
	#[Test]
	public function testADataBoundAssetValueIsNotRewritten(): void
	{
		$this->write($this->appTemplates . '/home.html', '<img data-webify-attr-src="url" alt=""><p>Body</p>');

		$html = $this->renderer()->render('home', ['url' => 'assets/img/app.png']);

		self::assertStringContainsString('src="assets/img/app.png"', $html);
		self::assertStringNotContainsString('src="/assets/app/img/app.png"', $html);
	}

	/**
	 * Test that a named layout is used for that page.
	 */
	#[Test]
	public function testANamedLayoutIsUsed(): void
	{
		$this->write($this->appTemplates . '/home.html', '<p>Body</p>');

		$html = $this->renderer()->render('home', [], 'admin');

		self::assertStringContainsString('Administration', $html);
		self::assertStringContainsString('<p>Body</p>', $html);
		self::assertStringNotContainsString('Theme menu', $html);
	}

	/**
	 * Test that a required layout value is read before binding: the render
	 * stops even when the page never uses the value itself.
	 */
	#[Test]
	public function testMissingRequiredLayoutDataIsReportedWhileDeveloping(): void
	{
		$this->write($this->appTemplates . '/home.html', '<p>Body</p>');

		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('year');

		$this->renderer(debug: true)->render('home', [], 'admin');
	}

	/**
	 * Test that a page that is its own document is rendered without a layout,
	 * which is how an extension supplies its own chrome.
	 */
	#[Test]
	public function testAPageCanBeItsOwnDocument(): void
	{
		$this->write($this->appTemplates . '/plain.html', <<<'HTML'
			<!DOCTYPE html>
			<html lang="en">
			<head><title>Plain</title></head>
			<body><p data-webify-text="title"></p></body>
			</html>
			HTML);

		$html = $this->renderer()->render('plain', ['title' => 'On its own'], LayoutSelection::None);

		self::assertStringContainsString('<title>Plain</title>', $html);
		self::assertStringContainsString('<p>On its own</p>', $html);
		self::assertStringNotContainsString('Theme menu', $html);
	}

	/**
	 * Test that the kernel's injectors run on the finished document: they see
	 * no engine attributes, and what they add survives the serialisation.
	 */
	#[Test]
	public function testTheInjectorsRunOnTheFinishedDocument(): void
	{
		$this->write($this->appTemplates . '/home.html', '<p data-webify-text="title"></p>');

		$html = $this->renderer()->render('home', ['title' => 'Hi']);

		self::assertStringContainsString('<meta name="injected" content="yes">', $html);
		self::assertStringContainsString('<p>Hi</p>', $html);
	}

	/**
	 * Test that a page asking for a layout the theme no longer offers is
	 * reported while developing.
	 */
	#[Test]
	public function testAnUnknownLayoutIsReportedWhileDeveloping(): void
	{
		$this->write($this->appTemplates . '/home.html', '<p>Body</p>');

		$this->expectException(LayoutNotFoundException::class);

		$this->renderer(debug: true)->render('home', [], 'gone');
	}

	/**
	 * Test that a page no source supplies is reported as a missing view.
	 */
	#[Test]
	public function testAMissingTemplateIsReported(): void
	{
		$this->expectException(TemplateNotFoundException::class);

		$this->renderer()->render('gone');
	}

	/**
	 * Test that a client-side `<template>` reaches the page with its contents
	 * whichever way it travelled — moved from the page into a region, or
	 * brought in by an include. An empty template is what makes Alpine throw
	 * on a null node, because `x-for` repeats the template's first child and
	 * there is none.
	 */
	#[Test]
	public function testATemplateKeepsItsContentsThroughARender(): void
	{
		$this->write(
			$this->appTemplates . '/partials/nav.html',
			'<nav><template x-for="app in apps"><a href="#" x-text="app.name"></a></template></nav>'
		);
		$this->write($this->appTemplates . '/home.html', <<<'HTML'
			<p>Body</p>
			<div><template x-for="label in labels"><span x-text="label"></span></template></div>
			HTML);

		$html = $this->renderer()->render('home');

		self::assertStringContainsString(
			'<template x-for="label in labels"><span x-text="label"></span></template>',
			$html
		);
		self::assertStringContainsString(
			'<template x-for="app in apps"><a href="#" x-text="app.name"></a></template>',
			$html
		);
	}

	/**
	 * Test that an element repeated with `data-webify-each` is cloned without
	 * losing a template it holds, in every copy.
	 */
	#[Test]
	public function testARepeatedElementKeepsItsTemplateContents(): void
	{
		$this->write($this->appTemplates . '/home.html', <<<'HTML'
			<ul>
				<li data-webify-each="item in items">
					<template x-for="label in labels"><span x-text="label"></span></template>
				</li>
			</ul>
			HTML);

		$html = $this->renderer()->render('home', ['items' => ['one', 'two']]);

		self::assertSame(2, substr_count($html, '<span x-text="label">'));
	}

	/**
	 * The renderer under test, over the temporary application and theme.
	 */
	private function renderer(bool $debug = false): HtmlRenderer
	{
		$config = new Config([
			'environment' => $debug ? 'development' : 'production',
			'debug'       => $debug,
			'templates'   => ['path' => $this->appTemplates],
		]);

		$themes = self::createStub(ThemeResolverInterface::class);
		$themes->method('active')->willReturn($this->theme);
		$themes->method('themes')->willReturn([$this->theme]);

		$extensions = self::createStub(ExtensionRegistryInterface::class);
		$extensions->method('all')->willReturn([]);

		$owners = self::createStub(OwnerRegistryInterface::class);
		$owners->method('byId')->willReturnMap([
			['app', $this->appAssets],
			['canvas', $this->themeAssets],
		]);

		$pipeline = self::createStub(PipelineInterface::class);
		$pipeline->method('has')->willReturn(true);
		$pipeline->method('url')->willReturnCallback(
			static fn (AssetsInterface $provider, string $path): string => '/assets/' . $provider->getId() . '/' . $path
		);

		$parser  = new DocumentParser();
		$origin  = new NodeOrigin();
		$rewrite = new AssetReferenceRewriter($pipeline);

		return new HtmlRenderer(
			new TemplateResolver($config, $themes, $extensions, $owners),
			new LayoutResolver($themes, Environment::prepare($config), self::createStub(LoggerInterface::class)),
			$parser,
			$rewrite,
			new RegionComposer(Environment::prepare($config), $parser, self::createStub(LoggerInterface::class)),
			new PartialIncluder(
				new TemplateResolver($config, $themes, $extensions, $owners),
				$parser,
				$rewrite
			),
			new LayoutDataGuard(
				Environment::prepare($config),
				new ValueReader(),
				self::createStub(LoggerInterface::class)
			),
			new DataBinder(
				Environment::prepare($config),
				$parser,
				new ValueReader(),
				self::createStub(LoggerInterface::class)
			),
			new MarkingInjector()
		);
	}

	/**
	 * Writes a file, creating its folder when it does not exist yet.
	 */
	private function write(string $path, string $contents): void
	{
		file_put_contents($path, $contents);
	}

	/**
	 * Recursively remove a directory and its contents.
	 */
	private function removeDirectory(string $path): void
	{
		if (!is_dir($path)) {
			return;
		}

		$scandir = scandir($path);
		$items   = array_diff(false === $scandir ? [] : $scandir, ['.', '..']);

		foreach ($items as $item) {
			$itemPath = $path . '/' . $item;

			if (is_dir($itemPath)) {
				$this->removeDirectory($itemPath);
			} else {
				unlink($itemPath);
			}
		}

		rmdir($path);
	}
}
