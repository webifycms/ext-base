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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Extension;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Contract\Extension\{ExtensionInterface, ExtensionRegistryInterface};
use Webify\Base\Infrastructure\Service\Extension\ExtensionRegistry;

/**
 * ExtensionRegistryTest tests the functionality of the ExtensionRegistry service.
 *
 * @internal
 */
#[CoversClass(ExtensionRegistry::class)]
#[CoversMethod(ExtensionRegistry::class, '__construct')]
#[CoversMethod(ExtensionRegistry::class, 'all')]
#[UsesClass(ExtensionRegistryInterface::class)]
final class ExtensionRegistryTest extends TestCase
{
	/**
	 * Test that the registry is the contract the renderer depends on.
	 */
	#[Test]
	public function testImplementsExtensionRegistryInterface(): void
	{
		self::assertInstanceOf(ExtensionRegistryInterface::class, new ExtensionRegistry([]));
	}

	/**
	 * Test that all() returns exactly the extensions it was given, in order.
	 *
	 * The order is the resolution priority, so returning it unchanged is the
	 * whole contract.
	 */
	#[Test]
	public function testAllReturnsTheGivenExtensionsInOrder(): void
	{
		$first  = self::createStub(ExtensionInterface::class);
		$second = self::createStub(ExtensionInterface::class);

		$registry = new ExtensionRegistry([$first, $second]);

		self::assertSame([$first, $second], $registry->all());
	}

	/**
	 * Test that no configured extensions is an empty list, not an error.
	 */
	#[Test]
	public function testAllReturnsAnEmptyListWhenNoneAreConfigured(): void
	{
		$registry = new ExtensionRegistry([]);

		self::assertSame([], $registry->all());
	}
}
