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
use Webify\Base\Application\Assets\PublishAssetsAction;

use function count;
use function sprintf;

/**
 * Copies files for the application, the themes and the extensions into the
 * place they are served from.
 *
 * The site does no file copying when it starts up, so this has to be run
 * after installing or changing files — otherwise only files copied before
 * will be served.
 */
#[AsCommand(
	name: 'assets:publish',
	description: 'Publish the assets of the application, the themes and the configured extensions.',
)]
final readonly class PublishAssets
{
	public function __construct(private PublishAssetsAction $publishAssets) {}

	/**
	 * Publishes every asset provider and reports what was written.
	 */
	public function __invoke(OutputInterface $output): int
	{
		$result = ($this->publishAssets)();

		foreach ($result->published as $published) {
			$output->writeln(
				sprintf('Published <info>%s</info> (id: %s)', $published['label'], $published['id'])
			);
		}

		$output->writeln(
			sprintf('Published %d asset provider(s).', count($result->published))
		);

		return Command::SUCCESS;
	}
}
