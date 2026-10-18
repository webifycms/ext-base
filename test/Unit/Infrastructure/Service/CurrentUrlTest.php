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

use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Webify\Base\Infrastructure\Contract\UrlType;
use Webify\Base\Infrastructure\Exception\CurrentUrlUnavailableException;
use Webify\Base\Infrastructure\Service\{BaseUrl, Config, CurrentRequest, CurrentUrl};

/**
 * CurrentUrlTest tests the functionality of the CurrentUrl service.
 *
 * @internal
 */
#[CoversClass(CurrentUrl::class)]
#[CoversMethod(CurrentUrl::class, 'current')]
#[CoversMethod(CurrentUrl::class, 'previous')]
#[UsesClass(CurrentRequest::class)]
#[UsesClass(BaseUrl::class)]
#[UsesClass(Config::class)]
#[UsesClass(Psr17Factory::class)]
#[UsesClass(CurrentUrlUnavailableException::class)]
final class CurrentUrlTest extends TestCase
{
	/**
	 * The factory used to build requests and parse referer headers.
	 */
	private Psr17Factory $factory;

	/**
	 * The request holder the service reads from.
	 */
	private CurrentRequest $currentRequest;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->factory        = new Psr17Factory();
		$this->currentRequest = new CurrentRequest();
	}

	/**
	 * Test that the current URL is the path of the request being handled.
	 */
	#[Test]
	public function testCurrentIsTheRequestPath(): void
	{
		$this->currentRequest->set($this->request('https://example.com/blog/my-post'));

		self::assertSame('/blog/my-post', $this->service()->current());
	}

	/**
	 * Test that an empty path is reported as the root rather than an empty string.
	 */
	#[Test]
	public function testCurrentNormalisesAnEmptyPathToRoot(): void
	{
		$this->currentRequest->set($this->request('https://example.com'));

		self::assertSame('/', $this->service()->current());
	}

	/**
	 * Test that the query string is kept by default and can be dropped.
	 */
	#[Test]
	public function testCurrentKeepsTheQueryUnlessAskedNotTo(): void
	{
		$this->currentRequest->set($this->request('https://example.com/blog?page=2&sort=asc'));

		self::assertSame('/blog?page=2&sort=asc', $this->service()->current());
		self::assertSame('/blog', $this->service()->current(withQuery: false));
	}

	/**
	 * Test that a query-only URL still yields a rooted path.
	 */
	#[Test]
	public function testCurrentKeepsTheQueryOnAnEmptyPath(): void
	{
		$this->currentRequest->set($this->request('https://example.com?page=2'));

		self::assertSame('/?page=2', $this->service()->current());
	}

	/**
	 * Test that an absolute current URL is built from the base URL's origin.
	 *
	 * The path arrived from the client already carrying the subdirectory the
	 * application is mounted under, so prepending the base URL in full would repeat
	 * it — which is what this asserts against.
	 */
	#[Test]
	public function testAbsoluteCurrentDoesNotRepeatThePathPrefix(): void
	{
		$this->currentRequest->set($this->request('https://example.com/cms/blog/my-post'));

		$service = $this->service(BaseUrl::fromConfig(new Config(['baseUrl' => 'https://example.com/cms'])));

		self::assertSame('https://example.com/cms/blog/my-post', $service->current(UrlType::Absolute));
	}

	/**
	 * Test that a network-path current URL drops the scheme.
	 */
	#[Test]
	public function testNetworkPathCurrentDropsTheScheme(): void
	{
		$this->currentRequest->set($this->request('https://example.com/cms/blog'));

		$service = $this->service(BaseUrl::fromConfig(new Config(['baseUrl' => 'https://example.com/cms'])));

		self::assertSame('//example.com/cms/blog', $service->current(UrlType::NetworkPath));
	}

	/**
	 * Test that a base URL configured without a scheme falls back to its own default.
	 *
	 * The service used to hold a `'https'` default of its own for this. It no longer
	 * has one: the base URL resolves the scheme once, at boot, and the service renders
	 * what it is given. A schemeless base URL with an unconfigured default is https.
	 */
	#[Test]
	public function testAbsoluteCurrentUsesTheBaseUrlDefaultSchemeWhenBaseHasNone(): void
	{
		$this->currentRequest->set($this->request('http://example.com/blog'));

		$service = $this->service(BaseUrl::fromConfig(new Config(['baseUrl' => 'example.com'])));

		self::assertSame('https://example.com/blog', $service->current(UrlType::Absolute));
	}

	/**
	 * Test that a schemeless base URL honours a non-https configured default.
	 *
	 * A service-local default could not be told about the config; this is what the
	 * scheme is now decided by, so a plain-HTTP install stays plain HTTP.
	 */
	#[Test]
	public function testAbsoluteCurrentUsesTheConfiguredSchemeRatherThanAssumingHttps(): void
	{
		$this->currentRequest->set($this->request('http://example.com/blog'));

		$service = $this->service(
			BaseUrl::fromConfig(new Config(['baseUrl' => 'example.com', 'defaultUrlScheme' => 'http']))
		);

		self::assertSame('http://example.com/blog', $service->current(UrlType::Absolute));
	}

	/**
	 * Test that asking for the current URL with no request in flight throws.
	 *
	 * This is the console and the queue worker. Returning something plausible would
	 * mean a mailer renders a link to whichever URL an earlier job happened to visit.
	 */
	#[Test]
	public function testCurrentWithoutARequestThrows(): void
	{
		$this->expectException(CurrentUrlUnavailableException::class);

		$this->service()->current();
	}

	/**
	 * Test that the current URL refusal explains itself.
	 */
	#[Test]
	public function testCurrentRefusalCarriesATranslation(): void
	{
		try {
			$this->service()->current();
			self::fail('Expected a CurrentUrlUnavailableException to be thrown.');
		} catch (CurrentUrlUnavailableException $exception) {
			self::assertSame('base.url', $exception->translation->group);
			self::assertSame('current_url_unavailable', $exception->translation->key);
		}
	}

	/**
	 * Test that a same-origin referer is returned as a path.
	 */
	#[Test]
	public function testPreviousIsASameOriginReferer(): void
	{
		$this->currentRequest->set(
			$this->request('https://example.com/blog/my-post')
				->withHeader('Referer', 'https://example.com/blog?page=2')
		);

		self::assertSame('/blog?page=2', $this->service()->previous());
	}

	/**
	 * Test that a referer naming another host is dropped.
	 *
	 * The header is chosen by the sender, so returning this would hand any caller
	 * redirecting to it a way off-site.
	 */
	#[Test]
	public function testPreviousDropsACrossOriginReferer(): void
	{
		$this->currentRequest->set(
			$this->request('https://example.com/blog')
				->withHeader('Referer', 'https://evil.test/phish')
		);

		self::assertNull($this->service()->previous());
	}

	/**
	 * Test that a referer differing only by scheme is dropped.
	 */
	#[Test]
	public function testPreviousDropsASchemeDowngrade(): void
	{
		$this->currentRequest->set(
			$this->request('https://example.com/blog')
				->withHeader('Referer', 'http://example.com/blog')
		);

		self::assertNull($this->service()->previous());
	}

	/**
	 * Test that a referer on a different port is dropped.
	 */
	#[Test]
	public function testPreviousDropsADifferentPort(): void
	{
		$this->currentRequest->set(
			$this->request('https://example.com/blog')
				->withHeader('Referer', 'https://example.com:8443/blog')
		);

		self::assertNull($this->service()->previous());
	}

	/**
	 * Test that an implicit and an explicit default port are the same origin.
	 */
	#[Test]
	public function testPreviousAcceptsAnImplicitDefaultPort(): void
	{
		$this->currentRequest->set(
			$this->request('https://example.com:443/blog')
				->withHeader('Referer', 'https://example.com/blog')
		);

		self::assertSame('/blog', $this->service()->previous());
	}

	/**
	 * Test that a referer is honoured regardless of the host's letter case.
	 */
	#[Test]
	public function testPreviousIgnoresHostCase(): void
	{
		$this->currentRequest->set(
			$this->request('https://Example.com/blog')
				->withHeader('Referer', 'https://example.COM/blog')
		);

		self::assertSame('/blog', $this->service()->previous());
	}

	/**
	 * Test that an absent referer is an ordinary outcome rather than a failure.
	 */
	#[Test]
	public function testPreviousIsNullWithoutAReferer(): void
	{
		$this->currentRequest->set($this->request('https://example.com/blog'));

		self::assertNull($this->service()->previous());
	}

	/**
	 * Test that an empty referer header is treated as absent.
	 */
	#[Test]
	public function testPreviousIsNullForAnEmptyRefererHeader(): void
	{
		$this->currentRequest->set($this->request('https://example.com/blog')->withHeader('Referer', ''));

		self::assertNull($this->service()->previous());
	}

	/**
	 * Test that an unparseable referer is swallowed rather than raised.
	 */
	#[Test]
	public function testPreviousIsNullForAMalformedReferer(): void
	{
		$this->currentRequest->set(
			$this->request('https://example.com/blog')->withHeader('Referer', 'http://:80')
		);

		self::assertNull($this->service()->previous());
	}

	/**
	 * Test that two unmodelled schemes are told apart rather than treated as one.
	 *
	 * This is the reason `UrlScheme` covers only what an installation is configured to
	 * serve. Resolving each scheme onto that enum would collapse every unrecognised
	 * scheme to the same value, so a referer on one unknown scheme would compare equal
	 * to a request on a *different* unknown scheme and be accepted as same-origin —
	 * which is the off-site redirect this check exists to prevent.
	 */
	#[Test]
	public function testPreviousDropsARefererOnADifferentUnmodelledScheme(): void
	{
		$this->currentRequest->set(
			$this->request('ftp://example.com/blog')->withHeader('Referer', 'gopher://example.com/secret')
		);

		self::assertNull($this->service()->previous());
	}

	/**
	 * Test that an unmodelled scheme on both sides is still honoured.
	 *
	 * The counterpart to the test above: matching unknown schemes must keep working,
	 * or the check would just be refusing every scheme it does not recognise.
	 */
	#[Test]
	public function testPreviousAcceptsAMatchingUnmodelledScheme(): void
	{
		$this->currentRequest->set(
			$this->request('ftp://example.com/blog')->withHeader('Referer', 'ftp://example.com/welcome')
		);

		self::assertSame('/welcome', $this->service()->previous());
	}

	/**
	 * Test that previous is null with no request in flight, rather than throwing.
	 */
	#[Test]
	public function testPreviousIsNullWithoutARequest(): void
	{
		self::assertNull($this->service()->previous());
	}

	/**
	 * Test that an absolute previous URL is still built from the origin.
	 */
	#[Test]
	public function testAbsolutePreviousUsesTheOrigin(): void
	{
		$this->currentRequest->set(
			$this->request('https://example.com/cms/blog')
				->withHeader('Referer', 'https://example.com/cms/blog?page=2')
		);

		$service = $this->service(BaseUrl::fromConfig(new Config(['baseUrl' => 'https://example.com/cms'])));

		self::assertSame('https://example.com/cms/blog?page=2', $service->previous(UrlType::Absolute));
	}

	/**
	 * Test that a referer carrying credentials still yields only its path.
	 */
	#[Test]
	public function testPreviousReturnsOnlyThePathFromAReferer(): void
	{
		$this->currentRequest->set(
			$this->request('https://example.com/blog')
				->withHeader('Referer', 'https://user:secret@example.com/blog')
		);

		self::assertSame('/blog', $this->service()->previous());
	}

	/**
	 * The service under test, wired to the current request holder.
	 */
	private function service(?BaseUrl $baseUrl = null): CurrentUrl
	{
		return new CurrentUrl(
			$this->currentRequest,
			$baseUrl ?? BaseUrl::fromConfig(new Config(['baseUrl' => 'https://example.com'])),
			$this->factory
		);
	}

	/**
	 * Builds a request for the given absolute URL.
	 */
	private function request(string $url): ServerRequestInterface
	{
		return $this->factory->createServerRequest('GET', $url);
	}
}
