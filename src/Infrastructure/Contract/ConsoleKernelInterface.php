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

namespace Webify\Base\Infrastructure\Contract;

/**
 * ConsoleKernelInterface defines the contract for handling the console lifecycle.
 *
 * The application resolves the kernel out of the container, and a container
 * entry is `mixed` by contract, so this is what makes the entry identifiable:
 * something that cannot claim to be a console kernel is a wiring error rather
 * than a message sent to a method that happens to exist.
 */
interface ConsoleKernelInterface
{
	/**
	 * Handles the console command lifecycle.
	 *
	 * @return int the exit code the process is to terminate with
	 */
	public function handle(): int;
}
