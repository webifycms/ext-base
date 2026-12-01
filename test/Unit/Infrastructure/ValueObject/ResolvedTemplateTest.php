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
 * ResolvedTemplateTest tests the resolution answer: the supplying source, the
 * file it supplied, and the path the author wrote.
 *
 * @internal
 */
#[CoversClass(ResolvedTemplate::class)]
final class ResolvedTemplateTest extends TestCase
{
	/**
	 * Test that the answer carries its three parts verbatim: the source that
	 * supplied the file (whose assets its references resolve against), the
	 * absolute file itself, and the path as the author wrote it, with no
	 * second lookup between them.
	 */
	#[Test]
	public function testItCarriesTheSourceTheFileAndTheRelativePath(): void
	{
		$source = new TemplateSource('/var/www/app/themes/canvas/templates');
		$file   = '/var/www/app/themes/canvas/templates/post/view.html';

		$resolved = new ResolvedTemplate($source, $file, 'post/view.html');

		self::assertSame($source, $resolved->source);
		self::assertSame($file, $resolved->file);
		self::assertSame('post/view.html', $resolved->relativePath);
	}
}
