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

namespace Webify\Base\Infrastructure\Persistence\Illuminate;

use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration as IlluminateMigration;
use Illuminate\Database\Schema\Builder;
use LogicException;

/**
 * A database change that can be run and undone.
 *
 * Migrations live in Infrastructure. They may use the query builder, but they
 * must not use Eloquent models or move business rules out of the Domain.
 */
abstract class Migration extends IlluminateMigration
{
	private ?ConnectionRegistryInterface $registry = null;

	/**
	 * Gives the migration access to database connections.
	 *
	 * The runner calls this before the migration runs, so the migration does not
	 * need to fetch connections from a global service.
	 */
	public function setConnectionRegistry(ConnectionRegistryInterface $registry): void
	{
		$this->registry = $registry;
	}

	/**
	 * Applies the database change.
	 */
	abstract public function up(): void;

	/**
	 * Reverses the database change.
	 */
	abstract public function down(): void;

	/**
	 * Returns the database connection registry.
	 *
	 * The registry is available after the migration runner has prepared this
	 * migration.
	 */
	protected function connections(): ConnectionRegistryInterface
	{
		if (null === $this->registry) {
			throw new LogicException('The migration has no connection registry. Run it through the migration runner.');
		}

		return $this->registry;
	}

	/**
	 * Returns the schema builder for one of the configured connections.
	 *
	 * Migrations change tables through the connection the runner gave them,
	 * instead of a global service that could point at another database.
	 *
	 * @throws LogicException when the connection cannot build schemas
	 */
	protected function schema(?string $name = null): Builder
	{
		$connection = $this->connections()->get($name);

		if (!$connection instanceof Connection) {
			throw new LogicException('The configured connection does not support schema changes.');
		}

		return $connection->getSchemaBuilder();
	}
}
