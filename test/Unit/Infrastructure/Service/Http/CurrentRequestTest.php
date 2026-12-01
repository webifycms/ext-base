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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Http;

use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Service\Http\CurrentRequest;

/**
 * CurrentRequestTest tests the functionality of the CurrentRequest holder.
 *
 * @internal
 */
#[CoversClass(CurrentRequest::class)]
#[CoversMethod(CurrentRequest::class, 'current')]
#[CoversMethod(CurrentRequest::class, 'set')]
#[UsesClass(Psr17Factory::class)]
final class CurrentRequestTest extends TestCase
{
	/**
	 * The holder under test.
	 */
	private CurrentRequest $currentRequest;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->currentRequest = new CurrentRequest();
	}

	/**
	 * Test that there is no request before one is captured.
	 */
	#[Test]
	public function testThereIsNoRequestBeforeOneIsCaptured(): void
	{
		self::assertNull($this->currentRequest->current());
	}

	/**
	 * Test that the captured request is the one handed back.
	 */
	#[Test]
	public function testTheCapturedRequestIsReturned(): void
	{
		$factory = new Psr17Factory();
		$request = $factory->createServerRequest('GET', 'https://example.com/blog');

		$this->currentRequest->set($request);

		self::assertSame($request, $this->currentRequest->current());
	}

	/**
	 * Test that capturing again replaces the request rather than keeping the first.
	 *
	 * This is what makes the holder safe to share for a whole process: a worker
	 * rendering a queue of mailers must not have the second job read the first
	 * job's URL.
	 */
	#[Test]
	public function testCapturingAgainReplacesTheRequest(): void
	{
		$factory = new Psr17Factory();
		$first   = $factory->createServerRequest('GET', 'https://example.com/first');
		$second  = $factory->createServerRequest('GET', 'https://example.com/second');

		$this->currentRequest->set($first);
		$this->currentRequest->set($second);

		self::assertSame($second, $this->currentRequest->current());
	}
}
