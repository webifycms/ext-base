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

namespace Webify\Base\Infrastructure\Contract\Http;

use Psr\Http\Message\ServerRequestInterface;

/**
 * The request being handled, for reading only.
 *
 * Reading is all that is offered on purpose: only the place that captures the
 * request can write it, so a service that asks for it cannot quietly decide
 * what "the current request" means.
 *
 * There is no request outside the web — a console command, or a worker sending
 * mail — so every reader has to cope with null.
 */
interface CurrentRequestInterface
{
	/**
	 * The request being handled, or null when there is no web request.
	 */
	public function current(): ?ServerRequestInterface;
}
