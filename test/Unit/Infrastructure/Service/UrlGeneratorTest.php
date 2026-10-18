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

namespace Webify\Base\Test\Unit\Infrastructure\Service;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test, UsesClass};
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Webify\Base\Domain\ValueObject\ResourcePath;
use Webify\Base\Infrastructure\Contract\{BaseUrlInterface, Routing\RouterInterface, UrlType};
use Webify\Base\Infrastructure\Service\UrlGenerator;
use Webify\Base\Test\Unit\Infrastructure\Service\Example\ExampleResourcePath;

/**
 * UrlGeneratorTest tests the functionality of UrlGenerator.
 *
 * @internal
 */
#[CoversClass(UrlGenerator::class)]
#[CoversMethod(UrlGenerator::class, 'route')]
#[CoversMethod(UrlGenerator::class, 'to')]
#[CoversMethod(UrlGenerator::class, 'path')]
#[UsesClass(ResourcePath::class)]
final class UrlGeneratorTest extends TestCase
{
	/**
	 * Test that a route generates a relative path by default.
	 */
	#[Test]
	public function testRouteGeneratesRelativePath(): void
	{
		$generator = new UrlGenerator(
			self::routerReturning('/post/{id}', '/post/5'),
			self::createStub(BaseUrlInterface::class)
		);

		self::assertSame('/post/5', $generator->route('post', ['id' => 5]));
	}

	/**
	 * Test that parameters matching no placeholder are appended as a query string.
	 */
	#[Test]
	public function testRouteAppendsUnusedParametersAsQueryString(): void
	{
		$generator = new UrlGenerator(
			self::routerReturning('/post/{id}', '/post/5'),
			self::createStub(BaseUrlInterface::class)
		);

		self::assertSame('/post/5?page=2', $generator->route('post', ['id' => 5, 'page' => 2]));
	}

	/**
	 * Test that an appended query string uses `&` when the path already has one.
	 */
	#[Test]
	public function testRouteAppendsQueryStringWithAmpersand(): void
	{
		$generator = new UrlGenerator(
			self::routerReturning('/post/{id}', '/post/5?draft=1'),
			self::createStub(BaseUrlInterface::class)
		);

		self::assertSame('/post/5?draft=1&page=2', $generator->route('post', ['id' => 5, 'page' => 2]));
	}

	/**
	 * Test that an absolute route prefixes the configured base URL.
	 */
	#[Test]
	public function testRouteGeneratesAbsoluteUrl(): void
	{
		$generator = new UrlGenerator(
			self::routerReturning('/post/{id}', '/post/5'),
			$this->absoluteBaseUrl('https://example.com')
		);

		self::assertSame('https://example.com/post/5', $generator->route('post', ['id' => 5], UrlType::Absolute));
	}

	/**
	 * Test that a network-path route drops the base URL scheme.
	 */
	#[Test]
	public function testRouteGeneratesNetworkPathUrl(): void
	{
		$generator = new UrlGenerator(
			self::routerReturning('/post/{id}', '/post/5'),
			$this->networkPathBaseUrl('//example.com')
		);

		self::assertSame('//example.com/post/5', $generator->route('post', ['id' => 5], UrlType::NetworkPath));
	}

	/**
	 * Test that path resolves a relative path.
	 */
	#[Test]
	public function testPathGeneratesRelativePath(): void
	{
		$generator = new UrlGenerator(self::createStub(RouterInterface::class), self::createStub(BaseUrlInterface::class));

		self::assertSame('/foo', $generator->path('/foo'));
	}

	/**
	 * Test that path normalizes a path that does not start with a slash.
	 */
	#[Test]
	public function testPathNormalizesAPathWithoutALeadingSlash(): void
	{
		$generator = new UrlGenerator(self::createStub(RouterInterface::class), self::createStub(BaseUrlInterface::class));

		self::assertSame('/foo', $generator->path('foo'));
	}

