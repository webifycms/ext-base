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
 * HttpKernelInterface defines the contract for handling the HTTP lifecycle.
 *
 * The application resolves the kernel out of the container, and a container
 * entry is `mixed` by contract, so this is what makes the entry identifiable:
 * something that cannot claim to be an HTTP kernel is a wiring error rather
 * than a message sent to a method that happens to exist.
 */
interface HttpKernelInterface
{
	/**
	 * Handles the HTTP request/response lifecycle.
	 */
	public function handle(): void;
}
