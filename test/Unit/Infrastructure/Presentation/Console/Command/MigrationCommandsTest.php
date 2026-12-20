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

namespace Webify\Base\Test\Unit\Infrastructure\Presentation\Console\Command;

use Illuminate\Database\Migrations\{MigrationRepositoryInterface, Migrator};
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\BufferedOutput;
use Webify\Base\Infrastructure\Persistence\Illuminate\{MigrationPathRegistry, MigrationRunner};
use Webify\Base\Infrastructure\Presentation\Console\Command\{Migrate, MigrateRollback, MigrateStatus};

use function basename;

/**
 * @internal
 */
#[CoversClass(Migrate::class)]
#[CoversClass(MigrateRollback::class)]
#[CoversClass(MigrateStatus::class)]
final class MigrationCommandsTest extends TestCase
{
	/**
	 * The migrate command prints each migration it ran and the final count.
	 */
	#[Test]
	public function testMigrateReportsTheMigrationsItRan(): void
	{
		$migrator = self::createStub(Migrator::class);
		$migrator->method('repositoryExists')->willReturn(true);
		$migrator->method('run')->willReturn(['/ext/migrations/2026_01_01_000000_create_examples_table.php']);
		$migrator->method('getMigrationName')->willReturn('2026_01_01_000000_create_examples_table');

		$output = new BufferedOutput();

		self::assertSame(Command::SUCCESS, (new Migrate($this->runner($migrator)))($output));
		self::assertStringContainsString('Migrated: 2026_01_01_000000_create_examples_table', $output->fetch());
	}

	/**
	 * Pretend mode asks the runner for a dry run instead of changing data.
	 */
	#[Test]
	public function testMigratePassesPretendOption(): void
	{
		$migrator = $this->createMock(Migrator::class);
		$migrator->method('repositoryExists')->willReturn(true);
		$migrator->expects(self::once())
			->method('run')
			->with(['/ext/migrations'], ['pretend' => true])
			->willReturn([])
		;

		$output = new BufferedOutput();

		self::assertSame(Command::SUCCESS, (new Migrate($this->runner($migrator)))($output, true));
		self::assertSame("No pending migrations.\n", $output->fetch());
	}

	/**
	 * The migrate command says so when the folders hold nothing new.
	 */
	#[Test]
	public function testMigrateReportsWhenNothingIsPending(): void
	{
		$migrator = self::createStub(Migrator::class);
		$migrator->method('repositoryExists')->willReturn(true);
		$migrator->method('run')->willReturn([]);

		$output = new BufferedOutput();

		self::assertSame(Command::SUCCESS, (new Migrate($this->runner($migrator)))($output));
		self::assertSame("No pending migrations.\n", $output->fetch());
	}

	/**
	 * The rollback command prints the migrations it reversed.
	 */
	#[Test]
	public function testRollbackReportsTheMigrationsItReversed(): void
	{
		$migrator = self::createStub(Migrator::class);
		$migrator->method('repositoryExists')->willReturn(true);
		$migrator->method('rollback')->willReturn(['/ext/migrations/2026_01_01_000000_create_examples_table.php']);
		$migrator->method('getMigrationName')->willReturn('2026_01_01_000000_create_examples_table');

		$output = new BufferedOutput();

		self::assertSame(Command::SUCCESS, (new MigrateRollback($this->runner($migrator)))($output));
		self::assertStringContainsString('Rolled back: 2026_01_01_000000_create_examples_table', $output->fetch());
	}

	/**
	 * Pretend and step options are forwarded to the migrator.
	 */
	#[Test]
	public function testRollbackPassesStepAndPretendOptions(): void
	{
		$migrator = $this->createMock(Migrator::class);
		$migrator->method('repositoryExists')->willReturn(true);
		$migrator->expects(self::once())
			->method('rollback')
			->with(['/ext/migrations'], ['step' => 2, 'pretend' => true])
			->willReturn([])
		;

		$output = new BufferedOutput();

		self::assertSame(Command::SUCCESS, (new MigrateRollback($this->runner($migrator)))($output, 2, true));
		self::assertSame("No migrations to roll back.\n", $output->fetch());
	}

	/**
	 * The status command marks each registered migration as run or pending.
	 */
	#[Test]
	public function testStatusPrintsEachMigrationWithItsState(): void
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

		$output = new BufferedOutput();

		self::assertSame(Command::SUCCESS, (new MigrateStatus($this->runner($migrator)))($output));

		$text = $output->fetch();
		self::assertStringContainsString('[x] 2026_01_01_000000_create_examples_table', $text);
		self::assertStringContainsString('[ ] 2026_01_02_000000_add_examples_field', $text);
		self::assertStringContainsString('Checked 2 migration(s).', $text);
	}

	/**
	 * Builds a runner over a fake migrator for the commands under test.
	 */
	private function runner(Migrator $migrator): MigrationRunner
	{
		return new MigrationRunner($migrator, new MigrationPathRegistry(['/ext/migrations']));
	}
}
