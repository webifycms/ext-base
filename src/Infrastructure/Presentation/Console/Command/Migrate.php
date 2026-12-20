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
use function sprintf;

/**
 * Runs database migrations that have not been run yet.
 */
#[AsCommand(
	name: 'migrate',
	description: 'Run database migrations that have not been run yet.',
)]
final readonly class Migrate
{
	public function __construct(private MigrationRunner $runner) {}

	/**
	 * Runs pending migrations and reports how many were run.
	 */
	public function __invoke(
		OutputInterface $output,
		#[Option('Show the SQL that would run without changing the database.')]
		bool $pretend = false,
	): int {
		$migrations = $this->runner->up($pretend ? ['pretend' => true] : []);

		if ([] === $migrations) {
			$output->writeln('No pending migrations.');

			return Command::SUCCESS;
		}

		foreach ($migrations as $migration) {
			$output->writeln(sprintf('Migrated: <info>%s</info>', $migration));
		}

		$output->writeln(sprintf('Ran %d migration(s).', count($migrations)));

		return Command::SUCCESS;
	}
}
