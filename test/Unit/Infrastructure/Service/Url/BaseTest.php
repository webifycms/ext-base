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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Url;

use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Contract\Url\Scheme;
use Webify\Base\Infrastructure\Exception\BaseUrlConfigurationException;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Service\Url\Base;

/**
 * Proves how the configured base URL is read and validated.
 *
 * @internal
 */
#[CoversClass(Base::class)]
#[UsesClass(Scheme::class)]
#[UsesClass(Config::class)]
#[UsesClass(BaseUrlConfigurationException::class)]
final class BaseTest extends TestCase
{
	/**
	 * Test that an empty base URL is treated as not configured.
	 */
	#[Test]
	public function testEmptyBaseUrlIsNotConfigured(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => '']));

		self::assertFalse($baseUrl->hasScheme());
		self::assertSame('', $baseUrl->getHost());
		self::assertSame('', $baseUrl->getPathPrefix());

		$this->expectException(BaseUrlConfigurationException::class);
		$this->expectExceptionMessageMatches('/no base URL is configured/');

		$baseUrl->toNative();
	}

	/**
	 * Test that a bare host uses the configured default scheme.
	 */
	#[Test]
	public function testBareHostUsesDefaultScheme(): void
	{
		$baseUrl = Base::fromConfig(new Config([
			'baseUrl'           => 'example.com',
			'defaultUrlScheme'  => 'http',
		]));

		self::assertSame('example.com', $baseUrl->getHost());
		self::assertTrue($baseUrl->hasScheme());
		self::assertSame('http', $baseUrl->getScheme());
		self::assertSame('http://example.com', $baseUrl->toNative('http'));
	}

	/**
	 * Test that a protocol-relative base URL still resolves to the default scheme.
	 */
	#[Test]
	public function testProtocolRelativeBaseUrlUsesDefaultScheme(): void
	{
		$baseUrl = Base::fromConfig(new Config([
			'baseUrl'          => '//example.com',
			'defaultUrlScheme' => 'http',
		]));

		self::assertSame('example.com', $baseUrl->getHost());
		self::assertTrue($baseUrl->hasScheme());
		self::assertSame('http', $baseUrl->getScheme());
		self::assertSame('http://example.com', $baseUrl->toNative());
	}

	/**
	 * Test that an invalid base URL throws a configuration exception.
	 */
	#[Test]
	public function testInvalidBaseUrlThrowsConfigurationException(): void
	{
		$this->expectException(BaseUrlConfigurationException::class);

		Base::fromConfig(new Config(['baseUrl' => 'http://']));
	}

	/**
	 * Test that an invalid base URL exception has a translation payload.
	 */
	#[Test]
	public function testInvalidBaseUrlHasTranslation(): void
	{
		try {
			Base::fromConfig(new Config(['baseUrl' => 'http://']));
			self::fail('Expected a BaseUrlConfigurationException to be thrown.');
		} catch (BaseUrlConfigurationException $exception) {
			self::assertSame('base.configuration', $exception->translation->group);
			self::assertSame('invalid_base_url', $exception->translation->key);
		}
	}

	/**
	 * Test parsing a full URL with scheme, host, port and path prefix.
	 */
	#[Test]
	public function testFullUrlWithSchemeHostPortAndPath(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => 'https://example.com:8080/blog']));

		self::assertSame('https', $baseUrl->getScheme());
		self::assertSame('example.com', $baseUrl->getHost());
		self::assertSame('/blog', $baseUrl->getPathPrefix());
		self::assertSame('https://example.com:8080/blog', $baseUrl->toNative());
	}

	/**
	 * Test that a port is formatted into the native URL.
	 */
	#[Test]
	public function testPortIsFormattedIntoNativeUrl(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => 'http://example.com:8080']));

		self::assertSame('http://example.com:8080', $baseUrl->toNative());
	}

	/**
	 * Test that an explicit scheme overrides the stored scheme when generating a URL.
	 */
	#[Test]
	public function testExplicitSchemeOverridesStoredScheme(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => 'http://example.com']));

		self::assertSame('http', $baseUrl->getScheme());
		self::assertSame('https://example.com', $baseUrl->toNative('https'));
	}

	/**
	 * Test that an empty effective scheme yields a protocol-relative URL.
	 */
	#[Test]
	public function testEmptySchemeYieldsNetworkPath(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => 'https://example.com:8080/blog']));

		self::assertSame('//example.com:8080/blog', $baseUrl->toNative(''));
	}

	/**
	 * Test that the origin drops the path prefix but keeps the authority.
	 *
	 * This is the whole reason the method exists: a caller holding a path that
	 * already contains the prefix — one taken from the incoming request, rather
	 * than one generated from a route — must be able to prepend an authority
	 * without the prefix arriving twice.
	 */
	#[Test]
	public function testOriginDropsThePathPrefix(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => 'https://example.com:8080/blog']));

		self::assertSame('https://example.com:8080/blog', $baseUrl->toNative());
		self::assertSame('https://example.com:8080', $baseUrl->toOrigin());
	}

	/**
	 * Test that an origin with no configured prefix is identical to the native value.
	 */
	#[Test]
	public function testOriginWithoutPrefixMatchesNative(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => 'https://example.com']));

		self::assertSame('https://example.com', $baseUrl->toOrigin());
	}

	/**
	 * Test that an origin honours an overriding scheme, and yields a network path
	 * for an empty one, exactly as the native value does.
	 */
	#[Test]
	public function testOriginHonoursSchemeOverride(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => 'https://example.com/blog']));

		self::assertSame('http://example.com', $baseUrl->toOrigin('http'));
		self::assertSame('//example.com', $baseUrl->toOrigin(''));
	}

	/**
	 * Test that an origin cannot be rendered without a configured base URL.
	 */
	#[Test]
	public function testOriginRequiresConfiguredBaseUrl(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => '']));

		$this->expectException(BaseUrlConfigurationException::class);

		$baseUrl->toOrigin();
	}

	/**
	 * Test that a scheme may be given as an enum rather than a string.
	 */
	#[Test]
	public function testSchemeMayBeGivenAsAnEnum(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => 'https://example.com/blog']));

		self::assertSame('http://example.com/blog', $baseUrl->toNative(Scheme::Http));
		self::assertSame('https://example.com', $baseUrl->toOrigin(Scheme::Https));
	}

	/**
	 * Test that an enum scheme and its native string render identically.
	 *
	 * The string form is kept for callers outside this package, so the two spellings
	 * must not be able to drift apart.
	 */
	#[Test]
	public function testAnEnumSchemeMatchesItsNativeString(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => 'https://example.com']));

		self::assertSame($baseUrl->toNative('http'), $baseUrl->toNative(Scheme::Http));
		self::assertSame($baseUrl->toOrigin('http'), $baseUrl->toOrigin(Scheme::Http));
	}

	/**
	 * Test that a scheme this application does not model is still accepted.
	 *
	 * The enum covers what an installation is configured to serve, not every scheme
	 * in existence. A caller holding some other scheme must still be able to render
	 * it rather than being refused.
	 */
	#[Test]
	public function testAnUnmodelledSchemeIsStillAccepted(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => 'https://example.com']));

		self::assertSame('ftp://example.com', $baseUrl->toNative('ftp'));
	}

	/**
	 * Test that a scheme written into the base URL is kept verbatim when unrecognised.
	 *
	 * Rewriting it to the default would make a misconfiguration render as a working
	 * URL on the wrong protocol, which is far harder to notice than the wrong one.
	 */
	#[Test]
	public function testAnUnmodelledConfiguredSchemeIsKept(): void
	{
		$baseUrl = Base::fromConfig(new Config(['baseUrl' => 'ftp://example.com']));

		self::assertSame('ftp', $baseUrl->getScheme());
		self::assertSame('ftp://example.com', $baseUrl->toNative());
	}

	/**
	 * Test that a scheme in the base URL outranks the standalone default.
	 */
	#[Test]
	public function testTheConfiguredBaseUrlSchemeOutranksTheDefault(): void
	{
		$baseUrl = Base::fromConfig(
			new Config(['baseUrl' => 'http://example.com', 'defaultUrlScheme' => 'https'])
		);

		self::assertSame(Scheme::Http->value, $baseUrl->getScheme());
		self::assertSame('http://example.com', $baseUrl->toNative());
	}

	/**
	 * Test that the standalone default stands in for a base URL given as a bare host.
	 */
	#[Test]
	public function testTheDefaultStandsInForASchemelessBaseUrl(): void
	{
		$baseUrl = Base::fromConfig(
			new Config(['baseUrl' => 'example.com', 'defaultUrlScheme' => 'http'])
		);

		self::assertSame('http', $baseUrl->getScheme());
		self::assertSame('http://example.com', $baseUrl->toNative());
	}

	/**
	 * Test that a misspelt default is corrected rather than rendered.
	 */
	#[Test]
	public function testAMisspeltDefaultIsCorrected(): void
	{
		$baseUrl = Base::fromConfig(
			new Config(['baseUrl' => 'example.com', 'defaultUrlScheme' => 'htttps'])
		);

		self::assertSame(Scheme::Https->value, $baseUrl->getScheme());
		self::assertSame('https://example.com', $baseUrl->toNative());
	}
}
