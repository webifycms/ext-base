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

use Webify\Base\Infrastructure\Contract\Bootstrap\ConsoleBootstrapperInterface;

/**
 * A command bootstrapper that can report how many times it was run.
 *
 * Tests use this to confirm that a bootstrapper meant for commands is
 * actually run, and that others are left alone.
 */
interface ExampleConsoleBootstrapperCounter extends ConsoleBootstrapperInterface
{
	/**
	 * Returns how many times this bootstrapper has been run.
	 */
	public function calls(): int;
}
