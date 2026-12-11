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
 * Marks a bootstrapper that only sets up web requests.
 *
 * A console run skips these bootstrappers, so no routes or web middleware are
 * prepared when a command is the whole job.
 */
interface HttpBootstrapperInterface
{
	/**
	 * Called once when the application starts.
	 *
	 * @param ContainerInterface $container the application container
	 */
	public function bootstrap(ContainerInterface $container): void;
}
