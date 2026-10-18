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
	 * Test that the theme-layout factory names the theme that declared a layout it
	 * does not ship.
	 */
	#[Test]
	public function testForThemeLayoutNamesTheThemeAndTheLayout(): void
	{
		$exception = TemplateNotFoundException::forThemeLayout('main', 'canvas');

		self::assertSame('base.view', $exception->translation->group);
		self::assertSame('theme_layout_not_found', $exception->translation->key);
		self::assertSame(['layout' => 'main', 'theme' => 'canvas'], $exception->translation->params);
		self::assertStringContainsString('canvas', $exception->getMessage());
		self::assertStringContainsString('main', $exception->getMessage());
	}

	/**
	 * Test that the named-layout factory names the layout and every source searched.
	 */
	#[Test]
	public function testForLayoutNamesTheLayoutAndTheSourcesSearched(): void
	{
		$exception = TemplateNotFoundException::forLayout(
			'admin/layouts/main',
			['/app/templates', '/theme/templates']
		);

		self::assertSame('layout_not_found', $exception->translation->key);
		self::assertSame(
			[
				'layout'  => 'admin/layouts/main',
				'sources' => '/app/templates, /theme/templates',
			],
			$exception->translation->params
		);
		self::assertStringContainsString('admin/layouts/main', $exception->getMessage());
		self::assertStringContainsString('/app/templates', $exception->getMessage());
		self::assertStringContainsString('/theme/templates', $exception->getMessage());
	}

	/**
	 * Test that the named-layout factory still reads well when nothing was searched.
	 */
	#[Test]
	public function testForLayoutHandlesAnEmptySourceList(): void
	{
		$exception = TemplateNotFoundException::forLayout('main', []);

		self::assertStringContainsString('(no sources)', $exception->getMessage());
	}

	/**
	 * Test that the invalid-name factory explains the fixed `layouts/` rule.
	 */
	#[Test]
	public function testForInvalidLayoutNameExplainsTheRule(): void
	{
		$exception = TemplateNotFoundException::forInvalidLayoutName('admin/dashboard');

		self::assertSame('invalid_layout_name', $exception->translation->key);
		self::assertSame(['layout' => 'admin/dashboard'], $exception->translation->params);
		self::assertStringContainsString('admin/dashboard', $exception->getMessage());
		self::assertStringContainsString('layouts/', $exception->getMessage());
	}
}
