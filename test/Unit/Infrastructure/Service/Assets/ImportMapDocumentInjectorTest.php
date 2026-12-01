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
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Contract\Assets\ImportMapInterface;
use Webify\Base\Infrastructure\Service\Assets\ImportMapDocumentInjector;

/**
 * Proves the import map is added as one script element and never parses HTML
 * that came from an owner's declarations.
 *
 * @internal
 */
#[CoversClass(ImportMapDocumentInjector::class)]
final class ImportMapDocumentInjectorTest extends TestCase
{
	/**
	 * Test that the map's JSON becomes the first script in the head.
	 */
	#[Test]
	public function testItAddsTheMapBeforeThePagesScripts(): void
	{
		$json     = '{"imports":{"app":"\/assets\/app.js"}}';
		$document = $this->document('<script>window.started = true;</script>');
		$map      = self::createStub(ImportMapInterface::class);
		$map->method('render')->willReturn($json);

		new ImportMapDocumentInjector($map)->inject($document);

		$script = $document->querySelector('head > script');

		self::assertNotNull($script);
		self::assertSame('importmap', $script->getAttribute('type'));
		self::assertSame($json, $script->textContent);
		self::assertSame($json, $document->querySelector('script[type="importmap"]')?->textContent);
	}

	/**
	 * Test that a page which already declares a map keeps its own copy.
	 */
	#[Test]
	public function testItLeavesAnExistingImportMapAlone(): void
	{
		$document = $this->document('<script type="importmap">{"imports":{}}</script>');
		$map      = $this->createMock(ImportMapInterface::class);
		$map->expects(self::never())->method('render');

		new ImportMapDocumentInjector($map)->inject($document);

		self::assertSame(1, $document->querySelectorAll('script[type="importmap"]')->length);
	}

	/**
	 * Test that an empty map adds no element to the page.
	 */
	#[Test]
	public function testItAddsNothingWhenNoOwnerDeclaredAName(): void
	{
		$document = $this->document('');
		$map      = self::createStub(ImportMapInterface::class);
		$map->method('render')->willReturn('');

		new ImportMapDocumentInjector($map)->inject($document);

		self::assertNull($document->querySelector('script[type="importmap"]'));
	}

	/**
	 * Reads a complete page with the given head content.
	 */
	private function document(string $head): HTMLDocument
	{
		return HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head>' . $head . '</head><body></body></html>',
			LIBXML_NOERROR
		);
	}
}
