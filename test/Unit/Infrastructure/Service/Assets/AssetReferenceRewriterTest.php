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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Assets;

use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Contract\Assets\PipelineInterface;
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Exception\AssetNotFoundException;
use Webify\Base\Infrastructure\Service\Assets\AssetReferenceRewriter;
use Webify\Base\Infrastructure\ValueObject\TemplateSource;

/**
 * Proves that a template's `assets/…` references become the published
 * addresses of the package that wrote the template.
 *
 * @internal
 */
#[CoversClass(AssetReferenceRewriter::class)]
#[UsesClass(TemplateSource::class)]
#[UsesClass(AssetNotFoundException::class)]
final class AssetReferenceRewriterTest extends TestCase
{
	/**
	 * Test that every fetch attribute starting with `assets/` is rewritten,
	 * while a reference that already points somewhere is left alone.
	 */
	#[Test]
	public function testRewritesOnlyTheWritingPackagesReferences(): void
	{
		$assets   = self::createStub(AssetsInterface::class);
		$pipeline = self::createStub(PipelineInterface::class);
		$source   = new TemplateSource('/theme/templates', $assets);

		$pipeline->method('has')->willReturn(true);
		$pipeline->method('url')->willReturnCallback(
			static fn (AssetsInterface $provider, string $path): string => '/assets/theme/' . $path
		);

		$document = $this->parse(
			'<link rel="stylesheet" href="assets/css/app.css">'
			. '<img src="assets/img/logo.png" alt="">'
			. '<video poster="assets/img/poster.jpg"></video>'
			. '<a href="https://example.com">outside</a>'
			. '<a href="/about">a path</a>'
		);

		new AssetReferenceRewriter($pipeline)->rewrite($document, $source);

		self::assertSame('/assets/theme/css/app.css', $document->querySelector('link')?->getAttribute('href'));
		self::assertSame('/assets/theme/img/logo.png', $document->querySelector('img')?->getAttribute('src'));
		self::assertSame('/assets/theme/img/poster.jpg', $document->querySelector('video')?->getAttribute('poster'));
		self::assertSame('https://example.com', $document->querySelector('a[href^="https"]')?->getAttribute('href'));
		self::assertSame('/about', $document->querySelector('a[href="/about"]')?->getAttribute('href'));
	}

	/**
	 * Test that only the `assets/…` candidates of a responsive image set are
	 * rewritten, and that size descriptors and outside addresses stay put.
	 */
	#[Test]
	public function testRewritesAssetCandidatesInResponsiveImageSets(): void
	{
		$assets   = self::createStub(AssetsInterface::class);
		$pipeline = self::createStub(PipelineInterface::class);
		$source   = new TemplateSource('/theme/templates', $assets);

		$pipeline->method('has')->willReturn(true);
		$pipeline->method('url')->willReturnCallback(
			static fn (AssetsInterface $provider, string $path): string => '/assets/theme/' . $path
		);

		$document = $this->parse(
			'<img srcset="assets/img/small.png 480w, /shared/medium.png 800w, assets/img/large.png 2x" alt="">'
			. '<link rel="preload" as="image" '
			. 'imagesrcset="assets/img/hero.png 1024w, https://example.com/hero.png 2048w">'
		);

		new AssetReferenceRewriter($pipeline)->rewrite($document, $source);

		self::assertSame(
			'/assets/theme/img/small.png 480w, /shared/medium.png 800w, /assets/theme/img/large.png 2x',
			$document->querySelector('img')?->getAttribute('srcset')
		);
		self::assertSame(
			'/assets/theme/img/hero.png 1024w, https://example.com/hero.png 2048w',
			$document->querySelector('link')?->getAttribute('imagesrcset')
		);
	}

	/**
	 * Test that a missing asset in a responsive set is refused instead of
	 * becoming a link to a file that was never published.
	 */
	#[Test]
	public function testRefusesAMissingAssetInAResponsiveSet(): void
	{
		$assets = self::createStub(AssetsInterface::class);

		$assets->method('getId')->willReturn('canvas');

		/** @var MockObject&PipelineInterface $pipeline */
		$pipeline = $this->createMock(PipelineInterface::class);
		$pipeline->expects(self::once())->method('has')->with($assets, 'img/missing.png')->willReturn(false);
		$pipeline->expects(self::never())->method('url');

		$document = $this->parse('<img srcset="assets/img/missing.png 2x" alt="">');

		$this->expectException(AssetNotFoundException::class);
		$this->expectExceptionMessageIsOrContains('owner "canvas"');

		new AssetReferenceRewriter($pipeline)->rewrite(
			$document,
			new TemplateSource('/theme/templates', $assets)
		);
	}

	/**
	 * Test that a reference's query string and fragment are handed to the
	 * pipeline, which owns the cache marker and keeps both.
	 */
	#[Test]
	public function testKeepsTheQueryAndTheFragment(): void
	{
		$assets   = self::createStub(AssetsInterface::class);
		$pipeline = self::createStub(PipelineInterface::class);
		$source   = new TemplateSource('/theme/templates', $assets);
		$asked    = null;

		$pipeline->method('has')->willReturnCallback(
			static function (AssetsInterface $provider, string $path) use (&$asked): bool {
				$asked = $path;

				return true;
			}
		);
		$pipeline->method('url')->willReturn('/assets/theme/icons.svg?v=1#grid');

		$document = $this->parse('<svg><use href="assets/icons.svg?v=1#grid"></use></svg>');

		new AssetReferenceRewriter($pipeline)->rewrite($document, $source);

		self::assertSame('icons.svg?v=1#grid', $asked);
		self::assertSame('/assets/theme/icons.svg?v=1#grid', $document->querySelector('use')?->getAttribute('href'));
	}

	/**
	 * Test that a source that ships no files cannot have its references
	 * resolved, and the refusal names the reference rather than producing a
	 * broken address.
	 */
	#[Test]
	public function testRefusesWhenTheSourceShipsNoFiles(): void
	{
		$pipeline = self::createStub(PipelineInterface::class);
		$document = $this->parse('<img src="assets/img/logo.png" alt="">');

		$this->expectException(AssetNotFoundException::class);
		$this->expectExceptionMessageIsOrContains('assets/img/logo.png');

		new AssetReferenceRewriter($pipeline)->rewrite($document, new TemplateSource('/app/templates'));
	}

	/**
	 * Test that a file the source's package never published is reported.
	 */
	#[Test]
	public function testRefusesAFileThePackageNeverPublished(): void
	{
		$assets = self::createStub(AssetsInterface::class);

		$assets->method('getId')->willReturn('canvas');

		/** @var MockObject&PipelineInterface $pipeline */
		$pipeline = $this->createMock(PipelineInterface::class);
		$pipeline->expects(self::once())->method('has')->willReturn(false);
		$pipeline->expects(self::never())->method('url');

		$document = $this->parse('<img src="assets/img/missing.png" alt="">');

		$this->expectException(AssetNotFoundException::class);
		$this->expectExceptionMessageIsOrContains('owner "canvas"');

		new AssetReferenceRewriter($pipeline)->rewrite(
			$document,
			new TemplateSource('/theme/templates', $assets)
		);
	}

	/**
	 * Reads the given markup as a document.
	 */
	private function parse(string $html): HTMLDocument
	{
		return HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head></head><body>' . $html . '</body></html>',
			LIBXML_NOERROR
		);
	}
}
