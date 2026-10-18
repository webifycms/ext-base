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

namespace Webify\Base\Test\Unit\Infrastructure\Exception;

use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;
use Webify\Base\Infrastructure\Exception\PartialWithoutTemplateException;

/**
 * PartialWithoutTemplateExceptionTest tests the functionality of the
 * PartialWithoutTemplateException class.
 *
 * @internal
 */
#[CoversClass(PartialWithoutTemplateException::class)]
#[CoversClass(ExceptionTranslation::class)]
#[UsesClass(TranslatableExceptionInterface::class)]
final class PartialWithoutTemplateExceptionTest extends TestCase
{
	/**
	 * Test that the exception implements the TranslatableExceptionInterface.
	 */
	#[Test]
	public function testImplementsTranslatableExceptionInterface(): void
	{
		$exception = PartialWithoutTemplateException::forPartial('partials/sidebar');

		self::assertInstanceOf(TranslatableExceptionInterface::class, $exception);
	}

	/**
	 * Test that the translation DTO is populated.
	 */
	#[Test]
	public function testTranslationIsExceptionTranslation(): void
	{
		$exception = PartialWithoutTemplateException::forPartial('partials/sidebar');

		self::assertInstanceOf(ExceptionTranslation::class, $exception->translation);
		self::assertSame('base.view', $exception->translation->group);
		self::assertSame('partial_without_template', $exception->translation->key);
		self::assertSame(['%template%' => 'partials/sidebar'], $exception->translation->params);
	}

	/**
	 * Test that the refusal names the offending template and points at both ways out.
	 */
	#[Test]
	public function testForPartialExplainsItself(): void
	{
		$exception = PartialWithoutTemplateException::forPartial('partials/sidebar');

		self::assertStringContainsString('partials/sidebar', $exception->getMessage());
		self::assertStringContainsString('ViewInterface::partial()', $exception->getMessage());
		self::assertStringContainsString('ViewInterface::render()', $exception->getMessage());
		self::assertNull($exception->getPrevious());
	}
}
