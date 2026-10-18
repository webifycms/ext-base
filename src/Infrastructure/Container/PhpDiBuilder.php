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

use DI\{Container, ContainerBuilder};
use Psr\Container\ContainerInterface;
use Throwable;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Container\{BootstrapServiceProviderInterface, ContainerBuilderInterface, ServiceProviderInterface};
use Webify\Base\Infrastructure\Contract\Extension\{ExtensionInterface, ExtensionRegistryInterface};
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\ContainerException;
use Webify\Base\Infrastructure\Service\{Application, ThemeLoader};
use Webify\Base\Infrastructure\Service\Extension\ExtensionRegistry;
use Webify\Base\Infrastructure\Service\Theme\ThemeResolver;
use Webify\Base\Infrastructure\Theme\ThemeFactory;

use function is_string;

/**
 * Builds the container that holds every service the application uses.
 */
final class PhpDiContainerBuilder implements ContainerBuilderInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function build(Application $app): ContainerInterface
	{
		$builder = new ContainerBuilder();

		$builder->useAutowiring(true);

		if ($app->getEnvironment()->isProduction()) {
			$builder->enableCompilation($app->getConfig()->cachePath);
			$builder->writeProxiesToFile(true, $app->getConfig()->cachePath);
		}

		// The settings and the environment are added first, so a provider can
		// read them while its own definitions are being collected.
		$builder->addDefinitions([ConfigInterface::class => $app->getConfig()]);
		$builder->addDefinitions([Environment::class => $app->getEnvironment()]);
		$this->addDefinitionsFromConfig($app, $builder);
		$this->addExtensionDefinitions($app, $builder);

		// Load the configured themes
		new ThemeLoader(new ThemeResolver($app->getConfig(), new ThemeFactory($app->getConfig())))
			->load($app, $builder)
		;

		try {
			return $builder->build();
		} catch (Throwable $exception) {
			throw ContainerException::buildFailed($exception);
		}
	}

	/**
	 * Adds the definitions of the configured providers.
	 *
	 * @param ContainerBuilder<Container> $builder
	 */
	private function addDefinitionsFromConfig(Application $app, ContainerBuilder $builder): void
	{
		/** @var array<string> $providerList */
		$providerList = $app->getConfig()->get('providers', []);

		foreach ($providerList as $provider) {
			/** @var BootstrapServiceProviderInterface|ServiceProviderInterface $provider */
			$provider = new $provider();

			$app->registerProvider($provider);

			if ($provider instanceof ServiceProviderInterface) {
				$builder->addDefinitions($provider->getDefinitions());
			}
		}
	}

	/**
	 * Adds the definitions of every configured extension and its providers, and
	 * makes the extensions available as places to look for templates.
	 *
	 * @param ContainerBuilder<Container> $builder
	 */
	private function addExtensionDefinitions(Application $app, ContainerBuilder $builder): void
	{
		/** @var array<string> $extensionList */
		$extensionList = $app->getConfig()->get('extensions', []);

		/** @var list<ExtensionInterface> $extensions */
		$extensions = [];

		foreach ($extensionList as $extension) {
			if (is_string($extension)) {
				$extension = new $extension();
			}

			if (!$extension instanceof ExtensionInterface) {
				continue;
			}

			$extensions[] = $extension;

			$builder->addDefinitions([$extension::class => $extension]);

			foreach ($extension->getProviders() as $provider) {
				$app->registerProvider($provider);

				if ($provider instanceof ServiceProviderInterface) {
					$builder->addDefinitions($provider->getDefinitions());
				}
			}
		}

		// The extensions are kept in the order they were configured, because
		// that order decides which one wins when two ship a file with the same
		// name.
		$builder->addDefinitions([
			ExtensionRegistryInterface::class => new ExtensionRegistry($extensions),
		]);
	}
}
