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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Routing;

use League\Route\Http\Exception\NotFoundException;
use League\Route\{Router, RouterInterface as LeagueDispatcherInterface};
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\{Response, ServerRequest};
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Webify\Base\Infrastructure\Contract\Routing\RouterInterface;
use Webify\Base\Infrastructure\Exception\RouteNotFoundException;
use Webify\Base\Infrastructure\Service\Routing\LeagueRouter;

/**
 * LeagueRouterTest tests the league adapter behind the RouterInterface contract.
 *
 * @internal
 */
#[CoversClass(LeagueRouter::class)]
#[UsesClass(RouteNotFoundException::class)]
final class LeagueRouterTest extends TestCase
{
	/**
	 * The adapter under test, over a fresh league router.
	 */
	private LeagueRouter $router;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->router = new LeagueRouter(new Router());
	}

	/**
	 * Test that dispatch runs the handler registered for the path.
	 */
	#[Test]
	public function testDispatchRunsTheRegisteredHandler(): void
	{
		$this->router->get('/', self::handler('home'));

		$response = $this->router->dispatch(new ServerRequest('GET', '/'));

		self::assertSame(200, $response->getStatusCode());
		self::assertSame('home', $response->getHeaderLine('X-Handler'));
	}

	/**
	 * Test that registration methods return the router itself for chaining.
	 */
	#[Test]
	public function testRegistrationMethodsReturnTheRouterForChaining(): void
	{
		self::assertSame($this->router, $this->router->get('/', self::handler('home')));
		self::assertSame(
			$this->router,
			$this->router->group(
				'admin',
				static function (RouterInterface $router): void {
					$router->get('/dashboard', self::handler('dashboard'));
				}
			)
		);
	}

	/**
	 * Test that every verb method registers its route on the underlying router.
	 */
	#[Test]
	public function testVerbMethodsRegisterTheirRoute(): void
	{
		$this->router->post('/thing', self::handler('post'));
		$this->router->put('/thing', self::handler('put'));
		$this->router->delete('/thing', self::handler('delete'));
		$this->router->patch('/thing', self::handler('patch'));
		$this->router->options('/thing', self::handler('options'));
		$this->router->head('/thing', self::handler('head'));

		foreach (['POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS', 'HEAD'] as $method) {
			$response = $this->router->dispatch(new ServerRequest($method, '/thing'));

			self::assertSame(200, $response->getStatusCode());
			self::assertSame(strtolower($method), $response->getHeaderLine('X-Handler'));
		}
	}

	/**
	 * Test that map accepts several methods for one route.
	 */
	#[Test]
	public function testMapAcceptsSeveralMethodsAtOnce(): void
	{
		$this->router->map(['PUT', 'PATCH'], '/thing', self::handler('both'));

		foreach (['PUT', 'PATCH'] as $method) {
			$response = $this->router->dispatch(new ServerRequest($method, '/thing'));

			self::assertSame('both', $response->getHeaderLine('X-Handler'));
		}
	}

	/**
	 * Test that a group applies its prefix to the routes registered in scope.
	 */
	#[Test]
	public function testGroupAppliesItsPrefixToRegisteredRoutes(): void
	{
		$this->router->group('admin', static function (RouterInterface $router): void {
			$router->get('/dashboard', self::handler('dashboard'), 'admin.dashboard');
		});

		$response = $this->router->dispatch(new ServerRequest('GET', '/admin/dashboard'));

		self::assertSame(200, $response->getStatusCode());
		self::assertSame('dashboard', $response->getHeaderLine('X-Handler'));

		// The name is bound to the full path, not to the in-scope one.
		self::assertSame('/admin/dashboard', $this->router->routeTemplate('admin.dashboard'));
	}

	/**
	 * Test that nested groups compose their prefixes exactly once each.
	 *
	 * Locks against the league `RouteGroup` behaviour this adapter exists to
	 * avoid: `Route::setParentGroup()` prepends a prefix to an already-composed
	 * path, which would yield `/admin/admin/users/list` for a nested group.
	 */
	#[Test]
	public function testNestedGroupsComposeTheirPrefixes(): void
	{
		$this->router->group('admin', static function (RouterInterface $admin): void {
			$admin->group('users', static function (RouterInterface $users): void {
				$users->get('/list', self::handler('users.list'));
			});
		});

		$response = $this->router->dispatch(new ServerRequest('GET', '/admin/users/list'));

		self::assertSame(200, $response->getStatusCode());
		self::assertSame('users.list', $response->getHeaderLine('X-Handler'));

		$this->expectException(RouteNotFoundException::class);
		$this->router->dispatch(new ServerRequest('GET', '/users/list'));
	}

	/**
	 * Test that a group path of '/' maps to the scope itself.
	 */
	#[Test]
	public function testGroupWithRootPrefixMapsTheScopeItself(): void
	{
		$this->router->group('admin', static function (RouterInterface $router): void {
			$router->get('/', self::handler('admin.home'));
		});

		$response = $this->router->dispatch(new ServerRequest('GET', '/admin'));

		self::assertSame(200, $response->getStatusCode());
		self::assertSame('admin.home', $response->getHeaderLine('X-Handler'));
	}

	/**
	 * Test that a group prefix is normalized before it is composed.
	 *
	 * The prefix comes from configuration rather than from a route literal,
	 * and `admin`, `/admin` and `admin/` all have to compose to the same
	 * scope — an unstripped slash would otherwise compose to `//admin` or
	 * `admin//dashboard`, paths no request would ever arrive with.
	 */
	#[Test]
	public function testTheGroupPrefixIsNormalizedBeforeItIsComposed(): void
	{
		foreach (['admin', '/admin', 'admin/'] as $prefix) {
			// A fresh router per prefix: the paths are identical and there is no
			// point in making one route table answer for all three cases.
			$router = new LeagueRouter(new Router());

			$router->group($prefix, static function (RouterInterface $router): void {
				$router->get('/dashboard', self::handler('dashboard'), 'admin.dashboard');
			});

			$response = $router->dispatch(new ServerRequest('GET', '/admin/dashboard'));

			self::assertSame('dashboard', $response->getHeaderLine('X-Handler'));
			self::assertSame(
				'/admin/dashboard',
				$router->routeTemplate('admin.dashboard'),
				sprintf('The group prefix `%s` did not compose to `/admin`.', $prefix)
			);
		}
	}

	/**
	 * Test that an empty group prefix keeps the caller in the scope it is in.
	 *
	 * A group of `/` or `''` has nowhere to nest to; the callback still receives
	 * an instance so the signature stays uniform, and the routes it registers
	 * land at the root.
	 */
	#[Test]
	public function testAnEmptyGroupPrefixKeepsTheCurrentScope(): void
	{
		foreach (['', '/'] as $prefix) {
			$router = new LeagueRouter(new Router());

			$router->group($prefix, static function (RouterInterface $inner): void {
				$inner->get('/dashboard', self::handler('dashboard'));
			});

			$response = $router->dispatch(new ServerRequest('GET', '/dashboard'));

			self::assertSame(200, $response->getStatusCode());
			self::assertSame('dashboard', $response->getHeaderLine('X-Handler'));
		}
	}

	/**
	 * Test that a dispatch without a matching route raises the contract
	 * exception with the league exception preserved as its previous.
	 */
	#[Test]
	public function testDispatchTranslatesTheLeagueNotFoundToTheContractException(): void
	{
		try {
			$this->router->dispatch(new ServerRequest('GET', '/missing'));

			self::fail('A dispatch without a matching route must raise RouteNotFoundException.');
		} catch (RouteNotFoundException $exception) {
			self::assertInstanceOf(NotFoundException::class, $exception->getPrevious());
		}
	}

	/**
	 * Test that routeTemplate returns the path of the named route.
	 */
	#[Test]
	public function testRouteTemplateReturnsThePathOfTheNamedRoute(): void
	{
		$this->router->get('/post/{id}', self::handler('post.show'), 'post.show');

		self::assertSame('/post/{id}', $this->router->routeTemplate('post.show'));
	}

	/**
	 * Test that generate substitutes parameters into the template.
	 */
	#[Test]
	public function testGenerateSubstitutesTheParametersIntoTheTemplate(): void
	{
		$this->router->get('/post/{id}', self::handler('post.show'), 'post.show');

		self::assertSame('/post/5', $this->router->generate('post.show', ['id' => 5]));
	}

	/**
	 * Test that generate leaves parameters that match no placeholder alone.
	 *
	 * Turning the leftovers into a query string is URL policy and belongs to
	 * the URL generator, not to the router, so the router must not apply it.
	 */
	#[Test]
	public function testGenerateLeavesUnmatchedParametersUntouched(): void
	{
		$this->router->get('/post/{id}', self::handler('post.show'), 'post.show');

		self::assertSame('/post/5', $this->router->generate('post.show', ['id' => 5, 'page' => 2]));
	}

	/**
	 * Test that an unknown route name raises the contract exception.
	 */
	#[Test]
	public function testAnUnknownRouteNameRaisesTheContractException(): void
	{
		$this->expectException(RouteNotFoundException::class);

		$this->router->routeTemplate('missing');
	}

	/**
	 * A separate dispatcher answers requests while routes stay on the router.
	 *
	 * Production hands over a cached router here; the adapter must still add
	 * routes and resolve names through the plain router.
	 */
	#[Test]
	public function testASeparateDispatcherAnswersRequests(): void
	{
		$routes     = new Router();
		$dispatcher = self::createStub(LeagueDispatcherInterface::class);
		$dispatcher->method('dispatch')->willReturnCallback(
			static fn (): ResponseInterface => new Response()->withHeader('X-Handler', 'dispatched')
		);
		$router = new LeagueRouter($routes, $dispatcher);

		$router->get('/post/{id}', self::handler('post.show'), 'post.show');

		self::assertSame(
			'dispatched',
			$router->dispatch(new ServerRequest('GET', '/post/5'))->getHeaderLine('X-Handler')
		);
		self::assertSame('/post/{id}', $router->routeTemplate('post.show'));
	}

	/**
	 * A route handler answering 200 with the given marker header.
	 *
	 * @return callable(ServerRequestInterface): ResponseInterface
	 */
	private static function handler(string $marker): callable
	{
		return static function (ServerRequestInterface $request) use ($marker): ResponseInterface {
			return new Psr17Factory()->createResponse(200)->withHeader('X-Handler', $marker);
		};
	}
}
