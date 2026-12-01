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
use Webify\Base\Infrastructure\Exception\TemplateNotFoundException;

/**
 * TemplateNotFoundExceptionTest tests the functionality of the
 * TemplateNotFoundException class.
 *
 * @internal
 */
#[CoversClass(TemplateNotFoundException::class)]
#[CoversClass(ExceptionTranslation::class)]
#[UsesClass(TranslatableExceptionInterface::class)]
final class TemplateNotFoundExceptionTest extends TestCase
{
	/**
	 * Test that the exception implements the TranslatableExceptionInterface.
	 */
	#[Test]
	public function testImplementsTranslatableExceptionInterface(): void
	{
		$exception = TemplateNotFoundException::forView('home');

		self::assertInstanceOf(TranslatableExceptionInterface::class, $exception);
	}

	/**
	 * Test that the view factory names the page that could not be found.
	 */
	#[Test]
	public function testForViewNamesThePage(): void
	{
		$exception = TemplateNotFoundException::forView('home');

		self::assertSame('base.view', $exception->translation->group);
		self::assertSame('view_not_found', $exception->translation->key);
		self::assertSame(['view' => 'home'], $exception->translation->params);
		self::assertStringContainsString('home', $exception->getMessage());
	}

	/**
	 * Test that the partial factory names the partial that no source supplies.
	 */
	#[Test]
	public function testForPartialNamesThePartial(): void
	{
		$exception = TemplateNotFoundException::forPartial('admin/sidebar');

		self::assertSame('base.view', $exception->translation->group);
		self::assertSame('partial_not_found', $exception->translation->key);
		self::assertSame(['partial' => 'admin/sidebar'], $exception->translation->params);
		self::assertStringContainsString('admin/sidebar', $exception->getMessage());
	}
}
