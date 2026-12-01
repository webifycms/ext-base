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

namespace Webify\Base\Infrastructure\Contract\Kernel;

/**
 * Answers a web request from end to end.
 *
 * The application looks this up in the container, and anything in a container
 * could be found there, so this is what makes the entry recognizable: a
 * service that cannot claim to be this is a wiring mistake, caught as one
 * instead of as a call to a method that happens to exist.
 */
interface HttpInterface
{
	/**
	 * Answers the request and sends the response to the visitor.
	 */
	public function handle(): void;
}
