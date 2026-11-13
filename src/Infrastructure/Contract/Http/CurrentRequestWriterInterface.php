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
 * Records the request being handled, for the one place that receives it.
 *
 * Kept apart from {@see CurrentRequestInterface} on purpose: reading the
 * request is what every service needs, while recording it is a single write
 * made at the front of the stack. Splitting them means a service that only
 * asks which request is being handled cannot replace it.
 */
interface CurrentRequestWriterInterface
{
	/**
	 * Remembers the request being handled.
	 *
	 * Called once per request by the capture middleware, before anything else
	 * in the pipeline runs, so everything after it sees this request and not
	 * the one before it.
	 */
	public function set(ServerRequestInterface $request): void;
}