	/**
	 * Test that path appends the query parameters it is given.
	 */
	#[Test]
	public function testPathAppendsQueryParameters(): void
	{
		$generator = new UrlGenerator(self::createStub(RouterInterface::class), self::createStub(BaseUrlInterface::class));

		self::assertSame('/foo?bar=1', $generator->path('/foo', ['bar' => 1]));
	}

	/**
	 * Test that path keeps an existing query string when it appends more.
	 */
	#[Test]
	public function testPathKeepsAnExistingQueryString(): void
	{
		$generator = new UrlGenerator(self::createStub(RouterInterface::class), self::createStub(BaseUrlInterface::class));

		self::assertSame('/foo?bar=1&baz=2', $generator->path('/foo?bar=1', ['baz' => 2]));
	}

	/**
	 * Test that an absolute path prefixes the configured base URL.
	 */
	#[Test]
	public function testPathGeneratesAbsoluteUrl(): void
	{
		$generator = new UrlGenerator(
			self::createStub(RouterInterface::class),
			$this->absoluteBaseUrl('https://example.com')
		);

		self::assertSame('https://example.com/foo', $generator->path('/foo', [], UrlType::Absolute));
	}

	/**
	 * Test that a network-path path drops the base URL scheme.
	 */
	#[Test]
	public function testPathGeneratesNetworkPathUrl(): void
	{
		$generator = new UrlGenerator(
			self::createStub(RouterInterface::class),
			$this->networkPathBaseUrl('//example.com')
		);

		self::assertSame('//example.com/foo', $generator->path('/foo', [], UrlType::NetworkPath));
	}

	/**
	 * Test that a resource path resolves to a relative URL.
	 */
	#[Test]
	public function testToResolvesRelativeResourcePath(): void
	{
		$generator = new UrlGenerator(self::createStub(RouterInterface::class), self::createStub(BaseUrlInterface::class));

		self::assertSame('/blog/my-post', $generator->to(ExampleResourcePath::fromString('blog/my-post')));
	}

	/**
	 * Test that a resource path carries the query parameters it is given.
	 */
	#[Test]
	public function testToAppendsQueryParameters(): void
	{
		$generator = new UrlGenerator(self::createStub(RouterInterface::class), self::createStub(BaseUrlInterface::class));

		self::assertSame('/blog?page=2', $generator->to(ExampleResourcePath::fromString('blog'), ['page' => 2]));
	}

	/**
	 * Test that a resource path resolves to an absolute URL.
	 */
	#[Test]
	public function testToGeneratesAbsoluteUrl(): void
	{
		$generator = new UrlGenerator(
			self::createStub(RouterInterface::class),
			$this->absoluteBaseUrl('https://example.com')
		);

		self::assertSame(
			'https://example.com/blog',
			$generator->to(ExampleResourcePath::fromString('blog'), [], UrlType::Absolute)
		);
	}

	/**
	 * A router stub whose named route resolves to the given template and path.
	 */
	private static function routerReturning(string $template, string $generated): RouterInterface
	{
		$router = self::createStub(RouterInterface::class);
		$router->method('routeTemplate')->willReturn($template);
		$router->method('generate')->willReturn($generated);

		return $router;
	}

	/**
	 * A base URL that renders a scheme-ful URL for an absolute result.
	 */
	private function absoluteBaseUrl(string $native): BaseUrlInterface
	{
		/** @var BaseUrlInterface&MockObject $baseUrl */
		$baseUrl = $this->createMock(BaseUrlInterface::class);
		$baseUrl->expects(self::once())
			->method('toNative')
			->with()
			->willReturn($native)
		;

		return $baseUrl;
	}

	/**
	 * A base URL that renders a protocol-relative URL for a network-path result.
	 */
	private function networkPathBaseUrl(string $native): BaseUrlInterface
	{
		/** @var BaseUrlInterface&MockObject $baseUrl */
		$baseUrl = $this->createMock(BaseUrlInterface::class);
		$baseUrl->expects(self::once())
			->method('toNative')
			->with('')
			->willReturn($native)
		;

		return $baseUrl;
	}
}
