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

namespace Webify\Base\Test\Unit\Infrastructure\Exception;

use PHPUnit\Framework\Attributes\{CoversClass, CoversFunction, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;
use Webify\Base\Infrastructure\Exception\RouteNotFoundException;

/**
 * RouteNotFoundExceptionTest tests the router-agnostic not-found exception.
 *
 * @internal
 */
#[CoversClass(RouteNotFoundException::class)]
#[CoversClass(ExceptionTranslation::class)]
#[UsesClass(TranslatableExceptionInterface::class)]
#[CoversFunction('sprintf')]
final class RouteNotFoundExceptionTest extends TestCase
{
	/**
	 * Test that the exception implements the TranslatableExceptionInterface.
	 */
	#[Test]
	public function testImplementsTranslatableExceptionInterface(): void
	{
		self::assertInstanceOf(TranslatableExceptionInterface::class, RouteNotFoundException::unmatchedRequest());
	}

	/**
	 * Test that an unmatched request carries the shared not-found translation.
	 */
	#[Test]
	public function testUnmatchedRequestCarriesTheSharedNotFoundTranslation(): void
	{
		$exception = RouteNotFoundException::unmatchedRequest();

		self::assertInstanceOf(ExceptionTranslation::class, $exception->translation);
		self::assertSame('base.routing', $exception->translation->group);
		self::assertSame('route_not_found', $exception->translation->key);
		self::assertSame([], $exception->translation->params);
	}

	/**
	 * Test that the underlying router exception survives as the previous.
	 *
	 * The whole point of the shared shape is that the kernel never sees the
	 * router library's type — but the original still has to be reachable for
	 * whoever logs the failure.
	 */
	#[Test]
	public function testUnmatchedRequestPreservesTheRouterExceptionAsPrevious(): void
	{
		$previous = new RuntimeException('league says 404');

		$exception = RouteNotFoundException::unmatchedRequest($previous);

		self::assertSame($previous, $exception->getPrevious());
		self::assertSame('No route matches the request method and path.', $exception->getMessage());
	}

	/**
	 * Test that without an underlying exception there is no previous either.
	 */
	#[Test]
	public function testUnmatchedRequestWithoutAPreviousHasNone(): void
	{
		self::assertNull(RouteNotFoundException::unmatchedRequest()->getPrevious());
	}

	/**
	 * Test that an unknown route name is named in both message and translation.
	 *
	 * The name is what a caller acts on — a template that asked for
	 * `post.show` has to be told that `post.show` is what is missing — and
	 * the translation needs it as a parameter rather than baked into the key.
	 */
	#[Test]
	public function testUnknownRouteNameNamesTheRoute(): void
	{
		$exception = RouteNotFoundException::unknownRouteName('post.show');

		self::assertSame('No route of the name (post.show) exists.', $exception->getMessage());
		self::assertSame('base.routing', $exception->translation->group);
		self::assertSame('unknown_route_name', $exception->translation->key);
	}

	/**
	 * Test that the unknown name keeps an underlying exception as previous.
	 */
	#[Test]
	public function testUnknownRouteNamePreservesTheUnderlyingExceptionAsPrevious(): void
	{
		$previous = new RuntimeException('league says no such name');

		$exception = RouteNotFoundException::unknownRouteName('post.show', $previous);

		self::assertSame($previous, $exception->getPrevious());
	}
}
