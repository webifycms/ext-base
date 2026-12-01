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
use Webify\Base\Infrastructure\Contract\Template\LayoutSelection;
use Webify\Base\Infrastructure\Contract\View\ViewInterface;

/**
 * The starting point for controllers that answer web requests.
 *
 * It takes care of the two things every controller would otherwise repeat:
 * turning a template into a page through the shared view, and putting already
 * rendered markup into a response marked as HTML. A controller still reads the
 * request itself, and only decides what to show and with which status.
 */
abstract readonly class Controller
{
	public function __construct(
		private ResponseFactoryInterface $responseFactory,
		private StreamFactoryInterface $streamFactory,
		protected ViewInterface $view,
	) {}

	/**
	 * Shows a template as an HTML page, wrapped in the given layout.
	 *
	 * The layout belongs to this page alone, so nothing rendered afterwards
	 * inherits it — most importantly the error page shown when this page
	 * fails.
	 *
	 * @param string                 $template the template path or name, file extension not required
	 * @param array<string, mixed>   $data     the data to pass to the template
	 * @param LayoutSelection|string $layout   how the view is wrapped; defaults to the active theme's layout
	 */
	protected function render(
		string $template,
		array $data = [],
		LayoutSelection|string $layout = LayoutSelection::Auto
	): ResponseInterface {
		return $this->html($this->view->render($template, $data, $layout));
	}

	/**
	 * Puts already rendered markup into a response marked as HTML.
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
