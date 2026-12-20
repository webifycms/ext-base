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

namespace Webify\Base\Test\Unit\Infrastructure\Container\Definitions;

use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application as ConsoleApplication;
use Webify\Base\Infrastructure\Container\Definitions\Console;
use Webify\Base\Infrastructure\Contract\Container\DefinitionsInterface;
use Webify\Base\Infrastructure\Contract\Kernel\ConsoleInterface;

/**
 * ConsoleDefinitionsTest tests the console definitions group.
 *
 * @internal
 */
#[CoversClass(Console::class)]
final class ConsoleDefinitionsTest extends TestCase
{
	/**
	 * Tests that the group implements the definitions contract.
	 */
	#[Test]
	public function testImplementsDefinitionsInterface(): void
	{
		self::assertInstanceOf(DefinitionsInterface::class, new Console());
	}

	/**
	 * Tests that the console application and kernel are wired, and that the
	 * commands are not listed here.
	 */
	#[Test]
	public function testGetDefinitionsWiresConsoleStack(): void
	{
		$definitions = Console::getDefinitions();

		self::assertArrayHasKey(ConsoleApplication::class, $definitions);
		self::assertArrayHasKey(ConsoleInterface::class, $definitions);
		self::assertArrayNotHasKey('console.command.ids', $definitions);
	}
}
