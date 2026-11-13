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

namespace Webify\Base\Test\Unit\Infrastructure\Contract\Url;

use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Contract\Url\Scheme;

use function array_map;

/**
 * UrlSchemeTest tests the functionality of the UrlScheme enum.
 *
 * @internal
 */
#[CoversClass(Scheme::class)]
final class SchemeTest extends TestCase
{
	/**
	 * Test that a scheme maps to its native string value.
	 */
	#[Test]
	public function testTheNativeValueIsTheSchemeName(): void
	{
		self::assertSame('http', Scheme::Http->value);
		self::assertSame('https', Scheme::Https->value);
	}

	/**
	 * Test that a native string value resolves back to its case.
	 */
	#[Test]
	public function testResolvesFromItsNativeValue(): void
	{
		self::assertSame(Scheme::Http, Scheme::from('http'));
		self::assertSame(Scheme::Https, Scheme::from('https'));
	}

	/**
	 * Test that an unrecognised scheme does not resolve.
	 *
	 * There are hundreds of registered schemes, so this must miss rather than guess.
	 */
	#[Test]
	public function testAnUnrecognisedSchemeDoesNotResolve(): void
	{
		self::assertNull(Scheme::tryFrom('ftp'));
		self::assertNull(Scheme::tryFrom('htttps'));
	}

	/**
	 * Test that each scheme carries its default port.
	 */
	#[Test]
	public function testEachSchemeCarriesItsDefaultPort(): void
	{
		self::assertSame(80, Scheme::Http->defaultPort());
		self::assertSame(443, Scheme::Https->defaultPort());
	}

	/**
	 * Test that only HTTPS is reported as secure.
	 */
	#[Test]
	public function testOnlyHttpsIsSecure(): void
	{
		self::assertTrue(Scheme::Https->isSecure());
		self::assertFalse(Scheme::Http->isSecure());
	}

	/**
	 * Test that a configured scheme is read as-is.
	 */
	#[Test]
	public function testReadsAConfiguredScheme(): void
	{
		self::assertSame(Scheme::Http, Scheme::fromConfig('http'));
		self::assertSame(Scheme::Https, Scheme::fromConfig('https'));
	}

	/**
	 * Test that a configured scheme is matched without regard to case.
	 *
	 * Config is written by hand and an environment variable will happily arrive
	 * shouting; it should not select a different protocol.
	 */
	#[Test]
	public function testReadsAConfiguredSchemeRegardlessOfCase(): void
	{
		self::assertSame(Scheme::Http, Scheme::fromConfig('HTTP'));
		self::assertSame(Scheme::Https, Scheme::fromConfig('Https'));
	}

	/**
	 * Test that a misspelt or absent configured scheme falls back.
	 *
	 * A typo must not reach a rendered URL as `htttps://…`, which would resolve
	 * nowhere while looking plausible.
	 */
	#[Test]
	public function testFallsBackWhenTheConfiguredSchemeIsUnusable(): void
	{
		self::assertSame(Scheme::Https, Scheme::fromConfig('htttps'));
		self::assertSame(Scheme::Https, Scheme::fromConfig(''));
		self::assertSame(Scheme::Https, Scheme::fromConfig(null));
	}

	/**
	 * Test that a value that is not a string falls back.
	 *
	 * Config is not typed, so `false` or a nested array is a real possibility and must
	 * not become a `TypeError` during boot.
	 */
	#[Test]
	public function testFallsBackWhenTheConfiguredSchemeIsNotAString(): void
	{
		self::assertSame(Scheme::Https, Scheme::fromConfig(false));
		self::assertSame(Scheme::Https, Scheme::fromConfig(443));
		self::assertSame(Scheme::Https, Scheme::fromConfig(['http']));
	}

	/**
	 * Test that the fallback is the caller's to choose.
	 */
	#[Test]
	public function testTheFallbackIsTheCallersToChoose(): void
	{
		self::assertSame(Scheme::Http, Scheme::fromConfig('nonsense', Scheme::Http));
		self::assertSame(Scheme::Http, Scheme::fromConfig(null, Scheme::Http));
	}

	/**
	 * Test that every case carries a port and a security verdict.
	 *
	 * A case added later must not be able to fall through the port lookup, because
	 * that lookup decides whether two URIs count as the same origin.
	 */
	#[Test]
	public function testEveryCaseIsFullyDescribed(): void
	{
		$described = array_map(
			static fn (Scheme $scheme): array => [$scheme->value, $scheme->defaultPort(), $scheme->isSecure()],
			Scheme::cases()
		);

		self::assertContains(['http', 80, false], $described);
		self::assertContains(['https', 443, true], $described);
	}
}
