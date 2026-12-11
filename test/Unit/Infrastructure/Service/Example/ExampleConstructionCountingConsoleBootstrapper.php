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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Example;

use Psr\Container\ContainerInterface;
use Webify\Base\Infrastructure\Contract\Bootstrap\ConsoleBootstrapperInterface;

/**
 * A command bootstrapper that counts how many times it was created.
 *
 * A web request should never build this, because building it would mean the
 * application is doing command-only work during a normal page request.
 */
final class ExampleConstructionCountingConsoleBootstrapper implements ConsoleBootstrapperInterface
{
	/**
	 * The number of times this class has been created during the current run.
	 */
	public static int $constructed = 0;

	public function __construct()
	{
		++self::$constructed;
	}

	/**
	 * {@inheritDoc}
	 */
	public function bootstrap(ContainerInterface $container): void {}
}
