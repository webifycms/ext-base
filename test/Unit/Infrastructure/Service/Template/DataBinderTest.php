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

use Dom\{Element, HTMLDocument};
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Webify\Base\Contract\Html\SafeHtml;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\TemplateBindingException;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Service\Template\Binding\{BoundUrlGuard, PathExpression, ValueReader};
use Webify\Base\Infrastructure\Service\Template\{DataBinder, DocumentParser, NodeOrigin};

use function is_string;

/**
 * Proves the attribute language: what a page prints, what it repeats, and how
 * a mistake is treated while developing and in production.
 *
 * @internal
 */
#[CoversClass(DataBinder::class)]
#[UsesClass(DocumentParser::class)]
#[UsesClass(NodeOrigin::class)]
#[UsesClass(ValueReader::class)]
#[UsesClass(PathExpression::class)]
#[UsesClass(BoundUrlGuard::class)]
#[UsesClass(SafeHtml::class)]
#[UsesClass(Environment::class)]
#[UsesClass(Config::class)]
#[UsesClass(TemplateBindingException::class)]
final class DataBinderTest extends TestCase
{
	/**
	 * Test that text is written into the element and any markup in the value
	 * is shown as text, never as part of the page.
	 */
	#[Test]
	public function testTextIsWrittenAsText(): void
	{
		$document = $this->bind('<p data-webify-text="title"></p>', ['title' => '<b>Hi</b>']);

		self::assertSame('<b>Hi</b>', $document->querySelector('p')?->textContent);
		self::assertNull($document->querySelector('b'));
	}

	/**
	 * Test the small conversions an author relies on: a missing value prints
	 * nothing, a true prints `1`, and a false prints nothing.
	 */
	#[Test]
	public function testTextConvertsValuesTheExpectedWay(): void
	{
		$document = $this->bind(
			'<p data-webify-text="none"></p><p data-webify-text="yes"></p><p data-webify-text="no"></p>',
			['none' => null, 'yes' => true, 'no' => false]
		);

		$paragraphs = $document->querySelectorAll('p');

		self::assertSame('', $this->element($document, 'p', 0)->textContent);
		self::assertSame('1', $this->element($document, 'p', 1)->textContent);
		self::assertSame('', $this->element($document, 'p', 2)->textContent);
	}

	/**
	 * Test that trusted markup is written as markup.
	 */
	#[Test]
	public function testTrustedHtmlIsWrittenAsMarkup(): void
	{
		$document = $this->bind(
			'<div data-webify-html="body"></div>',
			['body' => SafeHtml::fromString('<p>Trusted</p>')]
		);

		self::assertSame('<p>Trusted</p>', $document->querySelector('div')?->innerHTML);
	}

	/**
	 * Test that raw HTML that was not marked as trusted is refused in every
	 * environment, because printing it would be a hole the author did not
	 * choose.
	 */
	#[Test]
	public function testUntrustedHtmlIsRefusedEvenInProduction(): void
	{
		$this->expectException(TemplateBindingException::class);

		$this->bind('<div data-webify-html="body"></div>', ['body' => '<p>Raw</p>'], debug: false);
	}

	/**
	 * Test that an attribute is written, and that a null value removes the
	 * attribute rather than printing the word.
	 */
	#[Test]
	public function testAttributesAreWrittenAndRemoved(): void
	{
		$document = $this->bind(
			'<a data-webify-attr-href="url" href="/old">Link</a>'
			. '<img data-webify-attr-src="none" src="/old.png" alt="">',
			['url' => '/new', 'none' => null]
		);

		self::assertSame('/new', $document->querySelector('a')?->getAttribute('href'));
		self::assertFalse($document->querySelector('img')?->hasAttribute('src'));
	}

	/**
	 * Test that an attribute which can run code is reported while developing.
	 *
	 * Escaping the value does not make an event handler safe, because the
	 * browser still treats it as code.
	 */
	#[Test]
	public function testAnUnsafeAttributeIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('onerror');

