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
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Service\Template\NodeOrigin;

/**
 * Proves that error messages can still name the source file after the cheap
 * nodes are left out of the origin map.
 *
 * @internal
 */
#[CoversClass(NodeOrigin::class)]
final class NodeOriginTest extends TestCase
{
	/**
	 * Test that elements keep their origin while plain text is not recorded.
	 */
	#[Test]
	public function testItRecordsElementsButNotText(): void
	{
		$document = HTMLDocument::createFromString(
			'<!DOCTYPE html><html><head></head><body><p>Hello</p></body></html>',
			LIBXML_NOERROR
		);
		$root     = $document->documentElement;
		$element  = $document->querySelector('p');
		$text     = $element?->firstChild;

		self::assertNotNull($root);
		self::assertNotNull($element);
		self::assertNotNull($text);

		$origin = new NodeOrigin();
		$origin->remember($root, 'page.html');

		self::assertSame('page.html', $origin->fileOf($element));
		self::assertNull($origin->origin($text));
	}
}
