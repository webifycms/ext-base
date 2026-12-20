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

namespace Webify\Base\Infrastructure\Container\Definitions;

use Illuminate\Container\Container;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\Migrations\{
	DatabaseMigrationRepository,
	MigrationRepositoryInterface,
	Migrator as IlluminateMigrator,
};
use Illuminate\Filesystem\Filesystem;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Container\DefinitionsInterface;
use Webify\Base\Infrastructure\Persistence\Illuminate\{
	ConnectionRegistry,
	ConnectionRegistryInterface,
	MigrationPathRegistry,
	MigrationRunner,
	Migrator,
};

use function DI\factory;

/**
 * The definitions for database connections and migrations.
 *
 * The database work is built from configuration: the connection list tells the
 * registry how to connect, and the migration services know where to find and
 * record migrations.
 */
final class Database implements DefinitionsInterface
{
	/**
	 * {@inheritDoc}
	 */
	public static function getDefinitions(): array
	{
		return [
			ConnectionRegistry::class           => factory(
				static function (ConfigInterface $config): ConnectionRegistry {
					/** @var array<string, array<string, mixed>> $connectionConfigs */
					$connectionConfigs = $config->get('database.illuminate.connections', []);

					/** @var string $defaultName */
					$defaultName = $config->get('database.illuminate.default', 'default');

					return new ConnectionRegistry(
						new ConnectionFactory(new Container()),
						$connectionConfigs,
						$defaultName,
					);
				}
			),
			ConnectionRegistryInterface::class  => factory(
				static fn (ConnectionRegistry $registry): ConnectionRegistryInterface => $registry,
			),
			ConnectionResolverInterface::class  => factory(
				static fn (ConnectionRegistry $registry): ConnectionResolverInterface => $registry,
			),
			MigrationPathRegistry::class        => factory(
				static fn (): MigrationPathRegistry => new MigrationPathRegistry(),
			),
			MigrationRepositoryInterface::class => factory(
				static function (
					ConnectionResolverInterface $resolver,
					ConfigInterface $config,
				): MigrationRepositoryInterface {
					/** @var string $table */
					$table      = $config->get('database.illuminate.migrations.table', 'migrations');
					$repository = new DatabaseMigrationRepository($resolver, $table);

					/** @var null|string $connection */
					$connection = $config->get('database.illuminate.migrations.connection');
					if (null !== $connection && '' !== $connection) {
						$repository->setSource($connection);
					}

					return $repository;
				}
			),
			Migrator::class                     => factory(
				static function (MigrationRepositoryInterface $repository, ConnectionRegistry $registry): Migrator {
					$migrator = new Migrator($repository, $registry, new Filesystem());

					$migrator->setConnectionRegistry($registry);

					return $migrator;
				}
			),
			IlluminateMigrator::class           => factory(
				static fn (Migrator $migrator): IlluminateMigrator => $migrator,
			),
			MigrationRunner::class              => factory(
				static function (
					IlluminateMigrator $migrator,
					MigrationPathRegistry $pathRegistry,
					ConfigInterface $config,
				): MigrationRunner {
					/** @var null|string $connection */
					$connection = $config->get('database.illuminate.migrations.connection');

					return new MigrationRunner(
						$migrator,
						$pathRegistry,
						null !== $connection && '' !== $connection ? $connection : null,
					);
				}
			),
		];
	}
}
