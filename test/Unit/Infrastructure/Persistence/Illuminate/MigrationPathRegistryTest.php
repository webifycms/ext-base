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

namespace Webify\Base\Test\Unit\Infrastructure\Persistence\Illuminate;

use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Persistence\Illuminate\MigrationPathRegistry;

/**
 * MigrationPathRegistryTest checks that migration folders can be collected.
 *
 * @internal
 */
#[CoversClass(MigrationPathRegistry::class)]
final class MigrationPathRegistryTest extends TestCase
{
	/**
	 * A new registry has no folders until one is added.
	 */
	#[Test]
	public function testItStartsEmpty(): void
	{
		$registry = new MigrationPathRegistry();

		self::assertSame([], $registry->all());
	}

	/**
	 * Added folders are returned in the order they were added.
	 */
	#[Test]
	public function testItReturnsAddedPathsInOrder(): void
	{
		$registry = new MigrationPathRegistry();
		$registry->add('/a/migrations');
		$registry->add('/b/migrations');

		self::assertSame(['/a/migrations', '/b/migrations'], $registry->all());
	}

	/**
	 * The same folder is not stored twice, so a migration is not run twice.
	 */
	#[Test]
	public function testItIgnoresDuplicatePaths(): void
	{
		$registry = new MigrationPathRegistry();
		$registry->add('/a/migrations');
		$registry->add('/a/migrations');

		self::assertSame(['/a/migrations'], $registry->all());
	}
}
