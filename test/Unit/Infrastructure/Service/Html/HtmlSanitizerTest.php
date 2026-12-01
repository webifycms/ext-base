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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Html;

use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Contract\Html\SafeHtml;
use Webify\Base\Infrastructure\Service\Html\HtmlSanitizer;
use Webify\Base\Infrastructure\Service\Template\Binding\BoundUrlGuard;

/**
 * Proves that markup from an untrusted source loses every part a browser could
 * act on before a template is allowed to print it as HTML.
 *
 * @internal
 */
#[CoversClass(HtmlSanitizer::class)]
#[UsesClass(SafeHtml::class)]
#[UsesClass(BoundUrlGuard::class)]
final class HtmlSanitizerTest extends TestCase
{
	/**
	 * Test that ordinary markup is kept as a trusted value, not shown as text.
	 */
	#[Test]
	public function testSafeMarkupIsKept(): void
	{
		$safe = new HtmlSanitizer()->sanitize('<p class="lead">Hello <strong>world</strong></p>');

		self::assertInstanceOf(SafeHtml::class, $safe);
		self::assertSame('<p class="lead">Hello <strong>world</strong></p>', $safe->toNative());
	}

	/**
	 * Test that code, event handlers and styling cannot ride along with the
	 * markup a page prints.
	 */
	#[Test]
	public function testActiveMarkupIsRemoved(): void
	{
		$html = new HtmlSanitizer()->sanitize(
			'<p onclick="alert(1)" style="color:red">Hi<script>alert(1)</script>'
			. '<img src="/a.png" onerror="alert(1)" srcdoc="&lt;script&gt;alert(1)&lt;/script&gt;"></p>'
		)->toNative();

		self::assertStringContainsString('<p>Hi', $html);
		self::assertStringContainsString('src="/a.png"', $html);
		self::assertStringNotContainsString('<script', $html);
		self::assertStringNotContainsString('onclick', $html);
		self::assertStringNotContainsString('onerror', $html);
		self::assertStringNotContainsString('style=', $html);
		self::assertStringNotContainsString('srcdoc=', $html);
	}

	/**
	 * Test that unsafe addresses are removed while ordinary paths, web links
	 * and contact links survive.
	 */
	#[Test]
	public function testUnsafeAddressesAreRemoved(): void
	{
		$html = new HtmlSanitizer()->sanitize(
			'<a href="javascript:alert(1)">No</a>'
			. '<img src="data:text/plain,hello" alt="">'
			. '<a href="/page">Path</a>'
			. '<a href="mailto:hello@example.test">Mail</a>'
		)->toNative();

		self::assertStringNotContainsString('javascript:', $html);
		self::assertStringNotContainsString('data:', $html);
		self::assertStringContainsString('href="/page"', $html);
		self::assertStringContainsString('href="mailto:hello@example.test"', $html);
	}

	/**
	 * Test that one unsafe candidate removes a whole image set, because the
	 * browser is free to choose that candidate.
	 */
	#[Test]
	public function testAnUnsafeImageSetIsRemoved(): void
	{
		$html = new HtmlSanitizer()->sanitize(
			'<img srcset="/a.png 1x, javascript:alert(1) 2x" alt="">'
		)->toNative();

		self::assertStringNotContainsString('srcset=', $html);
		self::assertStringNotContainsString('javascript:', $html);
	}

	/**
	 * Test that injected template instructions cannot be used to change the
	 * page after the trusted markup has been inserted.
	 */
	#[Test]
	public function testInjectedBindingsAreRemoved(): void
	{
		$html = new HtmlSanitizer()->sanitize(
			'<p data-webify-text="title" data-note="kept">Fallback</p>'
		)->toNative();

		self::assertStringNotContainsString('data-webify-', $html);
		self::assertStringContainsString('data-note="kept"', $html);
	}

	/**
	 * Test that embedded documents and vector markup cannot bring their own
	 * active content into a page.
	 */
	#[Test]
	public function testEmbeddedDocumentsAreRemoved(): void
	{
		$html = new HtmlSanitizer()->sanitize(
			'<p>Before</p><svg><script>alert(1)</script><use href="/icon.svg"></use></svg>'
			. '<math><mi>x</mi></math><iframe src="/frame"></iframe><base href="https://example.test">'
		)->toNative();

		self::assertStringContainsString('<p>Before</p>', $html);
		self::assertStringNotContainsString('<svg', $html);
		self::assertStringNotContainsString('<math', $html);
		self::assertStringNotContainsString('<iframe', $html);
		self::assertStringNotContainsString('<base', $html);
	}
}
