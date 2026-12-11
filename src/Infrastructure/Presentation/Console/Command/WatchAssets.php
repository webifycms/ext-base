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

use Symfony\Component\Console\Attribute\{Argument, AsCommand};
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Webify\Base\Application\Assets\PublishAssetsResult;
use Webify\Base\Infrastructure\Contract\Assets\WatcherInterface;
use Webify\Base\Infrastructure\Environment\Environment;

use function count;
use function sprintf;

/**
 * Keeps the published files up to date while they are being edited, so nobody
 * has to run {@see PublishAssets} after every change.
 *
 * It only reports what the watcher does: which folders are watched, what each
 * change published, and why a pass failed.
 */
#[AsCommand(
	name: 'assets:watch',
	description: 'Watch asset folders and republish assets automatically (development only). Additional '
	. 'directories can be passed as arguments (relative paths are resolved from the app base path).',
)]
final readonly class WatchAssets
{
	public function __construct(
		private Environment $environment,
		private WatcherInterface $watcher,
	) {}

	/**
	 * Reports each change until the person at the keyboard stops the command.
	 *
	 * @param array<string> $directories
	 */
	public function __invoke(
		OutputInterface $output,
		#[Argument('Additional asset directories to watch (absolute paths or relative to the app base path).')]
		array $directories = [],
	): int {
		// A running site has nobody at the keyboard to republish for, and its
		// files are not edited while visitors are being served.
		if (!$this->environment->isDevelopment()) {
			$output->writeln('<error>assets:watch can only run in the development environment.</error>');

			return Command::FAILURE;
		}

		$roots = $this->watcher->roots($directories);

		if ([] === $roots) {
			$output->writeln('<comment>No asset directories to watch were found.</comment>');

			return Command::SUCCESS;
		}

		$output->writeln('Watching asset directories:');

		foreach ($roots as $root) {
			$output->writeln('  - ' . $root);
		}

		$output->writeln('');
		$output->writeln('[assets:watch] Ready. Press Ctrl+C to stop.');

		$this->watcher->watch(
			$roots,
			static function (PublishAssetsResult $result) use ($output): void {
				$output->writeln(sprintf(
					'[assets:watch] Change detected → published %d asset provider(s).',
					count($result->published)
				));
			},
			static function (string $reason) use ($output): void {
				$output->writeln(sprintf('<error>[assets:watch] Publish failed: %s</error>', $reason));
			},
		);

		$output->writeln('[assets:watch] Stopped.');

		return Command::SUCCESS;
	}
}
