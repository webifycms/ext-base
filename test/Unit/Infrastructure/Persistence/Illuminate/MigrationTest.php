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

use Illuminate\Database\{Connection, ConnectionInterface};
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\Schema\Builder;
use LogicException;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Persistence\Illuminate\{ConnectionRegistry, Migration};

/**
 * @internal
 */
#[CoversClass(Migration::class)]
final class MigrationTest extends TestCase
{
	/**
	 * Schema changes go through the connection held by the injected registry.
	 */
	#[Test]
	public function testSchemaUsesTheInjectedConnection(): void
	{
		$builder    = self::createStub(Builder::class);
		$connection = self::createStub(Connection::class);
		$connection->method('getSchemaBuilder')->willReturn($builder);

		self::assertSame($builder, $this->migrationWith($connection)->schemaFor());
	}

	/**
	 * A connection that cannot build schemas is refused instead of failing later
	 * with an error from deep inside the database library.
	 */
	#[Test]
	public function testSchemaRefusesAConnectionWithoutSchemaSupport(): void
	{
		$migration = $this->migrationWith(self::createStub(ConnectionInterface::class));

		$this->expectException(LogicException::class);

		$migration->schemaFor();
	}

	/**
	 * A migration only gets connections after the runner has prepared it.
	 */
	#[Test]
	public function testConnectionsRequireAPreparedMigration(): void
	{
		$migration = new MigrationForTest();

		$this->expectException(LogicException::class);

		$migration->connectionFor();
	}

	/**
	 * Builds a migration over a registry that returns the given connection.
	 */
	private function migrationWith(ConnectionInterface $connection): MigrationForTest
	{
		$factory = self::createStub(ConnectionFactory::class);
		$factory->method('make')->willReturn($connection);
		$registry = new ConnectionRegistry($factory, ['primary' => []], 'primary');

		$migration = new MigrationForTest();
		$migration->setConnectionRegistry($registry);

		return $migration;
	}
}

/**
 * Exposes the protected helpers so their behaviour can be checked.
 *
 * @internal
 */
final class MigrationForTest extends Migration
{
	public function up(): void {}

	public function down(): void {}

	public function schemaFor(?string $name = null): Builder
	{
		return $this->schema($name);
	}

	public function connectionFor(): ConnectionInterface
	{
		return $this->connections()->get();
	}
}
