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

use Symfony\Component\Console\Attribute\AsCommand;

/**
 * A command that does nothing.
 *
 * The test container returns this for any command name it is asked for, so
 * the command setup can finish without needing a real command.
 */
#[AsCommand(name: 'test:noop')]
final class ExampleNoopConsoleCommand
{
	/**
	 * Runs the command and reports success.
	 */
	public function __invoke(): int
	{
		return 0;
	}
}
