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

namespace Webify\Base\Infrastructure\Service\Routing;

use InvalidArgumentException;
use League\Route\Http\Exception\NotFoundException;
use League\Route\{Route, Router};
use League\Route\RouterInterface as LeagueDispatcherInterface;
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\RequestHandlerInterface;
use Stringable;
use Webify\Base\Infrastructure\Contract\Routing\RouterInterface;
use Webify\Base\Infrastructure\Exception\RouteNotFoundException;

use function get_debug_type;
use function sprintf;

/**
 * Implementation for router using League router.
 *
 * Group scopes are composed by this adapter instead of league's `RouteGroup`:
 * a `RouteGroup` has no `group()` of its own, and `Route::setParentGroup()`
 * prepends its prefix to the already-composed path, so a nested group would
 * apply the sub-prefix twice (`/users` + `/admin/users/list`). Prefixes are
 * therefore accumulated here and every route is mapped on the root router,
 * which also means group callbacks run eagerly at registration time rather
 * than being collected lazily at dispatch.
 *
 * Routes are always added to the plain league router, because that is where
 * names and paths live. A second object may answer requests: production hands
 * over league's cached router, which builds its own dispatch data from the
 * same route list.
 */
final class LeagueRouter implements RouterInterface
{
	private LeagueDispatcherInterface $dispatcher;

	/**
	 * @param Router                         $router     the router routes are added to and named routes are read from
	 * @param null|LeagueDispatcherInterface $dispatcher the router that answers requests, defaulting to the one above
	 * @param string                         $prefix     the group scope prefix applied to every route mapped
	 *                                                   through this instance ('' at the root scope)
	 */
	public function __construct(
		private Router $router,
		?LeagueDispatcherInterface $dispatcher = null,
		private readonly string $prefix = ''
	) {
		$this->dispatcher = $dispatcher ?? $this->router;
	}

	/**
	 * {@inheritDoc}
	 */
	public function get(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): RouterInterface {
		return $this->map('GET', $path, $handler, $name);
	}

	/**
	 * {@inheritDoc}
	 */
	public function post(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): RouterInterface {
		return $this->map('POST', $path, $handler, $name);
	}

	/**
	 * {@inheritDoc}
	 */
	public function put(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): RouterInterface {
		return $this->map('PUT', $path, $handler, $name);
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): RouterInterface {
		return $this->map('DELETE', $path, $handler, $name);
	}

	/**
	 * {@inheritDoc}
	 */
	public function patch(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): RouterInterface {
		return $this->map('PATCH', $path, $handler, $name);
	}

	/**
	 * {@inheritDoc}
	 */
	public function options(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): RouterInterface {
		return $this->map('OPTIONS', $path, $handler, $name);
	}

	/**
	 * {@inheritDoc}
	 */
	public function head(
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): RouterInterface {
		return $this->map('HEAD', $path, $handler, $name);
	}

	/**
	 * {@inheritDoc}
	 */
	public function map(
		array|string $methods,
		string $path,
		array|callable|RequestHandlerInterface|string $handler,
		?string $name = null
	): RouterInterface {
		$route = $this->router->map($methods, $this->scopePath($path), $handler);

		if (null !== $name) {
			$route->setName($name);
		}

		return $this;
	}

	/**
	 * {@inheritDoc}
	 */
	public function group(string $prefix, callable $callback): RouterInterface
	{
		// Normalized, so that `admin`, `/admin` and `admin/` all compose to the
		// same scope. A caller hands over a configured path rather than a route
		// literal, and nothing about a configuration value guarantees that it is
		// slash-free — an unstripped leading slash would otherwise compose to
		// `//admin`, a path no request would ever arrive with.
		$normalized = ltrim($prefix, '/');

		// A group of '/' (or an empty prefix) keeps the current scope; the
		// callback still receives an instance so the signature stays uniform.
		if ('' === $normalized) {
			$callback($this);

			return $this;
		}

		$callback(
			new self(
				$this->router,
				$this->dispatcher,
				rtrim($this->prefix . '/' . $normalized, '/')
			)
		);

		return $this;
	}

	/**
	 * {@inheritDoc}
	 */
	public function dispatch(ServerRequestInterface $request): ResponseInterface
	{
		try {
			return $this->dispatcher->dispatch($request);
		} catch (NotFoundException $exception) {
			// Thrown by the strategy's not-found decorator so the kernel and the
			// error handler see the router-agnostic shape instead of a league type.
			throw RouteNotFoundException::unmatchedRequest($exception);
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function routeTemplate(string $name): string
	{
		return $this->namedRoute($name)->getPath();
	}

	/**
	 * {@inheritDoc}
	 */
	public function generate(string $name, array $parameters = []): string
	{
		// League replaces text inside the path, so a number or another
		// stringable value is turned into the text that goes into the path.
		$replacements = [];

		foreach ($parameters as $wildcard => $value) {
			if (!is_scalar($value) && !$value instanceof Stringable) {
				throw new InvalidArgumentException(sprintf(
					'Route "%s" cannot use a value of type %s for "%s".',
					$name,
					get_debug_type($value),
					$wildcard
				));
			}

			$replacements[(string) $wildcard] = (string) $value;
		}

		return $this->namedRoute($name)->getPath($replacements);
	}

	/**
	 * Look up a named route on the underlying router.
	 *
	 * @throws RouteNotFoundException when the name is not registered
	 */
	private function namedRoute(string $name): Route
	{
		try {
			return $this->router->getNamedRoute($name);
		} catch (InvalidArgumentException $exception) {
			// League reports an unknown route name as a plain InvalidArgumentException.
			throw RouteNotFoundException::unknownRouteName($name, $exception);
		}
	}

	/**
	 * Resolve a path within the current group scope.
	 *
	 * Mirrors league's `RouteGroup::map()`: a path of '/' maps to the scope
	 * itself, any other path is appended to it.
	 */
	private function scopePath(string $path): string
	{
		if ('' === $this->prefix) {
			return $path;
		}

		return '/' === $path ? $this->prefix : $this->prefix . '/' . ltrim($path, '/');
	}
}
