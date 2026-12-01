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

namespace Webify\Base\Infrastructure\Container;

use DI\ContainerBuilder;
use Psr\Container\ContainerInterface;
use Throwable;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Container\BuilderInterface;
use Webify\Base\Infrastructure\Contract\Extension\ExtensionRegistryInterface;
use Webify\Base\Infrastructure\Contract\Theme\{
	ResolverInterface as ThemeResolverInterface,
	ThemeInterface,
};
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\ContainerException;
use Webify\Base\Infrastructure\Service\Application;
use Webify\Base\Infrastructure\Service\Extension\ExtensionRegistry;

/**
 * Builds the container that holds every service the application uses.
 */
final class PhpDiBuilder implements BuilderInterface
{
	/**
	 * The file PHP-DI writes the compiled container to, inside the cache folder.
	 */
	public const string COMPILED_CONTAINER = 'CompiledContainer.php';

	/**
	 * {@inheritDoc}
	 */
	public function build(Application $app): ContainerInterface
	{
		$builder = new ContainerBuilder();

		$builder->useAutowiring(true);
		$builder->writeProxiesToFile(false);

		if ($app->getEnvironment()->isProduction()) {
			$builder->enableCompilation($app->getConfig()->cachePath);
			$builder->writeProxiesToFile(true, $app->getConfig()->cachePath);
		}

		// The settings and the environment are added first, so a provider can
		// read them while its own definitions are being collected.
		$builder->addDefinitions(
			[
				ConfigInterface::class => $app->getConfig(),
				Environment::class     => $app->getEnvironment(),
			]
		);

		// Add definitions from the service providers
		foreach ($app->getProviders() as $provider) {
			$builder->addDefinitions($provider->getDefinitions());
		}

		$builder->addDefinitions([
			ExtensionRegistryInterface::class => new ExtensionRegistry($app->getExtensions()),
			ThemeResolverInterface::class     => $app->getThemeResolver(),
			ThemeInterface::class             => $app->getThemeResolver()->active(),
		]);

		try {
			return $builder->build();
		} catch (Throwable $exception) {
			throw ContainerException::buildFailed($exception);
		}
	}
}
