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

use Illuminate\Database\Migrations\Migrator as IlluminateMigrator;

use function is_object;

/**
 * Runs migrations and prepares Webify migrations before they execute.
 *
 * It works like Illuminate's migrator, but when a migration extends this
 * package's Migration base class it also receives the connection registry.
 */
final class Migrator extends IlluminateMigrator
{
	private ?ConnectionRegistryInterface $connectionRegistry = null;

	/**
	 * Stores the connection registry so resolved migrations can use it.
	 */
	public function setConnectionRegistry(ConnectionRegistryInterface $connectionRegistry): void
	{
		$this->connectionRegistry = $connectionRegistry;
	}

	/**
	 * Creates a migration object from a migration file name.
	 */
	public function resolve($file): object
	{
		$migration = parent::resolve($file);
		$this->prepare($migration);

		return $migration;
	}

	/**
	 * Creates a migration object from a migration path.
	 */
	protected function resolvePath(string $path): object
	{
		$migration = parent::resolvePath($path);

		if (is_object($migration)) {
			$this->prepare($migration);
		}

		return $migration;
	}

	/**
	 * Gives the connection registry to migrations that need it.
	 */
	private function prepare(object $migration): void
	{
		if (null !== $this->connectionRegistry && $migration instanceof Migration) {
			$migration->setConnectionRegistry($this->connectionRegistry);
		}
	}
}