		$this->bind('<img data-webify-attr-onerror="message">', ['message' => 'alert(1)'], debug: true);
	}

	/**
	 * Test that production never writes an unsafe attribute, even though the
	 * template binding itself is removed at the end of the render.
	 */
	#[Test]
	public function testAnUnsafeAttributeIsNotWrittenInProduction(): void
	{
		$document = $this->bind(
			'<img data-webify-attr-onerror="message" data-webify-attr-class="kind">',
			['message' => 'alert(1)', 'kind' => 'photo'],
			debug: false
		);

		$image = $document->querySelector('img');

		self::assertNotNull($image);
		self::assertFalse($image->hasAttribute('onerror'));
		self::assertSame('photo', $image->getAttribute('class'));
	}

	/**
	 * Test that an attribute outside the template language is reported while
	 * developing, even when the name itself is harmless.
	 */
	#[Test]
	public function testAnUnsupportedAttributeIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('srcset');

		$this->bind('<img data-webify-attr-srcset="images">', ['images' => '/a.png 1x'], debug: true);
	}

	/**
	 * Test that production leaves out an unsupported attribute and says why,
	 * so a page still renders without a broken value.
	 */
	#[Test]
	public function testAnUnsupportedAttributeIsNotWrittenInProduction(): void
	{
		$logger = self::createMock(LoggerInterface::class);
		$logger->expects(self::once())
			->method('warning')
			->with(self::stringContains('srcset'))
		;

		$document = $this->bind(
			'<img data-webify-attr-srcset="images" data-webify-attr-alt="label">',
			['images' => '/a.png 1x', 'label' => 'Photo'],
			debug: false,
			logger: $logger
		);

		$image = $document->querySelector('img');

		self::assertNotNull($image);
		self::assertFalse($image->hasAttribute('srcset'));
		self::assertSame('Photo', $image->getAttribute('alt'));
	}

	/**
	 * Test that ordinary web addresses, paths and contact links can be written.
	 */
	#[Test]
	public function testSafeUrlsAreWritten(): void
	{
		$document = $this->bind(
			'<a data-webify-attr-href="web">Web</a>'
			. '<a data-webify-attr-href="mail">Mail</a>'
			. '<a data-webify-attr-href="phone">Phone</a>'
			. '<img data-webify-attr-src="image" alt="">',
			[
				'web'   => 'https://example.test/page',
				'mail'  => 'mailto:hello@example.test',
				'phone' => 'tel:+15550100',
				'image' => '/images/photo.png',
			]
		);

		self::assertSame('https://example.test/page', $this->element($document, 'a', 0)->getAttribute('href'));
		self::assertSame('mailto:hello@example.test', $this->element($document, 'a', 1)->getAttribute('href'));
		self::assertSame('tel:+15550100', $this->element($document, 'a', 2)->getAttribute('href'));
		self::assertSame('/images/photo.png', $document->querySelector('img')?->getAttribute('src'));
	}

	/**
	 * Test that an address which runs code is reported while developing, even
	 * when invisible characters are hidden inside the scheme.
	 */
	#[Test]
	public function testAnUnsafeUrlIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('javascript:alert(1)');

		$this->bind('<a data-webify-attr-href="url">Link</a>', [
			'url' => "java\nscript:alert(1)",
		], debug: true);
	}

	/**
	 * Test that production keeps the old address when new data would run code.
	 */
	#[Test]
	public function testAnUnsafeUrlIsNotWrittenInProduction(): void
	{
		$logger = self::createMock(LoggerInterface::class);
		$logger->expects(self::once())
			->method('warning')
			->with(self::stringContains('javascript'))
		;

		$document = $this->bind(
			'<a data-webify-attr-href="url" href="/safe">Link</a>',
			['url' => 'javascript:alert(1)'],
			debug: false,
			logger: $logger
		);

		self::assertSame('/safe', $document->querySelector('a')?->getAttribute('href'));
	}

	/**
	 * Test that a contact link cannot be used where the browser only loads a
	 * file, because the two kinds of address have different rules.
	 */
	#[Test]
	public function testAMailLinkIsNotAllowedInSrc(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('mailto');

		$this->bind('<img data-webify-attr-src="url" alt="">', ['url' => 'mailto:hello@example.test'], debug: true);
	}

	/**
	 * Test that a data address cannot be written into an image source, because
	 * it can carry a whole document inside the link.
	 */
	#[Test]
	public function testADataUrlIsRefused(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('data:');

		$this->bind('<img data-webify-attr-src="url" alt="">', ['url' => 'data:text/plain,hello'], debug: true);
	}

	/**
	 * Test that a refresh header's content cannot be written from data, because
	 * it would move the page without the author seeing an address in the markup.
	 */
	#[Test]
	public function testARefreshHeaderContentIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('content');

		$this->bind(
			'<meta http-equiv="refresh" data-webify-attr-content="jump">',
			['jump' => '0;url=https://example.test'],
			debug: true
		);
	}

	/**
	 * Test that production leaves a refresh header's content alone.
	 */
	#[Test]
	public function testARefreshHeaderContentIsNotWrittenInProduction(): void
	{
		$logger = self::createMock(LoggerInterface::class);
		$logger->expects(self::once())
			->method('warning')
			->with(self::stringContains('content'))
		;

		$document = $this->bind(
			'<meta http-equiv="refresh" data-webify-attr-content="jump">',
			['jump' => '0;url=https://example.test'],
			debug: false,
			logger: $logger
		);

		self::assertFalse($document->querySelector('meta')?->hasAttribute('content'));
	}

	/**
	 * Test that a binding on a script element is reported while developing,
	 * because the browser keeps its contents as text.
	 */
	#[Test]
	public function testABindingOnARawTextElementIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('script');

		$this->bind('<script data-webify-text="code">var a = 1;</script>', ['code' => 'alert(1)'], debug: true);
	}

	/**
	 * Test that a binding inside a noscript element is reported while
	 * developing, even though that content is parsed as markup.
	 */
	#[Test]
	public function testABindingInsideARawTextElementIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('noscript');

		$this->bind(
			'<noscript><p data-webify-text="message">Fallback</p></noscript>',
			['message' => 'Changed'],
			debug: true
		);
	}

	/**
	 * Test that production leaves raw-text content untouched and still binds
	 * the rest of the page.
	 */
	#[Test]
	public function testABindingInsideARawTextElementIsIgnoredInProduction(): void
	{
		$logger = self::createMock(LoggerInterface::class);
		$logger->expects(self::once())
			->method('warning')
			->with(self::stringContains('noscript'))
		;

		$document = $this->bind(
			'<noscript><p data-webify-text="message">Fallback</p></noscript>'
			. '<p data-webify-text="title">Old</p>',
			['message' => 'Changed', 'title' => 'New'],
			debug: false,
			logger: $logger
		);

		self::assertSame('Fallback', $document->querySelector('noscript p')?->textContent);
		self::assertSame('New', $this->element($document, 'p', 1)->textContent);
	}

	/**
	 * Test that a name with a colon is refused: it could write a namespaced
	 * attribute the template language does not know about.
	 */
	#[Test]
	public function testANamespacedAttributeIsRefusedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('xlink:href');

		$this->bind('<svg><use data-webify-attr-xlink:href="url"></use></svg>', ['url' => '/icon.svg'], debug: true);
	}

	/**
	 * Test that an `if` keeps or removes an element according to the value.
	 */
	#[Test]
	public function testIfKeepsOrRemovesAnElement(): void
	{
		$document = $this->bind(
			'<p data-webify-if="shown">Shown</p><p data-webify-if="hidden">Hidden</p>',
			['shown' => true, 'hidden' => false]
		);

		self::assertSame('Shown', $document->querySelector('p')?->textContent);
		self::assertSame(1, $document->querySelectorAll('p')->length);
	}

	/**
	 * Test that `unless` is the mirror image of `if`.
	 */
	#[Test]
	public function testUnlessKeepsOrRemovesAnElement(): void
	{
		$document = $this->bind(
			'<p data-webify-unless="hidden">Shown</p><p data-webify-unless="shown">Hidden</p>',
			['shown' => true, 'hidden' => false]
		);

		self::assertSame('Shown', $document->querySelector('p')?->textContent);
		self::assertSame(1, $document->querySelectorAll('p')->length);
	}

	/**
	 * Test that both conditions on one element are reported while developing,
	 * because only one answer can be acted on.
	 */
	#[Test]
	public function testConflictingConditionsAreReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);

		$this->bind('<p data-webify-if="shown" data-webify-unless="hidden">Both</p>', [
			'shown'  => true,
			'hidden' => false,
		], debug: true);
	}

	/**
	 * Test that production acts on the `if` and ignores the `unless`, so a
	 * page still renders.
	 */
	#[Test]
	public function testConflictingConditionsFavourTheIfInProduction(): void
	{
		$document = $this->bind('<p data-webify-if="shown" data-webify-unless="hidden">Both</p>', [
			'shown'  => true,
			'hidden' => false,
		], debug: false);

		self::assertSame(1, $document->querySelectorAll('p')->length);
	}

	/**
	 * Test that a repeat makes one copy per item and each copy reads its own
	 * item, which is the reason the walker is element by element.
	 */
	#[Test]
	public function testARepeatGivesEachCopyItsOwnItem(): void
	{
		$document = $this->bind(
			'<ul><li data-webify-each="post in posts" data-webify-text="post.title"></li></ul>',
			['posts' => [['title' => 'First'], ['title' => 'Second']]]
		);

		$items = $document->querySelectorAll('li');

		self::assertSame(2, $items->length);
		self::assertSame('First', $this->element($document, 'li', 0)->textContent);
		self::assertSame('Second', $this->element($document, 'li', 1)->textContent);
	}

	/**
	 * Test that the loop values are available inside the repeat.
	 */
	#[Test]
	public function testTheLoopValuesAreAvailableInsideTheRepeat(): void
	{
		$document = $this->bind(
			'<ul><li data-webify-each="post in posts" data-webify-text="loop.position"></li></ul>',
			['posts' => ['a', 'b', 'c']]
		);

		$items = $document->querySelectorAll('li');

		self::assertSame('1', $this->element($document, 'li', 0)->textContent);
		self::assertSame('3', $this->element($document, 'li', 2)->textContent);
	}

	/**
	 * Test that a repeat over a map still makes one copy per value, with the
	 * positions a template expects.
	 *
	 * A controller may pass an array keyed by name. Keys are not positions, so
	 * using one as a number would stop the page from rendering.
	 */
	#[Test]
	public function testARepeatOverAMapUsesValuesInOrder(): void
	{
		$document = $this->bind(
			'<ul><li data-webify-each="item in items" data-webify-text="loop.position"></li></ul>',
			['items' => ['first' => 'A', 'second' => 'B']]
		);

		$items = $document->querySelectorAll('li');

		self::assertSame(2, $items->length);
		self::assertSame('1', $this->element($document, 'li', 0)->textContent);
		self::assertSame('2', $this->element($document, 'li', 1)->textContent);
	}

	/**
	 * Test that a repeated element's own children are processed in the item's
	 * scope, including a condition.
	 */
	#[Test]
	public function testARepeatedElementsChildrenReadTheItemScope(): void
	{
		$document = $this->bind(
			'<ul><li data-webify-each="post in posts">'
			. '<span data-webify-text="post.title"></span>'
			. '<em data-webify-if="post.draft">Draft</em>'
			. '</li></ul>',
			['posts' => [['title' => 'One', 'draft' => false], ['title' => 'Two', 'draft' => true]]]
		);

		$items = $document->querySelectorAll('li');

		self::assertSame('One', $this->element($document, 'li', 0)->textContent);
		self::assertSame('TwoDraft', $this->element($document, 'li', 1)->textContent);
	}

	/**
	 * Test that a value that cannot be repeated is reported while developing.
	 */
	#[Test]
	public function testANonRepeatableValueIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);

		$this->bind(
			'<ul><li data-webify-each="post in posts"></li></ul>',
			['posts' => 'a string'],
			debug: true
		);
	}

	/**
	 * Test that production removes the repeated element instead of showing one
	 * copy built from nothing.
	 */
	#[Test]
	public function testANonRepeatableValueRemovesTheElementInProduction(): void
	{
		$document = $this->bind(
			'<ul><li data-webify-each="post in posts">Item</li></ul>',
			['posts' => 'a string'],
			debug: false
		);

		self::assertSame(0, $document->querySelectorAll('li')->length);
	}

	/**
	 * Test that a repeated element's own condition is answered against the
	 * collection before it is copied.
	 */
	#[Test]
	public function testAConditionOnARepeatedElementIsAnsweredFirst(): void
	{
		$document = $this->bind(
			'<ul><li data-webify-each="post in posts" data-webify-if="posts">Item</li></ul>',
			['posts' => ['a', 'b']]
		);

		self::assertSame(2, $document->querySelectorAll('li')->length);
	}

	/**
	 * Test that a missing value is reported while developing rather than
	 * printed as nothing.
	 */
	#[Test]
	public function testAMissingValueIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('title');

		$this->bind('<p data-webify-text="title"></p>', [], debug: true);
	}

	/**
	 * Test that production prints nothing for a missing value.
	 */
	#[Test]
	public function testAMissingValuePrintsNothingInProduction(): void
	{
		$document = $this->bind('<p data-webify-text="title">Fallback</p>', [], debug: false);

		self::assertSame('', $document->querySelector('p')?->textContent);
	}

	/**
	 * Test that an expression with an operator is reported while developing,
	 * because the language has no operators.
	 */
	#[Test]
	public function testAMalformedExpressionIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);

		$this->bind('<p data-webify-text="title || fallback"></p>', ['title' => 'Hi'], debug: true);
	}

	/**
	 * Test that production ignores a malformed expression.
	 */
	#[Test]
	public function testAMalformedExpressionIsIgnoredInProduction(): void
	{
		$document = $this->bind(
			'<p data-webify-text="title || fallback">Fallback</p>',
			['title' => 'Hi'],
			debug: false
		);

		self::assertSame('Fallback', $document->querySelector('p')?->textContent);
	}

	/**
	 * Test that an attribute that looks like the engine's but is not is
	 * reported while developing, because it is nearly always a typo.
	 */
	#[Test]
	public function testAnUnknownAttributeIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('data-webify-txet');

		$this->bind('<p data-webify-txet="title"></p>', ['title' => 'Hi'], debug: true);
	}

	/**
	 * Test that production leaves an unknown attribute alone, and the final
	 * strip removes it.
	 */
	#[Test]
	public function testAnUnknownAttributeIsIgnoredInProduction(): void
	{
		$document = $this->bind('<p data-webify-txet="title">Shown</p>', ['title' => 'Hi'], debug: false);

		$paragraph = $this->element($document, 'p');

		self::assertSame('Shown', $paragraph->textContent);
		self::assertFalse($paragraph->hasAttribute('data-webify-txet'));
	}

	/**
	 * Test that a binding on a `<template>` carrier is reported while
	 * developing, because the parser hides its contents from the walker.
	 */
	#[Test]
	public function testABindingOnATemplateIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);

		$this->bind('<template data-webify-text="title"></template>', ['title' => 'Hi'], debug: true);
	}

	/**
	 * Test that the placeholder content a theme shows when opened directly is
	 * removed from a rendered page.
	 */
	#[Test]
	public function testPreviewContentIsRemoved(): void
	{
		$document = $this->bind('<main><p data-webify-preview>Preview</p><p>Body</p></main>', []);

		self::assertNull($document->querySelector('[data-webify-preview]'));
		self::assertSame('Body', $document->querySelector('main')?->textContent);
	}

	/**
	 * Test that no trace of the attribute language survives in the page.
	 */
	#[Test]
	public function testTheAttributeLanguageIsStripped(): void
	{
		$document = $this->bind(
			'<p data-webify-text="title" data-webify-attr-class="kind">Hi</p>',
			['title' => 'Hi', 'kind' => 'lead']
		);

		$paragraph = $document->querySelector('p');

		self::assertNotNull($paragraph);
		self::assertSame('lead', $paragraph->getAttribute('class'));

		foreach ($paragraph->getAttributeNames() as $name) {
			if (is_string($name)) {
				self::assertStringStartsNotWith('data-webify-', $name);
			}
		}
	}

	/**
	 * One element of a selection, proved present so a test can read it.
	 */
	private function element(HTMLDocument $document, string $selector, int $index = 0): Element
	{
		$node = $document->querySelectorAll($selector)->item($index);

		self::assertInstanceOf(Element::class, $node);

		return $node;
	}

	/**
	 * Binds the body markup to the data and returns the document.
	 *
	 * @param array<string, mixed> $data
	 */
	private function bind(
		string $markup,
		array $data,
		bool $debug = false,
		?LoggerInterface $logger = null
	): HTMLDocument {
		$document = HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head></head><body>' . $markup . '</body></html>',
			LIBXML_NOERROR
		);
		$origin   = new NodeOrigin();

		if (null !== $document->documentElement) {
			$origin->remember($document->documentElement, 'page.html');
		}

		$binder = new DataBinder(
			Environment::prepare(new Config([
				'environment' => $debug ? 'development' : 'production',
				'debug'       => $debug,
			])),
			new DocumentParser(),
			new ValueReader(),
			$logger ?? self::createStub(LoggerInterface::class)
		);

		$binder->bind($document, $data, $origin);
		$binder->cleanup($document);

		return $document;
	}
}
