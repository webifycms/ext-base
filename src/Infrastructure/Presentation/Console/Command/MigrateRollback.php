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

namespace Webify\Base\Infrastructure\Presentation\Console\Command;

use Symfony\Component\Console\Attribute\{AsCommand, Option};
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Webify\Base\Infrastructure\Persistence\Illuminate\MigrationRunner;

use function count;
use function max;
use function sprintf;

/**
 * Reverses the last batch of database migrations.
 */
#[AsCommand(
	name: 'migrate:rollback',
	description: 'Reverse the last batch of database migrations.',
)]
final readonly class MigrateRollback
{
	public function __construct(private MigrationRunner $runner) {}

	/**
	 * Reverses the last migration batch and reports what was reversed.
	 */
	public function __invoke(
		OutputInterface $output,
		#[Option('Roll back this many migration batches.')]
		int $step = 1,
		#[Option('Show the SQL that would run without changing the database.')]
		bool $pretend = false,
	): int {
		$options = ['step' => max(1, $step)];
		if ($pretend) {
			$options['pretend'] = true;
		}

		$migrations = $this->runner->down($options);

		if ([] === $migrations) {
			$output->writeln('No migrations to roll back.');

			return Command::SUCCESS;
		}

		foreach ($migrations as $migration) {
			$output->writeln(sprintf('Rolled back: <info>%s</info>', $migration));
		}

		$output->writeln(sprintf('Rolled back %d migration(s).', count($migrations)));

		return Command::SUCCESS;
	}
}
