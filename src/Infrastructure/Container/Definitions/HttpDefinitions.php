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

namespace Webify\Base\Infrastructure\Container\Definitions;

use Laminas\HttpHandlerRunner\Emitter\{EmitterInterface, SapiEmitter};
use League\Route\Cache\{FileCache, Router as CachedRouter};
use League\Route\Router;
use League\Route\Strategy\ApplicationStrategy;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\{ServerRequestCreator, ServerRequestCreatorInterface};
use Psr\Container\ContainerInterface;
use Psr\Http\Message\{
	RequestFactoryInterface,
	ResponseFactoryInterface,
	ServerRequestFactoryInterface,
	StreamFactoryInterface,
	UploadedFileFactoryInterface,
	UriFactoryInterface,
};
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Contract\EscaperInterface;
use Webify\Base\Infrastructure\Contract\Container\DefinitionsInterface;
use Webify\Base\Infrastructure\Contract\Http\{CurrentRequestInterface, CurrentRequestWriterInterface};
use Webify\Base\Infrastructure\Contract\Kernel\HttpInterface;
use Webify\Base\Infrastructure\Contract\Routing\RouterInterface;
use Webify\Base\Infrastructure\Contract\Url\{
	BaseInterface as BaseUrlInterface,
	CurrentInterface as CurrentUrlInterface,
	GeneratorInterface as UrlGeneratorInterface,
};
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Helper\Escaper;
use Webify\Base\Infrastructure\Kernel\Http;
use Webify\Base\Infrastructure\Presentation\Http\Middleware\CaptureCurrentRequest;
use Webify\Base\Infrastructure\Service\Http\CurrentRequest;
use Webify\Base\Infrastructure\Service\Routing\LeagueRouter;
use Webify\Base\Infrastructure\Service\Url\{
	Base as BaseUrl,
	Current as CurrentUrl,
	Generator as UrlGenerator,
};

use function DI\{autowire, create, factory, get};

/**
 * The web definitions: the factories that build requests, responses and
 * streams, the router, the sender that writes the response out, and the entry
 * point that answers a web request.
 */
final class HttpDefinitions implements DefinitionsInterface
{
	/**
	 * How long the saved route match data is kept, in seconds. The routes
	 * themselves are compared on every request, so the limit only decides how
	 * often the file is rebuilt.
	 */
	public const int ROUTE_CACHE_TTL = 86_400;

	/**
	 * {@inheritDoc}
	 */
	public static function getDefinitions(): array
	{
		return [
			// The HTML escaper shared by every renderer and helper.
			EscaperInterface::class              => create(Escaper::class),
			// One class builds every kind of HTTP message, so all of these
			// names point at the same shared instance.
			Psr17Factory::class                  => create(Psr17Factory::class),
			RequestFactoryInterface::class       => get(Psr17Factory::class),
			ResponseFactoryInterface::class      => get(Psr17Factory::class),
			ServerRequestFactoryInterface::class => get(Psr17Factory::class),
			StreamFactoryInterface::class        => get(Psr17Factory::class),
			UriFactoryInterface::class           => get(Psr17Factory::class),
			UploadedFileFactoryInterface::class  => get(Psr17Factory::class),
			// The four arguments are listed by hand because they are all the
			// same class behind different names, and the container cannot
			// work that out on its own.
			ServerRequestCreatorInterface::class => create(ServerRequestCreator::class)
				->constructor(
					get(ServerRequestFactoryInterface::class),
					get(UriFactoryInterface::class),
					get(UploadedFileFactoryInterface::class),
					get(StreamFactoryInterface::class),
				),
			// The one router every part of the application shares. Routes and
			// middlewares are added while the application starts up; the request
			// handler, the URL generator and the router interface below all use
			// this one, so a route added through any of them is the same route.
			Router::class                        => factory(
				static function (ContainerInterface $container): Router {
					$strategy = new ApplicationStrategy();
					$router   = new Router();

					$strategy->setContainer($container);
					$router->setStrategy($strategy);
					// Put at the front, so the request is recorded before anything else
					// runs. It is looked up by name when it is first needed, because
					// the place it writes to is only created then.
					$router->lazyPrependMiddleware(CaptureCurrentRequest::class);

					return $router;
				}
			),
			// A thin wrapper around the router above; it holds no routes of its
			// own. Group prefixes are joined inside the wrapper, so a group inside
			// a group cannot put the same prefix on a path twice. The router is
			// asked for by its class name so it arrives typed.
			RouterInterface::class               => factory(
				static function (
					Router $router,
					Environment $environment,
					ConfigInterface $config
				): RouterInterface {
					// Only production pays for a cache file. The cached router asks
					// the closure below for its routes on the first request and
					// reuses the compiled match data until the routes change.
					if ($environment->isProduction()) {
						return new LeagueRouter(
							$router,
							new CachedRouter(
								static fn (): Router => $router,
								new FileCache(
									$config->cachePath . '/' . ConfigInterface::ROUTE_CACHE_FILE,
									HttpDefinitions::ROUTE_CACHE_TTL
								)
							)
						);
					}

					return new LeagueRouter($router);
				}
			),
			EmitterInterface::class              => create(SapiEmitter::class),
			HttpInterface::class                 => autowire(Http::class),
			// The site's base address, and the generator that builds addresses from it
			BaseUrlInterface::class              => factory(
				static fn (ConfigInterface $config) => BaseUrl::fromConfig($config)
			),
			UrlGeneratorInterface::class         => create(UrlGenerator::class)
				->constructor(
					get(RouterInterface::class),
					get(BaseUrlInterface::class)
				),
			// The request being handled, and the addresses derived from it. Both
			// of its interfaces point at the same shared instance. Only the
			// writer contract names the holder here, so the rest of the
			// application never gets hold of the class that can replace it.
			CurrentRequestWriterInterface::class => create(CurrentRequest::class),
			CurrentRequestInterface::class       => get(CurrentRequestWriterInterface::class),
			CurrentUrlInterface::class           => create(CurrentUrl::class)
				->constructor(
					get(CurrentRequestInterface::class),
					get(BaseUrlInterface::class),
					get(UriFactoryInterface::class)
				),
		];
	}
}
