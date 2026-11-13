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

namespace Webify\Base\Test\Unit\Infrastructure\Presentation\Http\Controller;

use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Contract\Template\Layout;
use Webify\Base\Infrastructure\Contract\View\ViewInterface;
use Webify\Base\Infrastructure\Presentation\Http\Controller\Controller;
use Webify\Base\Test\Unit\Infrastructure\Presentation\Http\Controller\Fixture\TestableController;

/**
 * ControllerTest tests the rendering helpers shared by all controllers.
 *
 * @internal
 */
#[CoversClass(Controller::class)]
#[UsesClass(TestableController::class)]
#[UsesClass(Psr17Factory::class)]
#[UsesClass(Layout::class)]
final class ControllerTest extends TestCase
{
	/**
	 * The factory used to build responses.
	 */
	private Psr17Factory $factory;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->factory = new Psr17Factory();
	}

	/**
	 * Test that {@see Controller::html()} builds an HTML 200 response by default.
	 */
	#[Test]
	public function testHtmlBuildsAnHtmlResponseWithTheDefaultStatus(): void
	{
		$controller = new TestableController(
			$this->factory,
			$this->factory,
			self::createStub(ViewInterface::class)
		);

		$response = $controller->htmlResponse('<h1>Home</h1>');

		self::assertSame(200, $response->getStatusCode());
		self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
		self::assertSame('<h1>Home</h1>', (string) $response->getBody());
	}

	/**
	 * Test that {@see Controller::html()} uses the status it is given.
	 */
	#[Test]
	public function testHtmlUsesTheGivenStatus(): void
	{
		$controller = new TestableController(
			$this->factory,
			$this->factory,
			self::createStub(ViewInterface::class)
		);

		$response = $controller->htmlResponse('<h1>Not Found</h1>', 404);

		self::assertSame(404, $response->getStatusCode());
		self::assertSame('<h1>Not Found</h1>', (string) $response->getBody());
	}

	/**
	 * Test that {@see Controller::render()} forwards the template, data and layout
	 * to the view and wraps the result in an HTML response.
	 */
	#[Test]
	public function testRenderForwardsTemplateDataAndLayoutToTheView(): void
	{
		$view = self::createMock(ViewInterface::class);
		$view->expects(self::once())->method('render')
			->with('admin/dashboard/index', ['currentPage' => 'dashboard'], 'admin/layouts/main')
			->willReturn('<h1>Admin</h1>')
		;

		$controller = new TestableController($this->factory, $this->factory, $view);

		$response = $controller->renderDocument(
			'admin/dashboard/index',
			['currentPage' => 'dashboard'],
			'admin/layouts/main'
		);

		self::assertSame(200, $response->getStatusCode());
		self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
		self::assertSame('<h1>Admin</h1>', (string) $response->getBody());
	}

	/**
	 * Test that {@see Controller::render()} defaults to empty data and the theme's
	 * layout when neither is given, so a template that needs neither is not
	 * special-cased.
	 */
	#[Test]
	public function testRenderDefaultsToEmptyDataAndTheThemeLayout(): void
	{
		$view = self::createMock(ViewInterface::class);
		$view->expects(self::once())->method('render')
			->with('home', [], Layout::Theme)
			->willReturn('<h1>Home</h1>')
		;

		$controller = new TestableController($this->factory, $this->factory, $view);

		$response = $controller->renderDocument('home');

		self::assertSame(200, $response->getStatusCode());
		self::assertSame('<h1>Home</h1>', (string) $response->getBody());
	}
}
