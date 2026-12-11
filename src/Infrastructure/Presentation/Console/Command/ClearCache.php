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
use Symfony\Component\Filesystem\Filesystem;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Container\PhpDiBuilder;

use function sprintf;

/**
 * Removes saved work that would otherwise keep an old site running.
 *
 * The container, route match data and asset hashes are saved in production.
 * They all have to go after a deployment or a source change: PHP-DI reads the
 * saved container without checking it, old match data can point at a removed
 * controller, and an old hash can point at a file whose contents changed.
 */
#[AsCommand(
	name: 'cache:clear',
	description: 'Remove the compiled container, route match data and saved asset hashes.',
)]
final readonly class ClearCache
{
	public function __construct(
		private ConfigInterface $config,
		private Filesystem $filesystem
	) {}

	/**
	 * Removes each saved item that exists and reports how many were removed.
	 */
	public function __invoke(OutputInterface $output): int
	{
		$cachePath = $this->config->cachePath;
		$paths     = [
			$cachePath . '/' . PhpDiBuilder::COMPILED_CONTAINER,
			$cachePath . '/' . ConfigInterface::ROUTE_CACHE_FILE,
			$cachePath . '/' . ConfigInterface::ASSET_HASH_CACHE_DIR,
		];
		$removed   = 0;

		foreach ($paths as $path) {
			if (!$this->filesystem->exists($path)) {
				continue;
			}

			$this->filesystem->remove($path);
			++$removed;
		}

		$output->writeln(sprintf('Removed %d cached item(s).', $removed));

		return Command::SUCCESS;
	}
}
