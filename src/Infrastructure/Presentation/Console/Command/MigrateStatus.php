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

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Webify\Base\Infrastructure\Persistence\Illuminate\MigrationRunner;

use function count;
use function sprintf;

/**
 * Shows which database migrations have run and which ones are still pending.
 */
#[AsCommand(
	name: 'migrate:status',
	description: 'Show which database migrations have run.',
)]
final readonly class MigrateStatus
{
	public function __construct(private MigrationRunner $runner) {}

	/**
	 * Lists every registered migration with its current state.
	 */
	public function __invoke(OutputInterface $output): int
	{
		$status = $this->runner->status();

		foreach ($status as $name => $hasRun) {
			$mark = $hasRun ? '<info>[x]</info>' : '<comment>[ ]</comment>';

			$output->writeln(sprintf('%s %s', $mark, $name));
		}

		$output->writeln(sprintf('Checked %d migration(s).', count($status)));

		return Command::SUCCESS;
	}
}
