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
use Webify\Base\Infrastructure\Exception\{InvalidThemeLayoutException, ThemeException};
use Webify\Base\Infrastructure\Theme\ThemeFactory;

use function count;
use function sprintf;

/**
 * Checks a theme's manifest and layout files without rendering a page.
 *
 * Building a theme already reads its manifest and checks each layout file, so
 * this command only has to ask for the theme and report what the kernel found.
 */
#[AsCommand(
	name: 'theme:validate',
	description: 'Check a theme manifest and the layout files it points to.',
)]
final readonly class ValidateTheme
{
	public function __construct(private ThemeFactory $themes) {}

	/**
	 * Reports an invalid theme as a failed command, so scripts can rely on the
	 * exit code instead of reading the message.
	 */
	public function __invoke(
		#[Argument(description: 'A configured theme id or a theme directory.')]
		string $theme,
		OutputInterface $output
	): int {
		try {
			$loaded = $this->themes->fromConfig($theme);
		} catch (InvalidThemeLayoutException|ThemeException $exception) {
			$output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

			return Command::FAILURE;
		}

		$output->writeln(sprintf('Theme <info>%s</info> is valid.', $loaded->getName()));
		$output->writeln(sprintf('Checked %d layout(s).', count($loaded->getLayouts())));

		return Command::SUCCESS;
	}
}
