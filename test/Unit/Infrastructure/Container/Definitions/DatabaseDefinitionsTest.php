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

use DI\ContainerBuilder;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Migrations\{DatabaseMigrationRepository, MigrationRepositoryInterface};
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Container\Definitions\Database;
use Webify\Base\Infrastructure\Contract\Container\DefinitionsInterface;
use Webify\Base\Infrastructure\Persistence\Illuminate\{ConnectionRegistry,
	ConnectionRegistryInterface,
	MigrationPathRegistry,
	MigrationRunner,
	Migrator,};
use Webify\Base\Infrastructure\Service\Config;

/**
 * @internal
 */
#[CoversClass(Database::class)]
final class DatabaseDefinitionsTest extends TestCase
{
	/**
	 * The database definitions expose the connection, migration and runner services.
	 */
	#[Test]
	public function testItWiresTheDatabaseServices(): void
	{
		$definitions = Database::getDefinitions();

		self::assertInstanceOf(DefinitionsInterface::class, new Database());
		self::assertArrayHasKey(ConnectionRegistry::class, $definitions);
		self::assertArrayHasKey(ConnectionRegistryInterface::class, $definitions);
		self::assertArrayHasKey(ConnectionResolverInterface::class, $definitions);
		self::assertArrayHasKey(MigrationPathRegistry::class, $definitions);
		self::assertArrayHasKey(MigrationRepositoryInterface::class, $definitions);
		self::assertArrayHasKey(Migrator::class, $definitions);
		self::assertArrayHasKey(MigrationRunner::class, $definitions);
	}

	/**
	 * The migration repository reads its table and connection name from configuration.
	 */
	#[Test]
	public function testItBuildsTheMigrationRepositoryFromConfig(): void
	{
		$config = new Config([
			'database' => [
				'illuminate' => [
					'default'     => 'primary',
					'connections' => ['primary' => ['driver' => 'sqlite', 'database' => ':memory:']],
					'migrations'  => ['table' => 'cms_migrations', 'connection' => 'primary'],
				],
			],
		]);

		$builder = new ContainerBuilder();
		$builder->addDefinitions(Database::getDefinitions());
		$builder->addDefinitions([ConfigInterface::class => $config]);
		$container = $builder->build();

		$repository = $container->get(MigrationRepositoryInterface::class);

		self::assertInstanceOf(DatabaseMigrationRepository::class, $repository);
	}
}
