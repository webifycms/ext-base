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

use Illuminate\Database\ConnectionInterface;

/**
 * A base for database repositories.
 *
 * Repositories that extend this class can ask for a configured database
 * connection without knowing how connections are created. They should use the
 * query builder and map rows to domain objects, not Eloquent models.
 */
abstract readonly class Repository
{
	public function __construct(
		protected ConnectionRegistryInterface $registry,
	) {}

	/**
	 * Returns the database connection to use.
	 *
	 * When no name is given, the default connection is returned.
	 */
	protected function connection(?string $name = null): ConnectionInterface
	{
		return $this->registry->get($name);
	}
}
