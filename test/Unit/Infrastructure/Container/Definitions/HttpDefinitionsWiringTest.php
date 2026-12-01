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

namespace Webify\Base\Test\Unit\Infrastructure\Container\Definitions;

use DI\ContainerBuilder;
use League\Route\Cache\{FileCache, Router as CachedRouter};
use League\Route\Router;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Container\Definitions\HttpDefinitions;
use Webify\Base\Infrastructure\Contract\Http\{CurrentRequestInterface, CurrentRequestWriterInterface};
use Webify\Base\Infrastructure\Contract\Routing\RouterInterface;
use Webify\Base\Infrastructure\Contract\Url\{CurrentInterface, Type};
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Presentation\Http\Middleware\CaptureCurrentRequest;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Service\Http\CurrentRequest;
use Webify\Base\Infrastructure\Service\Routing\LeagueRouter;
use Webify\Base\Infrastructure\Service\Url\{Base, Current};

use function array_diff;
use function is_array;
use function scandir;

/**
 * HttpDefinitionsWiringTest tests that the current-URL services are wired to the request.
 *
 * The unit tests beside these prove what the service does with a request it has been
 * handed. This one covers the seam those tests deliberately skip: that the router
 * really does run the capture middleware, that the holder is one shared instance
 * behind both of its interfaces, and that a service resolved from the container
 * therefore sees the request in flight.
 *
 * @internal
 */
#[CoversClass(HttpDefinitions::class)]
#[UsesClass(Base::class)]
#[UsesClass(Config::class)]
#[UsesClass(CurrentRequest::class)]
#[UsesClass(Current::class)]
#[UsesClass(CaptureCurrentRequest::class)]
#[UsesClass(Environment::class)]
#[UsesClass(Psr17Factory::class)]
#[UsesClass(Response::class)]
#[UsesClass(Router::class)]
#[UsesClass(LeagueRouter::class)]
#[UsesClass(CachedRouter::class)]
#[UsesClass(FileCache::class)]
final class HttpDefinitionsWiringTest extends TestCase
{
	/**
	 * Temporary runtime path for testing.
	 */
	private string $tempRuntimePath;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->tempRuntimePath = sys_get_temp_dir() . '/webify_wiring_' . uniqid();

