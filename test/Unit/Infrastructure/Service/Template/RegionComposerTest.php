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

use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\TemplateBindingException;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Service\Template\{DocumentParser, NodeOrigin, RegionComposer};
use Webify\Base\Infrastructure\ValueObject\{LayoutIdentifier, ResolvedLayout, TemplateSource};

use function substr_count;

/**
 * Proves how a template's filled pieces move into the layout's regions.
 *
 * @internal
 */
#[CoversClass(RegionComposer::class)]
#[UsesClass(DocumentParser::class)]
#[UsesClass(NodeOrigin::class)]
#[UsesClass(LayoutIdentifier::class)]
#[UsesClass(ResolvedLayout::class)]
#[UsesClass(TemplateSource::class)]
#[UsesClass(Environment::class)]
#[UsesClass(Config::class)]
#[UsesClass(TemplateBindingException::class)]
final class RegionComposerTest extends TestCase
{
	/**
	 * Origins recorded for the composed nodes.
	 */
	private NodeOrigin $origin;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->origin = new NodeOrigin();
	}

	/**
	 * Test that a template that fills nothing fills `content` with its
	 * ordinary top-level markup, so the common page needs no wrapper.
	 */
	#[Test]
	public function testImplicitContentIsTheTemplatesTopLevelMarkup(): void
	{
		$document = $this->compose(
			'<!DOCTYPE html><html><head><title>Canvas</title></head><body>'
			. '<main data-webify-region="content"><p>Preview</p></main></body></html>',
			'<p>Hello</p><p>World</p>'
		);

		$content = $document->querySelector('main');

		self::assertNotNull($content);
		self::assertSame('HelloWorld', $content->textContent);
		self::assertStringNotContainsString('Preview', $content->textContent);
	}

	/**
	 * Test that an element filling a region replaces the representative
	 * content and carries its own subtree.
	 */
	#[Test]
	public function testAFilledElementReplacesThePreviewContent(): void
	{
		$document = $this->compose(
			'<!DOCTYPE html><html><head><title>Canvas</title></head><body>'
			. '<aside data-webify-region="sidebar"><p>Preview</p></aside>'
			. '<main data-webify-region="content"></main></body></html>',
			'<section data-webify-fill="sidebar"><h2>News</h2></section><p>Body</p>',
			['sidebar']
		);

		$sidebar = $document->querySelector('aside');

		self::assertNotNull($sidebar);
		self::assertSame(
			'<section data-webify-fill="sidebar"><h2>News</h2></section>',
			$sidebar->innerHTML
		);
		self::assertSame('Body', $document->querySelector('main')?->textContent);
	}

	/**
	 * Test that two elements filling the same region are appended in document
	 * order.
	 */
	#[Test]
	public function testTwoFillsOfTheSameRegionAreAppendedInOrder(): void
	{
		$document = $this->compose(
			'<!DOCTYPE html><html><head><title>Canvas</title></head><body>'
			. '<main data-webify-region="content"></main></body></html>',
			'<p data-webify-fill="content">First</p><p data-webify-fill="content">Second</p>'
		);

		$content = $document->querySelector('main');

		self::assertNotNull($content);
		self::assertSame(
			'<p data-webify-fill="content">First</p><p data-webify-fill="content">Second</p>',
			$content->innerHTML
		);
	}

	/**
	 * Test that a template filling `document-head` replaces the layout's title
	 * with its own head tags, so they land directly in the head.
	 */
	#[Test]
	public function testTheHeadRegionReplacesTheLayoutsTitle(): void
	{
		$document = $this->compose(
			'<!DOCTYPE html><html><head>'
			. '<title data-webify-region="document-head">Canvas</title></head><body>'
			. '<main data-webify-region="content"></main></body></html>',
			'<title data-webify-fill="document-head">Page</title>'
			. '<meta data-webify-fill="document-head" name="description" content="A page"><p>Body</p>'
		);

		self::assertSame('Page', $document->title);
		self::assertSame('A page', $document->querySelector('meta[name="description"]')?->getAttribute('content'));
		self::assertNull($document->querySelector('head > title[data-webify-region]'));
	}

	/**
	 * Test that a template may supply a title and still fill `content` with
	 * its ordinary markup, which is the common case.
	 */
	#[Test]
	public function testATemplateFillingTheHeadStillFillsContent(): void
	{
		$document = $this->compose(
			'<!DOCTYPE html><html><head>'
			. '<title data-webify-region="document-head">Canvas</title></head><body>'
			. '<main data-webify-region="content"></main></body></html>',
			'<title data-webify-fill="document-head">Page</title><p>Body</p>'
		);

		self::assertSame('Body', $document->querySelector('main')?->textContent);
	}

	/**
	 * Test that the layout keeps its own title when the template supplies none.
	 */
	#[Test]
	public function testTheLayoutTitleSurvivesWhenNothingFillsIt(): void
	{
		$document = $this->compose(
			'<!DOCTYPE html><html><head>'
			. '<title data-webify-region="document-head">Canvas</title></head><body>'
			. '<main data-webify-region="content"></main></body></html>',
			'<p>Body</p>'
		);

		self::assertSame('Canvas', $document->title);
	}

	/**
	 * Test that a fill inside another fill is reported while developing: the
	 * outer element already carries the inner one into its region.
	 */
	#[Test]
	public function testANestedFillIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('inside another fill');

		$this->compose(
			'<!DOCTYPE html><html><head><title>Canvas</title></head><body>'
			. '<main data-webify-region="content"></main></body></html>',
			'<section data-webify-fill="content"><p data-webify-fill="content">News</p></section>',
			debug: true
		);
	}

	/**
	 * Test that a fill inside an ordinary element is refused while developing,
	 * because moving only the marked child would leave an empty wrapper.
	 */
	#[Test]
	public function testAWrappedFillIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('top level');

		$this->compose(
			'<!DOCTYPE html><html><head><title>Canvas</title></head><body>'
			. '<main data-webify-region="content"></main></body></html>',
			'<div><p data-webify-fill="content">News</p></div>',
			debug: true
		);
	}

	/**
	 * Test that production ignores a nested marker and keeps the markup once,
	 * inside the fill the author actually wrote at the top level.
	 */
	#[Test]
	public function testANestedFillIsIgnoredAndKeptOnceInProduction(): void
	{
		/** @var LoggerInterface&MockObject $logger */
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects(self::once())->method('warning')->with(self::stringContains('top level'));

		$document = $this->compose(
			'<!DOCTYPE html><html><head><title>Canvas</title></head><body>'
			. '<main data-webify-region="content"></main></body></html>',
			'<section data-webify-fill="content"><p data-webify-fill="content">News</p></section>',
			debug: false,
			logger: $logger
		);

		$content = $document->querySelector('main');

		self::assertNotNull($content);
		self::assertSame(1, substr_count($content->innerHTML, 'News'));
	}

	/**
	 * Test that filling a region the layout does not offer is reported while
	 * developing, because a renamed region would lose content quietly.
	 */
	#[Test]
	public function testAnUndeclaredRegionIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('aside');

		$this->compose(
			'<!DOCTYPE html><html><head><title>Canvas</title></head><body>'
			. '<main data-webify-region="content"></main></body></html>',
			'<p data-webify-fill="aside">News</p><p>Body</p>',
			debug: true
		);
	}

	/**
	 * Test that production drops the stale fill and logs it rather than
	 * taking the page down.
	 */
	#[Test]
	public function testAnUndeclaredRegionIsDroppedAndLoggedInProduction(): void
	{
		/** @var LoggerInterface&MockObject $logger */
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects(self::once())->method('warning')->with(self::stringContains('aside'));

		$document = $this->compose(
			'<!DOCTYPE html><html><head><title>Canvas</title></head><body>'
			. '<main data-webify-region="content"></main></body></html>',
			'<p data-webify-fill="aside">News</p><p>Body</p>',
			debug: false,
			logger: $logger
		);

		self::assertSame('Body', $document->querySelector('main')?->textContent);
		self::assertStringNotContainsString('News', $document->saveHtml());
	}

	/**
	 * Test that a layout with no content region and a template that fills
	 * nothing is reported while developing.
	 */
	#[Test]
	public function testALayoutWithoutContentRegionIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);

		$this->compose(
			'<!DOCTYPE html><html><head><title>Canvas</title></head><body>'
			. '<aside data-webify-region="sidebar"></aside></body></html>',
			'<p>Body</p>',
			['sidebar'],
			debug: true
		);
	}

	/**
	 * Reads a layout and a template and composes them.
	 *
	 * @param list<string> $regions
	 */
	private function compose(
		string $layoutHtml,
		string $templateHtml,
		array $regions = ['content'],
		bool $debug = false,
		?LoggerInterface $logger = null,
	): HTMLDocument {
		$document = HTMLDocument::createFromString($layoutHtml, LIBXML_NOERROR);
		$fragment = HTMLDocument::createFromString($templateHtml, LIBXML_NOERROR);

		if (null !== $document->documentElement) {
			$this->origin->remember($document->documentElement, 'layout.html');
		}

		if (null !== $fragment->documentElement) {
			$this->origin->remember($fragment->documentElement, 'template.html');
		}

		$layout = new ResolvedLayout(
			LayoutIdentifier::fromString('default'),
			'layout.html',
			$regions,
			new TemplateSource('/theme/templates')
		);

		$composer = new RegionComposer(
			Environment::prepare(new Config([
				'environment' => $debug ? 'development' : 'production',
				'debug'       => $debug,
			])),
			new DocumentParser(),
			$logger ?? self::createStub(LoggerInterface::class)
		);

		$composer->compose($document, $fragment, $layout, 'template.html', $this->origin);

		return $document;
	}
}
