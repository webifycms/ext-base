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

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Connectors\ConnectionFactory;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Exception\DatabaseConnectionException;
use Webify\Base\Infrastructure\Persistence\Illuminate\ConnectionRegistry;

/**
 * ConnectionRegistryTest checks how database connections are found and created.
 *
 * @internal
 */
#[CoversClass(ConnectionRegistry::class)]
final class ConnectionRegistryTest extends TestCase
{
	/**
	 * Asking for an unknown name fails clearly, so a wrong configuration is
	 * found early instead of causing a harder error later.
	 */
	#[Test]
	public function testItFailsWhenTheConnectionIsNotConfigured(): void
	{
		$factory  = self::createStub(ConnectionFactory::class);
		$registry = new ConnectionRegistry($factory, [], 'default');

		$this->expectException(DatabaseConnectionException::class);

		$registry->get('missing');
	}

	/**
	 * The same connection name returns the same object, so one request does not
	 * open the same connection again and again.
	 */
	#[Test]
	public function testItCreatesAConnectionOnceAndReusesIt(): void
	{
		$connection = self::createStub(ConnectionInterface::class);
		$factory    = $this->createMock(ConnectionFactory::class);
		$factory->expects(self::once())
			->method('make')
			->with(['driver' => 'sqlite'], 'primary')
			->willReturn($connection)
		;

		$registry = new ConnectionRegistry($factory, ['primary' => ['driver' => 'sqlite']], 'primary');

		self::assertSame($connection, $registry->get());
		self::assertSame($connection, $registry->get('primary'));
		self::assertSame($connection, $registry->connection('primary'));
	}

	/**
	 * The default name can be changed, which lets callers switch the connection
	 * used when no name is given.
	 */
	#[Test]
	public function testItUsesTheDefaultConnectionName(): void
	{
		$registry = new ConnectionRegistry(self::createStub(ConnectionFactory::class), [], 'primary');

		self::assertSame('primary', $registry->getDefaultConnection());

		$registry->setDefaultConnection('secondary');

		self::assertSame('secondary', $registry->getDefaultConnection());
	}
}
