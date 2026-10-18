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

namespace Webify\Base\Infrastructure\Presentation\Http\Controller;

use Psr\Http\Message\{ResponseFactoryInterface, ResponseInterface, StreamFactoryInterface};
use Webify\Base\Infrastructure\Contract\{Layout, ViewInterface};

/**
 * Base class for HTTP controllers.
 *
 * It owns the two response concerns every controller used to repeat: rendering a
 * document through the shared view, and wrapping rendered markup in a PSR-7
 * response carrying the HTML content type. A controller stays responsible for
 * its own request handling and only decides what to render and with which
 * status.
 */
abstract readonly class Controller
{
	/**
	 * The constructor.
	 */
	public function __construct(
		private ResponseFactoryInterface $responseFactory,
		private StreamFactoryInterface $streamFactory,
		protected ViewInterface $view,
	) {}

	/**
	 * Renders a template into an HTML response, wrapped in the given layout.
	 *
	 * The layout is a render argument and applies to this document alone, so
	 * nothing rendered afterwards inherits it — most importantly the error page
	 * produced when this document fails.
	 *
	 * @param string               $template the template path or name, file extension not required
	 * @param array<string, mixed> $data     the data to pass to the template
	 * @param Layout|string        $layout   how the view is wrapped; defaults to the active theme's layout
	 */
	protected function render(
		string $template,
		array $data = [],
		Layout|string $layout = Layout::Theme
	): ResponseInterface {
		return $this->html($this->view->render($template, $data, $layout));
	}

	/**
	 * Builds an HTML response from a body that has already been rendered.
	 *
	 * @param string $body   the response body
	 * @param int    $status the HTTP status code
	 */
	protected function html(string $body, int $status = 200): ResponseInterface
	{
		return $this->responseFactory
			->createResponse($status)
			->withBody($this->streamFactory->createStream($body))
			->withHeader('Content-Type', 'text/html; charset=utf-8')
		;
	}
}
