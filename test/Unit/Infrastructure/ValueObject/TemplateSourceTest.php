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

namespace Webify\Base\Test\Unit\Infrastructure\ValueObject;

use PHPUnit\Framework\Attributes\{CoversClass, DataProvider, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\ValueObject\TemplateSource;

/**
 * TemplateSourceTest tests the templates-path source of the resolution order.
 *
 * @internal
 */
#[CoversClass(TemplateSource::class)]
final class TemplateSourceTest extends TestCase
{
	/**
	 * Test that a source carries the templates path it was given, verbatim —
	 * the resolver does the choosing, the source only names where it points.
	 */
	#[Test]
	#[DataProvider('pathProvider')]
	public function testPathIsCarriedVerbatim(string $path): void
	{
		$source = new TemplateSource($path);

		self::assertSame($path, $source->path);
	}

	/**
	 * Templates roots as the resolver builds them: the application's configured
	 * directory, and a theme's and an extension's `getTemplatePath()` output.
	 *
	 * @return array<string, array{string}>
	 */
	public static function pathProvider(): array
	{
		return [
			'application' => ['/var/www/app/templates'],
			'theme'       => ['/var/www/app/themes/theme-canvas/templates'],
			'extension'   => ['/var/www/app/extensions/ext-admin/templates'],
			'relative'    => ['templates'],
		];
	}
}
