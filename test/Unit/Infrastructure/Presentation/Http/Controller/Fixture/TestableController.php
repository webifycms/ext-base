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

namespace Webify\Base\Test\Unit\Infrastructure\Presentation\Http\Controller\Fixture;

use Psr\Http\Message\ResponseInterface;
use Webify\Base\Infrastructure\Contract\Template\LayoutSelection;
use Webify\Base\Infrastructure\Presentation\Http\Controller\Controller;

/**
 * TestableController exposes the protected rendering helpers of the base
 * controller so the behaviour they own can be asserted on directly.
 */
final readonly class TestableController extends Controller
{
	/**
	 * Renders a template through the base controller.
	 *
	 * @param string                 $template the template path or name
	 * @param array<string, mixed>   $data     the data to pass to the template
	 * @param LayoutSelection|string $layout   how the view is wrapped; defaults to the active theme's layout
	 */
	public function renderDocument(
		string $template,
		array $data = [],
		LayoutSelection|string $layout = LayoutSelection::Auto
	): ResponseInterface {
		return $this->render($template, $data, $layout);
	}

	/**
	 * Builds an HTML response from an already-rendered body.
	 *
	 * @param string $body   the response body
	 * @param int    $status the HTTP status code
	 */
	public function htmlResponse(string $body, int $status = 200): ResponseInterface
	{
		return $this->html($body, $status);
	}
}
