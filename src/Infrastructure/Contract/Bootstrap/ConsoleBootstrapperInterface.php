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
 * Marks a bootstrapper that only sets up console commands.
 *
 * Web requests skip these bootstrappers, so starting a page does not build a
 * command line application and resolve commands nobody will run.
 */
interface ConsoleBootstrapperInterface
{
	/**
	 * Called once when the application starts.
	 *
	 * @param ContainerInterface $container the application container
	 */
	public function bootstrap(ContainerInterface $container): void;
}
