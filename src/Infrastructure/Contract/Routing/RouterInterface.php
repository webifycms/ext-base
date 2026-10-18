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
 * Contract for router.
 *
 * Besides registering routes, the contract carries the two capabilities the
 * rest of the application asks of "a router": dispatching a request against
 * the matched route and resolving a named route to a path. Everything the
 * router library offers beyond that stays behind the implementation.
 *
 * A handler is whatever the underlying router can dispatch: a class name of an
 * invokable controller, a callable string, an invokable object or a closure, a
 * `[class, method]` pair, or a PSR-15 request handler. It is typed here as what
 * a router accepts rather than as `mixed`, so a handler of any other shape is
 * refused at the call instead of at dispatch.
 *
 * @phpstan-type RouteHandler array{0: class-string|object, 1: string}|callable|RequestHandlerInterface|string
 */
interface RouterInterface
{
	/**
	 * Register a GET route.
	 *
	 * @param RouteHandler $handler
	 */
	public function get(string $path, array|callable|RequestHandlerInterface|string $handler, ?string $name = null): self;

	/**
	 * Register a POST route.
	 *
	 * @param RouteHandler $handler
	 */
	public function post(string $path, array|callable|RequestHandlerInterface|string $handler, ?string $name = null): self;

	/**
	 * Register a PUT route.
	 *
	 * @param RouteHandler $handler
	 */
	public function put(string $path, array|callable|RequestHandlerInterface|string $handler, ?string $name = null): self;

	/**
	 * Register a DELETE route.
	 *
	 * @param RouteHandler $handler
	 */
	public function delete(string $path, array|callable|RequestHandlerInterface|string $handler, ?string $name = null): self;

	/**
	 * Register a PATCH route.
	 *
	 * @param RouteHandler $handler
	 */
	public function patch(string $path, array|callable|RequestHandlerInterface|string $handler, ?string $name = null): self;

	/**
	 * Register an OPTIONS route.
	 *
	 * @param RouteHandler $handler
	 */
	public function options(string $path, array|callable|RequestHandlerInterface|string $handler, ?string $name = null): self;

	/**
	 * Register a HEAD route.
	 *
	 * @param RouteHandler $handler
	 */
	public function head(string $path, array|callable|RequestHandlerInterface|string $handler, ?string $name = null): self;

	/**
	 * Map one or more HTTP methods to a route.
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
	 * Create a route group.
	 * The callable receives the RouterInterface instance for the group scope.
	 *
	 * The prefix is a configuration value as much as a path, so it is normalized
	 * on the way in: `admin`, `/admin` and `admin/` all compose to the same
	 * scope. A prefix of `/` or `''` keeps the caller in the scope it is already
	 * in rather than nesting a scope inside itself.
	 *
	 * @param callable(RouterInterface): void $callback
	 */
	public function group(string $prefix, callable $callback): self;

	/**
	 * Dispatch the given request through the matched route.
	 *
	 * @throws RouteNotFoundException when no route matches the request
	 */
	public function dispatch(ServerRequestInterface $request): ResponseInterface;

	/**
	 * Get the registered path template of a named route, e.g. `/post/{id}`.
	 *
	 * @throws RouteNotFoundException when no route carries the name
	 */
	public function routeTemplate(string $name): string;

	/**
	 * Generate the concrete path of a named route with the given parameters
	 * substituted into its template. Parameters that do not correspond to a
	 * placeholder are left untouched for the caller to handle.
	 *
	 * @param array<int|string, mixed> $parameters
	 *
	 * @throws RouteNotFoundException when no route carries the name
	 */
	public function generate(string $name, array $parameters = []): string;
}
