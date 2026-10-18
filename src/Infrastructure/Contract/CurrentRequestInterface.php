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

use Psr\Http\Message\ServerRequestInterface;

/**
 * The contract for reading the request currently being handled.
 *
 * Read-only on purpose: nothing but the capture point is given a way to set the
 * request, so a service that consults this contract cannot quietly decide what
 * "the current request" means.
 *
 * There is no request outside HTTP — a console command, or a queue worker
 * rendering mail — so every reader must cope with null.
 */
interface CurrentRequestInterface
{
	/**
	 * Returns the request being handled, or null when there is no HTTP request.
	 */
	public function current(): ?ServerRequestInterface;
}
