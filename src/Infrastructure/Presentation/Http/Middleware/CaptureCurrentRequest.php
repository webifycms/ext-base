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
use Webify\Base\Infrastructure\Contract\CurrentRequestInterface;
use Webify\Base\Infrastructure\Service\CurrentRequest;

/**
 * Publishes the request being handled so that services reached from a controller
 * or a template can read it without it being threaded through every signature.
 *
 * Prepended to the router's stack, so it runs ahead of everything else — including
 * the error handler's rendering of a failed request, whose page still needs to know
 * which URL failed.
 *
 * Takes the concrete holder rather than {@see CurrentRequestInterface}
 * on purpose: writing is the one thing the read-only contract does not offer.
 */
final readonly class CaptureCurrentRequest implements MiddlewareInterface
{
	/**
	 * The constructor.
	 */
	public function __construct(private CurrentRequest $currentRequest) {}

	/**
	 * {@inheritDoc}
	 */
	public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
	{
		// Set before delegating, so that anything downstream — including an error
		// page rendered after a controller throws — sees this request and not the
		// one before it.
		$this->currentRequest->set($request);

		return $handler->handle($request);
	}
}
