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

namespace Webify\Base\Infrastructure\Exception;

use RuntimeException;
use Throwable;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;

/**
 * Exception thrown when a request or a route name cannot be matched.
 *
 * This is the router-agnostic shape of "not found": implementations of
 * `RouterInterface` translate their own not-found exceptions into it, so the
 * HTTP kernel and the error handler never need to know which router library
 * is in use.
 */
final class RouteNotFoundException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * Private constructor enforces the use of the factory methods to initiate this exception.
	 *
	 * @param ExceptionTranslation $translation the translation object for this exception
	 * @param string               $message     the exception message (optional)
	 * @param null|Throwable       $previous    the underlying router exception (optional)
	 */
	private function __construct(
		public readonly ExceptionTranslation $translation,
		string $message = '',
		?Throwable $previous = null
	) {
		parent::__construct($message, 0, $previous);
	}

	/**
	 * Factory method for when no route matches the dispatched request.
	 */
	public static function unmatchedRequest(?Throwable $previous = null): self
	{
		return new self(
			new ExceptionTranslation(
				'base.routing',
				'route_not_found'
			),
			'No route matches the request method and path.',
			$previous
		);
	}

	/**
	 * Factory method for when a route name is not registered.
	 */
	public static function unknownRouteName(string $name, ?Throwable $previous = null): self
	{
		return new self(
			new ExceptionTranslation(
				'base.routing',
				'unknown_route_name'
			),
			sprintf('No route of the name (%s) exists.', $name),
			$previous
		);
	}
}
