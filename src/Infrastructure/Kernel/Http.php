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

namespace Webify\Base\Infrastructure\Kernel;

use Laminas\HttpHandlerRunner\Emitter\EmitterInterface;
use Nyholm\Psr7Server\ServerRequestCreatorInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Webify\Base\Infrastructure\Contract\Error\ErrorHandlerInterface;
use Webify\Base\Infrastructure\Contract\Kernel\HttpInterface;
use Webify\Base\Infrastructure\Contract\Routing\RouterInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\RouteNotFoundException;

/**
 * Answers a web request.
 *
 * It builds the request from the values the web server handed over, sends it
 * through the router and the surrounding middleware, and writes the answer back
 * to the visitor.
 */
final readonly class Http implements HttpInterface
{
	public function __construct(
		private RouterInterface $router,
		private ServerRequestCreatorInterface $serverRequestCreator,
		private EmitterInterface $emitter,
		private Environment $environment,
		private ErrorHandlerInterface $errorHandler,
		private LoggerInterface $logger
	) {}

	/**
	 * Answers the request and writes the answer out.
	 *
	 * When something goes wrong:
	 * 1. the error is written to the log, with the address and method that
	 *    failed;
	 * 2. in debug mode it is passed on as well, so the development error
	 *    handler can show a page full of detail — except for a request that
	 *    matched no route, since that is an ordinary "not found" and not a
	 *    fault;
	 * 3. otherwise the error handler builds the page the visitor sees.
	 *
	 * @throws Throwable
	 */
	public function handle(): void
	{
		$request  = $this->serverRequestCreator->fromGlobals();

		try {
			$response = $this->router->dispatch($request);
		} catch (Throwable $throwable) {
			$this->logger->error($throwable->getMessage(), [
				'exception' => $throwable,
				'file'      => $throwable->getFile(),
				'line'      => $throwable->getLine(),
				'uri'       => (string) $request->getUri(),
				'method'    => $request->getMethod(),
			]);

			if ($this->environment->isDebugEnabled() && !$throwable instanceof RouteNotFoundException) {
				throw $throwable;
			}

			$response = $this->errorHandler->handle($request, $throwable);
		}

		$this->emitter->emit($response);
	}
}
