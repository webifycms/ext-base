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

namespace Webify\Base\Test\Unit\Infrastructure\Environment;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Environment\{Environment, Type};

/**
 * EnvironmentTest tests the functionality of the Environment class.
 *
 * @internal
 */
#[CoversClass(Environment::class)]
#[CoversMethod(Environment::class, 'prepare')]
#[CoversMethod(Environment::class, 'isProduction')]
#[CoversMethod(Environment::class, 'isDevelopment')]
#[CoversMethod(Environment::class, 'isDebugEnabled')]
#[UsesClass(Type::class)]
final class EnvironmentTest extends TestCase
{
	/**
	 * A public site must never show error details, so production ignores any
	 * setting that asks for debugging. The single expected read also proves no
	 * debug setting is consulted.
	 */
	#[Test]
	public function testProductionNeverEnablesDebug(): void
	{
		$config = $this->createMock(ConfigInterface::class);
		$config->expects(self::once())->method('get')->with('environment', '')->willReturn('production');

		$environment = Environment::prepare($config);

		self::assertTrue($environment->isProduction());
		self::assertFalse($environment->isDevelopment());
		self::assertFalse($environment->isDebugEnabled());
	}

	/**
	 * Error details are useful while building the site, so development turns
	 * debugging on without needing a separate setting.
	 */
	#[Test]
	public function testDevelopmentAlwaysEnablesDebug(): void
	{
		$config = $this->createMock(ConfigInterface::class);
		$config->expects(self::once())->method('get')->with('environment', '')->willReturn('development');

		$environment = Environment::prepare($config);

		self::assertTrue($environment->isDevelopment());
		self::assertFalse($environment->isProduction());
		self::assertTrue($environment->isDebugEnabled());
	}

	/**
	 * An install with no environment setting is treated as a public site, which
	 * keeps error details away from visitors by default.
	 */
	#[Test]
	public function testMissingEnvironmentUsesProductionWithoutDebug(): void
	{
		$config = $this->createMock(ConfigInterface::class);
		$config->expects(self::once())->method('get')->with('environment', '')->willReturn('');

		$environment = Environment::prepare($config);

		self::assertTrue($environment->isProduction());
		self::assertFalse($environment->isDebugEnabled());
	}
}
