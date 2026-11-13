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

use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\ValueObject\{ResolvedTemplate, TemplateSource};

/**
 * ResolvedTemplateTest tests the resolution answer: the supplying source and
 * the file it supplied, carried together.
 *
 * @internal
 */
#[CoversClass(ResolvedTemplate::class)]
final class ResolvedTemplateTest extends TestCase
{
	/**
	 * Test that the answer carries its two halves verbatim: the source that
	 * supplied the file (the owner for the layout walk and error reporting)
	 * and the absolute file itself, with no second lookup between them.
	 */
	#[Test]
	public function testItCarriesTheSourceAndTheFileVerbatim(): void
	{
		$source = new TemplateSource('/var/www/app/themes/canvas/templates');
		$file   = '/var/www/app/themes/canvas/templates/post/view.php';

		$resolved = new ResolvedTemplate($source, $file);

		self::assertSame($source, $resolved->source);
		self::assertSame($file, $resolved->file);
	}
}
