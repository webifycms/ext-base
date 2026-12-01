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

namespace Webify\Base\Infrastructure\Kernel;

use Symfony\Component\Console\Application;
use Webify\Base\Infrastructure\Contract\Kernel\ConsoleInterface;

/**
 * Runs the console commands.
 */
final readonly class Console implements ConsoleInterface
{
	/**
	 * @param Application $console the console application instance
	 */
	public function __construct(
		private Application $console
	) {}

	/**
	 * Runs the console application and returns the exit code it ended with.
	 */
	public function handle(): int
	{
		return $this->console->run();
	}
}
