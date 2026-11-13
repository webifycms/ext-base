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

namespace Webify\Base\Infrastructure\Contract\Routing;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\RequestHandlerInterface;
use Webify\Base\Infrastructure\Exception\RouteNotFoundException;

/**
 * Registers the site's addresses and sends requests to them.
 *
 * Besides registering routes, this covers the two things the rest of the
 * application asks of a router: matching a request to a route and turning a
 * named route into a path. Everything else the routing library offers stays
 * behind the implementation.
 *
 * A handler is whatever the router can send a request to: the class name of a
 * controller, a callable, an object with an `__invoke` method, a
 * `[class, method]` pair, or a request handler object. It is typed here as
 * what a router accepts rather than as "anything at all", so a handler of the
 * wrong shape is refused at the call instead of at request time.
 *
 * @phpstan-type RouteHandler array{0: class-string|object, 1: string}|callable|RequestHandlerInterface|string
 */
interface RouterInterface
{
	/**
	 * Adds a route that answers GET requests.
	 *
	 * @param RouteHandler $handler
	 */
	public function get(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): self;

	/**
	 * Adds a route that answers POST requests.
	 *
	 * @param RouteHandler $handler
	 */
	public function post(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): self;

	/**
	 * Adds a route that answers PUT requests.
	 *
	 * @param RouteHandler $handler
	 */
	public function put(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): self;

	/**
	 * Adds a route that answers DELETE requests.
	 *
	 * @param RouteHandler $handler
	 */
	public function delete(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): self;

	/**
	 * Adds a route that answers PATCH requests.
	 *
	 * @param RouteHandler $handler
	 */
	public function patch(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): self;

	/**
	 * Adds a route that answers OPTIONS requests.
	 *
	 * @param RouteHandler $handler
	 */
	public function options(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): self;

	/**
	 * Adds a route that answers HEAD requests.
	 *
	 * @param RouteHandler $handler
	 */
	public function head(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): self;

	/**
	 * Adds one route that answers any of the given request methods.
	 *
	 * @param RouteHandler         $handler
	 * @param array<string>|string $methods
	 */
	public function map(
		array|string $methods,
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): self;

	/**
	 * Adds a group of routes that all share a prefix.
	 *
	 * The callback receives the router for the group's own scope.
	 *
	 * The prefix is usually a setting rather than a fixed path, so it is tidied
	 * on the way in: `admin`, `/admin` and `admin/` all end up as the same
	 * scope. A prefix of `/` or `''` keeps the caller in the scope it is
	 * already in rather than nesting a scope inside itself.
	 *
	 * @param callable(RouterInterface): void $callback
	 */
	public function group(string $prefix, callable $callback): self;

	/**
	 * Sends the request to the route that matches it.
	 *
	 * @throws RouteNotFoundException when no route matches the request
	 */
	public function dispatch(ServerRequestInterface $request): ResponseInterface;

	/**
	 * The path template of a named route, for example `/post/{id}`.
	 *
	 * @throws RouteNotFoundException when no route carries the name
	 */
	public function routeTemplate(string $name): string;

	/**
	 * The real path of a named route, with the given values put in place of
	 * its placeholders. Values that match no placeholder are left in the path
	 * for the caller to deal with.
	 *
	 * @param array<int|string, mixed> $parameters
	 *
	 * @throws RouteNotFoundException when no route carries the name
	 */
	public function generate(string $name, array $parameters = []): string;
}
