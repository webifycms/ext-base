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
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Service\Application;

/**
 * Builds a fresh production container for the current sources.
 *
 * 1. Removes the old compiled container.
 * 2. Builds the container once, which writes the compiled file PHP-DI reads on
 *    every production request.
 */
#[AsCommand(
	name: 'cache:warmup',
	description: 'Build the compiled container for the current code and settings.',
)]
final readonly class WarmCache
{
	public function __construct(
		private ConfigInterface $config,
		private Environment $environment,
		private Filesystem $filesystem
	) {}

	/**
	 * Replaces the saved container and reports when the work finished.
	 */
	public function __invoke(OutputInterface $output): int
	{
		$cachePath = $this->config->cachePath;

		$this->filesystem->remove([
			$cachePath . '/' . PhpDiBuilder::COMPILED_CONTAINER,
		]);

		$app = new Application($this->config, $this->environment);

		new PhpDiBuilder()->build($app);

		$output->writeln('Warmed the compiled container.');

		return Command::SUCCESS;
	}
}
