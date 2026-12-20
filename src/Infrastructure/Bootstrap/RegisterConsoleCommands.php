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

namespace Webify\Base\Infrastructure\Bootstrap;

use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Application as ConsoleApplication;
use Webify\Base\Infrastructure\Contract\Bootstrap\ConsoleBootstrapperInterface;
use Webify\Base\Infrastructure\Presentation\Console\Command\{
	ClearCache,
	Migrate,
	MigrateRollback,
	MigrateStatus,
	PublishAssets,
	ValidateTheme,
	WarmCache,
	WatchAssets,
};

/**
 * Adds the commands the kernel ships to the console application.
 *
 * The list holds class names only. Each command is built by the container, so
 * what a command needs is stated once, by its constructor, and never repeated
 * here — a command gains a dependency without this file changing.
 *
 * A web request never reaches this code, so it costs a running site nothing.
 */
final class RegisterConsoleCommands implements ConsoleBootstrapperInterface
{
	/**
	 * Adds the kernel's commands to the console application.
	 */
	public function bootstrap(ContainerInterface $container): void
	{
		/** @var ConsoleApplication $consoleApplication */
		$consoleApplication = $container->get(ConsoleApplication::class);

		$commandIds = [
			ClearCache::class,
			Migrate::class,
			MigrateRollback::class,
			MigrateStatus::class,
			PublishAssets::class,
			ValidateTheme::class,
			WarmCache::class,
			WatchAssets::class,
		];

		foreach ($commandIds as $commandId) {
			/** @var callable $command */
			$command = $container->get($commandId);

			$consoleApplication->addCommand($command);
		}
	}
}
