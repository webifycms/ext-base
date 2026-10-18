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
use Webify\Base\Infrastructure\Contract\Provider\ServiceProviderInterface;

/**
 * The provider that gives the application its built-in services.
 *
 * It brings together the definition groups the kernel keeps apart, so each
 * area of the kernel can stay in its own file.
 *
 * It adds services and nothing else: the kernel does no file work while
 * starting up. Publishing the files of the active theme, of the extensions and
 * of the application itself is a separate step, run through the
 * `assets:publish` console command.
 */
final class ServiceProvider implements ServiceProviderInterface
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