		mkdir($this->tempRuntimePath . '/cache', 0o755, true);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->tempRuntimePath);
	}

	/**
	 * Test that the request is captured for real when the router dispatches.
	 *
	 * This is the assertion the unit tests cannot make. Everything else follows from
	 * it: a `UrlCurrentInterface` resolved from the container reads a holder that only
	 * the middleware writes, so if the middleware never ran, `current()` would throw
	 * in production while passing every unit test.
	 */
	#[Test]
	public function testDispatchingCapturesTheRequestForTheUrlService(): void
	{
		$container  = $this->createContainer();
		$router     = $this->router($container);
		$currentUrl = $this->currentUrl($container);

		// Observed from inside the route handler, i.e. after the middleware has run.
		$seen = null;

		$router->map(
			'GET',
			'/blog/{slug}',
			static function () use (&$seen, $currentUrl): ResponseInterface {
				$seen = $currentUrl->current();

				return new Response();
			}
		);

		$factory = new Psr17Factory();
		$router->dispatch($factory->createServerRequest('GET', 'https://example.com/blog/hello'));

		self::assertSame('/blog/hello', $seen);
	}

	/**
	 * Test that an absolute current URL read during dispatch carries no doubled prefix.
	 *
	 * The end-to-end form of the prefix trap: the request path arrives already
	 * carrying the subdirectory, and the configured base URL carries one too, so a
	 * service that prepended the base URL wholesale would emit `/cms/cms/blog`.
	 *
	 * The route is registered under the prefixed path because the router matches the
	 * request path as it stands.
	 */
	#[Test]
	public function testDispatchingBuildsAnAbsoluteUrlWithoutRepeatingThePrefix(): void
	{
		$container  = $this->createContainer(['baseUrl' => 'https://example.com/cms']);
		$router     = $this->router($container);
		$currentUrl = $this->currentUrl($container);

		$seen = null;

		$router->map(
			'GET',
			'/cms/blog',
			static function () use (&$seen, $currentUrl): ResponseInterface {
				$seen = $currentUrl->current(Type::Absolute);

				return new Response();
			}
		);

		$factory = new Psr17Factory();
		$router->dispatch($factory->createServerRequest('GET', 'https://example.com/cms/blog'));

		self::assertSame('https://example.com/cms/blog', $seen);
	}

	/**
	 * Test that the holder and its interface are the same shared instance.
	 *
	 * Two instances would look fine until a writer and a reader disagreed, which is
	 * exactly the bug the middleware exists to prevent.
	 */
	#[Test]
	public function testTheHolderIsSharedAcrossBothInterfaces(): void
	{
		$container = $this->createContainer();

		self::assertSame(
			$container->get(CurrentRequestWriterInterface::class),
			$container->get(CurrentRequestInterface::class)
		);
	}

	/**
	 * Test that a referer read during dispatch is honoured for this origin.
	 */
	#[Test]
	public function testDispatchingReadsTheRefererOfTheRequestInFlight(): void
	{
		$container  = $this->createContainer();
		$router     = $this->router($container);
		$currentUrl = $this->currentUrl($container);

		$seen = null;

		$router->map(
			'GET',
			'/blog',
			static function () use (&$seen, $currentUrl): ResponseInterface {
				$seen = $currentUrl->previous();

				return new Response();
			}
		);

		$factory = new Psr17Factory();
		$request = $factory->createServerRequest('GET', 'https://example.com/blog')
			->withHeader('Referer', 'https://example.com/welcome')
		;

		$router->dispatch($request);

		self::assertSame('/welcome', $seen);
	}

	/**
	 * Test that a cross-origin referer is still dropped when read during dispatch.
	 *
	 * The guard belongs to the service, not to the caller, so it has to hold on the
	 * real request path as well as in isolation.
	 */
	#[Test]
	public function testDispatchingDropsACrossOriginReferer(): void
	{
		$container  = $this->createContainer();
		$router     = $this->router($container);
		$currentUrl = $this->currentUrl($container);

		$seen = 'unset';

		$router->map(
			'GET',
			'/blog',
			static function () use (&$seen, $currentUrl): ResponseInterface {
				$seen = $currentUrl->previous();

				return new Response();
			}
		);

		$factory = new Psr17Factory();
		$request = $factory->createServerRequest('GET', 'https://example.com/blog')
			->withHeader('Referer', 'https://evil.test/phish')
		;

		$router->dispatch($request);

		self::assertNull($seen);
	}

	/**
	 * Production routes through the cached router and writes the cache file.
	 */
	#[Test]
	public function testProductionWrapsTheRouterInTheCache(): void
	{
		$container = $this->createContainer([], 'production');
		$router    = $container->get(RouterInterface::class);

		self::assertInstanceOf(LeagueRouter::class, $router);

		$this->router($container)->get('/cached', static fn (): ResponseInterface => new Response());

		// The cached router replaces the file on the first dispatch. A stale
		// value makes it take the same read-and-replace path as a real deploy.
		$cacheFile = $this->tempRuntimePath . '/cache/routes.cache';

		file_put_contents($cacheFile, 'stale');

		$response = $router->dispatch(
			new Psr17Factory()->createServerRequest('GET', 'https://example.com/cached')
		);

		self::assertSame(200, $response->getStatusCode());
		self::assertFileExists($cacheFile);
		self::assertStringContainsString('signature', (string) file_get_contents($cacheFile));
	}

	/**
	 * Development routes directly, so no route cache is written.
	 */
	#[Test]
	public function testDevelopmentWritesNoRouteCache(): void
	{
		$container = $this->createContainer();
		$router    = $container->get(RouterInterface::class);

		self::assertInstanceOf(RouterInterface::class, $router);

		$this->router($container)->get('/live', static fn (): ResponseInterface => new Response());

		$router->dispatch(new Psr17Factory()->createServerRequest('GET', 'https://example.com/live'));

		self::assertFileDoesNotExist($this->tempRuntimePath . '/cache/routes.cache');
	}

	/**
	 * Resolve the shared league router the definitions register.
	 */
	private function router(ContainerInterface $container): Router
	{
		$router = $container->get(Router::class);

		self::assertInstanceOf(Router::class, $router);

		return $router;
	}

	/**
	 * Resolve the current-URL service the definitions register.
	 *
	 * Resolved before dispatch rather than inside the route handler on purpose:
	 * the handler reads the holder the capture middleware wrote to, and that
	 * read is what the test is about — not when the service was resolved.
	 */
	private function currentUrl(ContainerInterface $container): CurrentInterface
	{
		$currentUrl = $container->get(CurrentInterface::class);

		self::assertInstanceOf(CurrentInterface::class, $currentUrl);

		return $currentUrl;
	}

	/**
	 * Build a container carrying the HTTP definitions.
	 *
	 * @param array<string, mixed> $extraConfig
	 */
	private function createContainer(array $extraConfig = [], string $environment = 'development'): ContainerInterface
	{
		$config = new Config(array_merge([
			'basePath'    => '/app',
			'runtimePath' => $this->tempRuntimePath,
			'configPath'  => '/app/config',
			'baseUrl'     => 'https://example.com',
			'themes'      => ['default' => __DIR__ . '/Example/theme'],
		], $extraConfig));

		$envConfig = self::createStub(ConfigInterface::class);
		$envConfig->method('has')->willReturn(true);
		$envConfig->method('get')->willReturnCallback(
			static fn (string $key, mixed $default = null): mixed => match ($key) {
				'environment' => $environment,
				'debug'       => false,
				default       => $default,
			}
		);

		$builder = new ContainerBuilder();
		$builder->useAutowiring(true);
		$builder->addDefinitions([ConfigInterface::class => $config]);
		$builder->addDefinitions([Environment::class => Environment::prepare($envConfig)]);
		$builder->addDefinitions(HttpDefinitions::getDefinitions());

		return $builder->build();
	}

	/**
	 * Recursively remove a directory and its contents.
	 */
	private function removeDirectory(string $path): void
	{
		if (!is_dir($path)) {
			return;
		}

		$entries = scandir($path);
		$items   = is_array($entries) ? $entries : [];

		foreach (array_diff($items, ['.', '..']) as $item) {
			$itemPath = $path . '/' . $item;

			if (is_dir($itemPath)) {
				$this->removeDirectory($itemPath);
			} else {
				unlink($itemPath);
			}
		}

		rmdir($path);
	}
}
