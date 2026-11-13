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

namespace Webify\Base\Infrastructure\Presentation\Http\Middleware;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\{MiddlewareInterface, RequestHandlerInterface};
use Webify\Base\Infrastructure\Contract\Http\{CurrentRequestInterface, CurrentRequestWriterInterface};

/**
 * Makes the request being handled readable by everything that runs during it.
 *
 * Without this, a controller or a template that wants to know which request it
 * is answering would have to be handed the request through every call it
 * makes.
 *
 * It runs at the front of the router's stack, before everything else —
 * including the error page built after a request fails, which still needs to
 * know which address failed.
 *
 * It takes the writer contract rather than {@see CurrentRequestInterface} on
 * purpose: storing the request is the one thing the read-only contract does
 * not offer, and this middleware is the only place allowed to do it.
 */
final readonly class CaptureCurrentRequest implements MiddlewareInterface
{
	public function __construct(private CurrentRequestWriterInterface $currentRequest) {}

	/**
	 * {@inheritDoc}
	 */
	public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
	{
		// Stored before the rest of the stack runs, so anything after it —
		// including an error page shown after a controller throws — sees this
		// request and not the one before it.
		$this->currentRequest->set($request);

		return $handler->handle($request);
	}
}
