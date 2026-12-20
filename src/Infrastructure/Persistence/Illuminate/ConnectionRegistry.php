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

use Illuminate\Database\{ConnectionInterface, ConnectionResolverInterface};
use Illuminate\Database\Connectors\ConnectionFactory;
use UnitEnum;
use Webify\Base\Infrastructure\Exception\DatabaseConnectionException;

/**
 * Gives out database connections by name.
 *
 * It reads connection settings from the application configuration and creates a
 * connection only when it is first asked for. The created connection is kept and
 * reused, so the same name always returns the same connection.
 */
final class ConnectionRegistry implements ConnectionRegistryInterface, ConnectionResolverInterface
{
	/**
	 * @var array<string, ConnectionInterface>
	 */
	private array $connections = [];

	/**
	 * @param array<string, array<string, mixed>> $configs     connection settings keyed by connection name
	 * @param string                              $defaultName the name used when no name is given
	 */
	public function __construct(
		private readonly ConnectionFactory $factory,
		private readonly array $configs,
		private string $defaultName,
	) {}

	/**
	 * Returns the database connection for the given name.
	 *
	 * When no name is given, the default connection is returned. The connection
	 * is created on the first request and then reused.
	 *
	 * @param null|string $name the configured connection name, or null for the default
	 *
	 * @throws DatabaseConnectionException when no connection is configured for the name
	 */
	public function get(?string $name = null): ConnectionInterface
	{
		$name ??= $this->defaultName;

		if (!array_key_exists($name, $this->configs)) {
			throw DatabaseConnectionException::notConfigured($name);
		}

		return $this->connections[$name] ??= $this->factory->make(
			$this->configs[$name],
			$name,
		);
	}

	/**
	 * Returns the database connection for the given name.
	 *
	 * This exists so Illuminate's migration tools can ask for connections through
	 * their own contract.
	 *
	 * @param null|string|UnitEnum $name
	 */
	public function connection($name = null): ConnectionInterface
	{
		$name = $name instanceof UnitEnum ? $name->name : $name;

		return $this->get($name);
	}

	/**
	 * Returns the name of the default connection.
	 */
	public function getDefaultConnection(): string
	{
		return $this->defaultName;
	}

	/**
	 * Sets the name used when no connection name is given.
	 *
	 * @param string|UnitEnum $name
	 */
	public function setDefaultConnection($name): void
	{
		$this->defaultName = $name instanceof UnitEnum ? $name->name : (string) $name;
	}
}
