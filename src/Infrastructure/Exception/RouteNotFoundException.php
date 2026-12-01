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
 * Raised when a request matches no route, or a route name is not registered.
 *
 * This is the application's "not found" error, whatever routing library sits
 * underneath: each router turns its own not-found error into this one, so the
 * HTTP kernel and the error page never have to know which library is in use.
 */
final class RouteNotFoundException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * Private so that every instance is made by one of the factory methods
	 * below, which attach the translation key the error page needs.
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
	 * No route matches the request's method and path.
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
	 * No route carries that name.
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
