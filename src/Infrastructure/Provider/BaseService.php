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

namespace Webify\Base\Infrastructure\Provider;

use Webify\Base\Infrastructure\Container\Definitions\{
	ConsoleDefinitions,
	EventDefinitions,
	HttpDefinitions,
	LoggingDefinitions,
	ServiceDefinitions,
};
use Webify\Base\Infrastructure\Contract\ServiceProviderInterface;

/**
 * Base service provider that merges the grouped container definitions.
 *
 * It contributes container definitions only: the kernel performs no filesystem
 * work at bootstrap. Publishing the assets of the active theme, the configured
 * extensions and the application itself is a build step, run through the
 * `assets:publish` console command.
 */
final class BaseService implements ServiceProviderInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function getDefinitions(): array
	{
		return [
			...HttpDefinitions::getDefinitions(),
			...ConsoleDefinitions::getDefinitions(),
			...EventDefinitions::getDefinitions(),
			...LoggingDefinitions::getDefinitions(),
			...ServiceDefinitions::getDefinitions(),
		];
	}
}
