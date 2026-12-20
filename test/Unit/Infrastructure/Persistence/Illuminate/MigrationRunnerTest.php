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

use Illuminate\Database\Migrations\{MigrationRepositoryInterface, Migrator};
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Persistence\Illuminate\{MigrationPathRegistry, MigrationRunner};

use function basename;

/**
 * MigrationRunnerTest checks that the runner uses the registered folders and
 * records migrations through Illuminate's migration services.
 *
 * @internal
 */
#[CoversClass(MigrationRunner::class)]
final class MigrationRunnerTest extends TestCase
{
	/**
	 * When no migrations have been tracked before, the tracking table is
	 * created first so the run can be recorded safely.
	 */
	#[Test]
	public function testUpCreatesTheRepositoryWhenItIsMissing(): void
	{
		$repository = $this->createMock(MigrationRepositoryInterface::class);
		$repository->expects(self::once())->method('createRepository');

		$migrator = $this->createMock(Migrator::class);
		$migrator->method('repositoryExists')->willReturn(false);
		$migrator->method('getRepository')->willReturn($repository);
		$migrator->expects(self::once())
			->method('run')
			->with(['/ext/migrations'], [])
			->willReturn(['/ext/migrations/2026_01_01_000000_create_examples_table.php'])
		;
		$migrator->method('getMigrationName')
			->willReturn('2026_01_01_000000_create_examples_table')
		;

		$runner = new MigrationRunner($migrator, new MigrationPathRegistry(['/ext/migrations']));

		self::assertSame(['2026_01_01_000000_create_examples_table'], $runner->up());
	}

	/**
	 * When the tracking table already exists, it is left alone and the pending
	 * migrations are run from the registered folders.
	 */
	#[Test]
	public function testUpRunsPendingMigrations(): void
	{
		$migrator = $this->createMock(Migrator::class);
		$migrator->method('repositoryExists')->willReturn(true);
		$migrator->expects(self::never())->method('getRepository');
		$migrator->expects(self::once())
			->method('run')
			->with(['/a', '/b'], [])
			->willReturn([])
		;
		$migrator->expects(self::never())->method('getMigrationName');

		$runner = new MigrationRunner($migrator, new MigrationPathRegistry(['/a', '/b']));

		self::assertSame([], $runner->up());
	}

	/**
	 * Rolling back with no tracking table means there is nothing to undo.
	 */
	#[Test]
	public function testDownReturnsEmptyWhenRepositoryIsMissing(): void
	{
		$migrator = $this->createMock(Migrator::class);
		$migrator->method('repositoryExists')->willReturn(false);
		$migrator->expects(self::never())->method('rollback');

		$runner = new MigrationRunner($migrator, new MigrationPathRegistry(['/ext/migrations']));

		self::assertSame([], $runner->down());
	}

	/**
	 * Rolling back uses the registered folders and returns the names of the
	 * migrations that were reversed.
	 */
	#[Test]
	public function testDownRollsBackTheLastBatch(): void
	{
		$migrator = $this->createMock(Migrator::class);
		$migrator->method('repositoryExists')->willReturn(true);
		$migrator->expects(self::once())
			->method('rollback')
			->with(['/ext/migrations'], [])
			->willReturn(['/ext/migrations/2026_01_01_000000_create_examples_table.php'])
		;
		$migrator->method('getMigrationName')
			->willReturn('2026_01_01_000000_create_examples_table')
		;

		$runner = new MigrationRunner($migrator, new MigrationPathRegistry(['/ext/migrations']));

		self::assertSame(['2026_01_01_000000_create_examples_table'], $runner->down());
	}

	/**
	 * Status reads the recorded names so a renamed file is reported as pending
	 * instead of being mistaken for a migration that already ran.
	 */
	#[Test]
	public function testStatusMarksMigrationsAgainstTheRecordedNames(): void
	{
		$repository = self::createStub(MigrationRepositoryInterface::class);
		$repository->method('getRan')->willReturn(['2026_01_01_000000_create_examples_table']);

		$migrator = self::createStub(Migrator::class);
		$migrator->method('repositoryExists')->willReturn(true);
		$migrator->method('getRepository')->willReturn($repository);
		$migrator->method('getMigrationFiles')->willReturn([
			'/ext/migrations/2026_01_01_000000_create_examples_table.php',
			'/ext/migrations/2026_01_02_000000_add_examples_field.php',
		]);
		$migrator->method('getMigrationName')->willReturnCallback(
			static fn (string $file): string => basename($file, '.php')
		);

		$runner = new MigrationRunner($migrator, new MigrationPathRegistry(['/ext/migrations']));

		self::assertSame([
			'2026_01_01_000000_create_examples_table' => true,
			'2026_01_02_000000_add_examples_field'    => false,
		], $runner->status());
	}

	/**
	 * Without a tracking table every migration found in the folders is pending.
	 */
	#[Test]
	public function testStatusTreatsEveryMigrationAsPendingWhenRepositoryIsMissing(): void
	{
		$migrator = $this->createMock(Migrator::class);
		$migrator->method('repositoryExists')->willReturn(false);
		$migrator->expects(self::never())->method('getRepository');
		$migrator->method('getMigrationFiles')->willReturn([
			'/ext/migrations/2026_01_01_000000_create_examples_table.php',
		]);
		$migrator->method('getMigrationName')->willReturn('2026_01_01_000000_create_examples_table');

		$runner = new MigrationRunner($migrator, new MigrationPathRegistry(['/ext/migrations']));

		self::assertSame([
			'2026_01_01_000000_create_examples_table' => false,
		], $runner->status());
	}

	/**
	 * A configured connection name is selected for the whole run and restored
	 * afterwards, so migrations use the intended database.
	 */
	#[Test]
	public function testUpUsesTheConfiguredConnection(): void
	{
		$migrator = $this->createMock(Migrator::class);
		$migrator->method('repositoryExists')->willReturn(true);
		$migrator->method('getMigrationName')->willReturn('2026_01_01_000000_create_examples_table');
		$migrator->expects(self::once())
			->method('usingConnection')
			->willReturnCallback(static fn (string $name, callable $callback): mixed => $callback())
		;
		$migrator->expects(self::once())
			->method('run')
			->with(['/ext/migrations'], ['pretend' => true])
			->willReturn(['/ext/migrations/2026_01_01_000000_create_examples_table.php'])
		;

		$runner = new MigrationRunner($migrator, new MigrationPathRegistry(['/ext/migrations']), 'tenant');

		self::assertSame(['2026_01_01_000000_create_examples_table'], $runner->up(['pretend' => true]));
	}
}
