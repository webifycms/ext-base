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

namespace Webify\Base\Infrastructure\Service\Url;

use Webify\Base\Domain\ValueObject\ResourcePath;
use Webify\Base\Infrastructure\Contract\Routing\RouterInterface;
use Webify\Base\Infrastructure\Contract\Url\{BaseInterface, GeneratorInterface, Type};

/**
 * Builds the addresses of the site's pages.
 */
final readonly class Generator implements GeneratorInterface
{
	public function __construct(
		private RouterInterface $router,
		private BaseInterface $baseUrl
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function route(string $name, array $parameters = [], Type $type = Type::Relative): string
	{
		$template = $this->router->routeTemplate($name);

		return $this->build(
			$this->normalizePath(
				$this->withQuery(
					$this->router->generate($name, $parameters),
					$this->remainingParams($template, $parameters)
				)
			),
			$type
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function to(ResourcePath $path, array $query = [], Type $type = Type::Relative): string
	{
		return $this->build(
			$this->normalizePath($this->withQuery('/' . $path->toNative(), $query)),
			$type
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function path(string $path, array $query = [], Type $type = Type::Relative): string
	{
		return $this->build(
			$this->normalizePath($this->withQuery($path, $query)),
			$type
		);
	}

	/**
	 * Adds the given values to the end of the path as a query string.
	 *
	 * @param array<int|string, mixed> $query
	 */
	private function withQuery(string $path, array $query): string
	{
		if ([] === $query) {
			return $path;
		}

		$separator = str_contains($path, '?') ? '&' : '?';

		return $path . $separator . http_build_query($query);
	}

	/**
	 * The values that matched no placeholder in the route, which therefore
	 * belong in the query string.
	 *
	 * @param array<int|string, mixed> $parameters
	 *
	 * @return array<int|string, mixed>
	 */
	private function remainingParams(string $path, array $parameters): array
	{
		$remaining = [];

		foreach ($parameters as $name => $value) {
			$pattern = '/\{' . preg_quote((string) $name, '/') . '(:.*?)?}/';

			if (1 !== preg_match($pattern, $path)) {
				$remaining[$name] = $value;
			}
		}

		return $remaining;
	}

	/**
	 * The address of the given path, in the shape asked for.
	 */
	private function build(string $path, Type $type): string
	{
		return match ($type) {
			Type::Relative    => $path,
			// No protocol is added here: the base address already knows the
			// protocol it was configured with, and there is no second one to
			// override it with.
			Type::Absolute    => $this->baseUrl->toNative() . $path,
			// An address with no protocol takes the protocol of the page it is
			// opened from, so the configured one is dropped here.
			Type::NetworkPath => $this->baseUrl->toNative('') . $path
		};
	}

	/**
	 * The path with exactly one leading slash.
	 */
	private function normalizePath(string $path): string
	{
		return '/' . ltrim($path, '/');
	}
}
