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

namespace Webify\Base\Infrastructure\Contract\Error;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Throwable;

/**
 * Turns a failure into the page the visitor sees.
 */
interface ErrorHandlerInterface
{
	/**
	 * Builds the response sent to the visitor after a failure.
	 *
	 * @param ServerRequestInterface $request   the server request instance
	 * @param Throwable              $throwable the throwable exception to handle
	 *
	 * @return ResponseInterface the generated response after handling the request and exception
	 */
	public function handle(ServerRequestInterface $request, Throwable $throwable): ResponseInterface;
}
