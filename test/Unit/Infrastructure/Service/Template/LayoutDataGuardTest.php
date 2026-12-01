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

use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\TemplateBindingException;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Service\Template\Binding\ValueReader;
use Webify\Base\Infrastructure\Service\Template\LayoutDataGuard;
use Webify\Base\Infrastructure\ValueObject\{LayoutIdentifier, ResolvedLayout, TemplateSource};

/**
 * Proves that a layout's declared data is checked before a page is bound.
 *
 * @internal
 */
#[CoversClass(LayoutDataGuard::class)]
#[UsesClass(Environment::class)]
#[UsesClass(TemplateBindingException::class)]
#[UsesClass(Config::class)]
#[UsesClass(ValueReader::class)]
#[UsesClass(LayoutIdentifier::class)]
#[UsesClass(ResolvedLayout::class)]
#[UsesClass(TemplateSource::class)]
final class LayoutDataGuardTest extends TestCase
{
	/**
	 * Test that a supplied value passes, including one read through a nested
	 * path.
	 */
	#[Test]
	public function testDeclaredDataIsPresent(): void
	{
		$logger = self::createMock(LoggerInterface::class);
		$logger->expects(self::never())->method('warning');

		$this->guard(false, $logger)->check($this->layout(['site.year']), ['site' => ['year' => 2026]], 'page.html');
	}

	/**
	 * Test that a missing value is reported while developing, naming the path,
	 * the layout and the page that forgot it.
	 */
	#[Test]
	public function testMissingDataIsReportedWhileDeveloping(): void
	{
		$this->expectException(TemplateBindingException::class);
		$this->expectExceptionMessageIsOrContains('year');

		$this->guard(true)->check($this->layout(['year']), [], 'dashboard/index');
	}

	/**
	 * Test that production logs a missing value and lets the page render, so
	 * one forgotten field cannot take public chrome down.
	 */
	#[Test]
	public function testMissingDataIsLoggedInProduction(): void
	{
		$logger = self::createMock(LoggerInterface::class);
		$logger->expects(self::once())
			->method('warning')
			->with(self::stringContains('year'))
		;

		$this->guard(false, $logger)->check($this->layout(['year']), [], 'dashboard/index');
	}

	/**
	 * The guard under test.
	 */
	private function guard(bool $debug, ?LoggerInterface $logger = null): LayoutDataGuard
	{
		return new LayoutDataGuard(
			Environment::prepare(new Config([
				'environment' => $debug ? 'development' : 'production',
				'debug'       => $debug,
			])),
			new ValueReader(),
			$logger ?? self::createStub(LoggerInterface::class)
		);
	}

	/**
	 * A chosen layout with the given data requirements.
	 *
	 * @param list<string> $required
	 */
	private function layout(array $required): ResolvedLayout
	{
		return new ResolvedLayout(
			LayoutIdentifier::fromString('admin'),
			'/theme/templates/layouts/admin.html',
			['content'],
			new TemplateSource('/theme/templates'),
			$required
		);
	}
}
