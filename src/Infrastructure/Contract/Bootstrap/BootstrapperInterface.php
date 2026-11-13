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

namespace Webify\Base\Infrastructure\Contract\Bootstrap;

use Psr\Container\ContainerInterface;

/**
 * Contract for register bootstrappers.
 *
 * `bootstrap()` runs once the container is built, so routes, middlewares,
 * console commands and event listeners are added here.
 */
interface BootstrapperInterface
{
	/**
	 * Called once when the application starts.
	 *
	 * @param ContainerInterface $container the application container
	 */
	public function bootstrap(ContainerInterface $container): void;
}
