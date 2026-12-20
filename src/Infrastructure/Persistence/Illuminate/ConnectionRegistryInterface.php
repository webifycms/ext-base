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
use Webify\Base\Infrastructure\Exception\DatabaseConnectionException;

/**
 * Gives database connections to code that needs to read or write data.
 */
interface ConnectionRegistryInterface
{
	/**
	 * Returns the database connection for the given name.
	 *
	 * When no name is given, the default connection is returned.
	 *
	 * @param null|string $name the configured connection name, or null for the default
	 *
	 * @throws DatabaseConnectionException when no connection is configured for the name
	 */
	public function get(?string $name = null): ConnectionInterface;
}
