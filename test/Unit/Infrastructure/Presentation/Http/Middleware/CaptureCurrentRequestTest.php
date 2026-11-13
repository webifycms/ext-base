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

namespace Webify\Base\Test\Unit\Infrastructure\Presentation\Http\Middleware;

use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\RequestHandlerInterface;
use Webify\Base\Infrastructure\Presentation\Http\Middleware\CaptureCurrentRequest;
use Webify\Base\Infrastructure\Service\Http\CurrentRequest;

/**
 * CaptureCurrentRequestTest tests the functionality of the CaptureCurrentRequest middleware.
 *
 * @internal
 */
#[CoversClass(CaptureCurrentRequest::class)]
#[UsesClass(CurrentRequest::class)]
#[UsesClass(Psr17Factory::class)]
final class CaptureCurrentRequestTest extends TestCase
{
	/**
	 * The factory used to build the request and response.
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
	 * Test that the request is captured by the time the rest of the pipeline runs.
	 *
	 * Ordering is the whole point: a controller or template reached through the
	 * handler reads the request, so capturing after delegating would hand it the
	 * previous one — or none at all on the first request.
	 */
	#[Test]
	public function testTheRequestIsCapturedBeforeTheHandlerRuns(): void
	{
		$holder = new CurrentRequest();
		$seen   = null;

		$handler = self::createStub(RequestHandlerInterface::class);
		$handler->method('handle')
			->willReturnCallback(
				function (ServerRequestInterface $request) use (&$seen, $holder): ResponseInterface {
					$seen = $holder->current();

					return $this->factory->createResponse();
				}
			)
		;

		$request = $this->factory->createServerRequest('GET', 'https://example.com/blog');

		new CaptureCurrentRequest($holder)->process($request, $handler);

		self::assertSame($request, $seen);
	}

	/**
	 * Test that the handler's response is passed straight back out.
	 */
	#[Test]
	public function testTheHandlerResponseIsReturned(): void
	{
		$expected = $this->factory->createResponse(201);

		$handler = self::createStub(RequestHandlerInterface::class);
		$handler->method('handle')->willReturn($expected);

		$actual = new CaptureCurrentRequest(new CurrentRequest())->process(
			$this->factory->createServerRequest('GET', 'https://example.com/blog'),
			$handler
		);

		self::assertSame($expected, $actual);
	}

	/**
	 * Test that a later request does not inherit the earlier one.
	 */
	#[Test]
	public function testALaterRequestDoesNotInheritTheEarlierOne(): void
	{
		$holder   = new CurrentRequest();
		$observed = [];
		$factory  = $this->factory;

		$handler = self::createStub(RequestHandlerInterface::class);
		$handler->method('handle')
			->willReturnCallback(
				static function () use (&$observed, $holder, $factory): ResponseInterface {
					$observed[] = $holder->current()?->getUri()->getPath();

					return $factory->createResponse();
				}
			)
		;

		$middleware = new CaptureCurrentRequest($holder);

		$middleware->process($factory->createServerRequest('GET', 'https://example.com/first'), $handler);
		$middleware->process($factory->createServerRequest('GET', 'https://example.com/second'), $handler);

		self::assertSame(['/first', '/second'], $observed);
	}
}
