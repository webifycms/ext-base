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

namespace Webify\Base\Infrastructure\Service;

use Webify\Base\Domain\ValueObject\ResourcePath;
use Webify\Base\Infrastructure\Contract\{BaseUrlInterface, Routing\RouterInterface, UrlGeneratorInterface, UrlType};

/**
 * Implementation for UrlGeneratorInterface.
 */
final readonly class UrlGenerator implements UrlGeneratorInterface
{
	/**
	 * The constructor.
	 */
	public function __construct(
		private RouterInterface $router,
		private BaseUrlInterface $baseUrl
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function route(string $name, array $parameters = [], UrlType $type = UrlType::Relative): string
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
	public function to(ResourcePath $path, array $query = [], UrlType $type = UrlType::Relative): string
	{
		return $this->build(
			$this->normalizePath($this->withQuery('/' . $path->toNative(), $query)),
			$type
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function path(string $path, array $query = [], UrlType $type = UrlType::Relative): string
	{
		return $this->build(
			$this->normalizePath($this->withQuery($path, $query)),
			$type
		);
	}

	/**
	 * Append the given query parameters to the path as a query string.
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
	 * Get the parameters that were not used as route placeholders so they can be
	 * appended as query string parameters.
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
	 * Build the URL for the given path and type.
	 */
	private function build(string $path, UrlType $type): string
	{
		return match ($type) {
			UrlType::Relative    => $path,
			// No scheme argument: the base URL already knows the scheme it was
			// configured with, so there is no second opinion to override it with.
			UrlType::Absolute    => $this->baseUrl->toNative() . $path,
			// A network-path URL is protocol-relative, so the scheme must be
			// dropped regardless of the configured scheme.
			UrlType::NetworkPath => $this->baseUrl->toNative('') . $path
		};
	}

	/**
	 * Normalize the given path.
	 */
	private function normalizePath(string $path): string
	{
		return '/' . ltrim($path, '/');
	}
}
