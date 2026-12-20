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

use Illuminate\Database\Migrations\{MigrationRepositoryInterface, Migrator as IlluminateMigrator};

use function array_map;
use function in_array;

/**
 * Runs database migrations that were registered by the application and its extensions.
 *
 * It uses Illuminate's migration services to find migration files and to remember
 * which ones have already run.
 */
final readonly class MigrationRunner
{
	public function __construct(
		private IlluminateMigrator $migrator,
		private MigrationPathRegistry $pathRegistry,
		private ?string $connection = null,
	) {}

	/**
	 * Runs migrations that have not been run yet.
	 *
	 * If the table that tracks finished migrations does not exist yet, it is created
	 * first so the run can be recorded.
	 *
	 * @param array<string, mixed> $options migrator options such as `pretend`
	 *
	 * @return list<string> the names of the migrations that were run
	 */
	public function up(array $options = []): array
	{
		return $this->usingConnection(function () use ($options): array {
			$this->ensureRepositoryExists();

			return array_values(array_map(
				fn (string $file): string => $this->migrator->getMigrationName($file),
				$this->migrator->run($this->pathRegistry->all(), $options),
			));
		});
	}

	/**
	 * Reverses the last batch of migrations that were run.
	 *
	 * @param array<string, mixed> $options migrator options such as `pretend` or `step`
	 *
	 * @return list<string> the names of the migrations that were reversed
	 */
	public function down(array $options = []): array
	{
		return $this->usingConnection(function () use ($options): array {
			if (!$this->migrator->repositoryExists()) {
				return [];
			}

			return array_values(array_map(
				fn (string $file): string => $this->migrator->getMigrationName($file),
				$this->migrator->rollback($this->pathRegistry->all(), $options),
			));
		});
	}

	/**
	 * Reports whether each registered migration has been run.
	 *
	 * The result is keyed by migration name. A missing tracking table means no
	 * migration has run, even when the folder contains migration files.
	 *
	 * @return array<string, bool>
	 */
	public function status(): array
	{
		return $this->usingConnection(function (): array {
			$ran = $this->migrator->repositoryExists()
				? $this->migrator->getRepository()->getRan()
				: [];

			$status = [];

			foreach ($this->migrator->getMigrationFiles($this->pathRegistry->all()) as $file) {
				$name = $this->migrator->getMigrationName($file);

				$status[$name] = in_array($name, $ran, true);
			}

			return $status;
		});
	}

	/**
	 * Runs work against the configured migration connection when one is set.
	 *
	 * @template T
	 *
	 * @param callable(): T $callback
	 *
	 * @return T
	 */
	private function usingConnection(callable $callback): mixed
	{
		if (null === $this->connection) {
			return $callback();
		}

		return $this->migrator->usingConnection($this->connection, $callback);
	}

	/**
	 * Creates the table used to track finished migrations when it is missing.
	 */
	private function ensureRepositoryExists(): void
	{
		if ($this->migrator->repositoryExists()) {
			return;
		}

		$repository = $this->migrator->getRepository();

		if ($repository instanceof MigrationRepositoryInterface) {
			$repository->createRepository();
		}
	}
}
