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

namespace Webify\Base\Infrastructure\Service;

use Psr\Container\ContainerInterface;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Bootstrap\BootstrapperInterface;
use Webify\Base\Infrastructure\Contract\Container\BuilderInterface;
use Webify\Base\Infrastructure\Contract\Kernel\{ConsoleKernelInterface, HttpKernelInterface};
use Webify\Base\Infrastructure\Contract\Provider\ServiceProviderInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\ApplicationException;

/**
 * The application itself: it holds the settings, the providers and the
 * container, and it starts the site.
 *
 * Usage:
 *
 * ```php
 * $app = new Application($config, $environment);
 *
 * $app->registerProviders(new ServiceProvider1(), new ServiceProvider2());
 * $app->bootstrap(new ContainerBuilder());
 * $app->run();
 * ```
 */
final class Application
{
	/**
	 * @var ContainerInterface the application container
	 */
	private ContainerInterface $container;

	/**
	 * @var list<BootstrapperInterface> the application bootstrappers
	 */
	private array $bootstrappers = [];

	/**
	 * @var list<ServiceProviderInterface> the application service providers
	 */
	private array $providers = [];

	/**
	 * @param ConfigInterface $config      the configuration instance
	 * @param Environment     $environment the environment instance
	 *
	 * @throws ApplicationException if basePath or runtimePath is not defined or runtimePath is not writable
	 */
	public function __construct(
		private readonly ConfigInterface $config,
		private readonly Environment $environment
	) {
		$basePath = $this->config->basePath;

		if ('' === $basePath) {
			throw ApplicationException::publicPathNotDefined();
		}

		$runtimePath = $this->config->runtimePath;

		if ('' === $runtimePath) {
			throw ApplicationException::runtimePathNotDefined();
		}

		if (!is_writable($runtimePath)) {
			throw ApplicationException::runtimePathIsNotWritable($runtimePath);
		}

		$this->createRuntimeDirectories();
	}

	/**
	 * Adds a bootstrapper.
	 */
	public function registerBootstrapper(BootstrapperInterface $bootstrapper): void
	{
		$this->bootstrappers[] = $bootstrapper;
	}

	/**
	 * Adds a provider of services, which has to happen before the application is started.
	 */
	public function registerProvider(ServiceProviderInterface $provider): void
	{
		$this->providers[] = $provider;
	}

	/**
	 * The container holding the application's services.
	 */
	public function getContainer(): ContainerInterface
	{
		return $this->container;
	}

	/**
	 * The providers of services the application knows about.
	 *
	 * @return list<ServiceProviderInterface>
	 */
	public function getProviders(): array
	{
		return $this->providers;
	}

	/**
	 * The application's settings.
	 */
	public function getConfig(): ConfigInterface
	{
		return $this->config;
	}

	/**
	 * Which environment the application is running in.
	 */
	public function getEnvironment(): Environment
	{
		return $this->environment;
	}

	/**
	 * Starts the application and answers a web request.
	 *
	 * @throws ApplicationException when the container does not hold an HTTP kernel
	 */
	public function run(): void
	{
		$this->httpKernel()->handle();
	}

	/**
	 * Starts the application, runs the console command and ends the process
	 * with the exit code that command returned.
	 *
	 * @throws ApplicationException when the container does not hold a console kernel
	 */
	public function runConsole(): never
	{
		exit($this->consoleKernel()->handle());
	}

	/**
	 * Builds the container and then lets each provider add its routes, its
	 * commands and its middleware to it.
	 */
	public function bootstrap(BuilderInterface $containerBuilder): void
	{
		$this->container = $containerBuilder->build($this);

		// Now that the container exists, let every provider that adds routes,
		// commands or middleware do so.
		foreach ($this->bootstrappers as $bootstrapper) {
			if ($bootstrapper instanceof BootstrapperInterface) {
				$bootstrapper->bootstrap($this->container);
			}
		}
	}

	/**
	 * The HTTP kernel, taken from the container entry it is registered under.
	 *
	 * A container entry can hold anything, so the kernel is recognized by the
	 * contract it implements. An entry holding something else is a wiring
	 * mistake, and is reported as one instead of being called.
	 *
	 * @throws ApplicationException when the entry holds something that is not an HTTP kernel
	 */
	private function httpKernel(): HttpKernelInterface
	{
		$kernel = $this->container->get(HttpKernelInterface::class);

		if (!$kernel instanceof HttpKernelInterface) {
			throw ApplicationException::invalidKernel('httpKernel', HttpKernelInterface::class);
		}

		return $kernel;
	}

	/**
	 * The console kernel, taken from the container entry it is registered under.
	 *
	 * @throws ApplicationException when the entry holds something that is not a console kernel
	 */
	private function consoleKernel(): ConsoleKernelInterface
	{
		$kernel = $this->container->get(ConsoleKernelInterface::class);

		if (!$kernel instanceof ConsoleKernelInterface) {
			throw ApplicationException::invalidKernel('consoleKernel', ConsoleKernelInterface::class);
		}

		return $kernel;
	}

	/**
	 * Creates the folders the site writes into, if they are not there yet.
	 *
	 * @throws ApplicationException if unable to create runtime directories
	 */
	private function createRuntimeDirectories(): void
	{
		$cachePath = $this->config->cachePath;

		if (!is_dir($cachePath) && !mkdir($cachePath, 0o755, true)) {
			throw ApplicationException::unableToCreateRuntimePaths();
		}

		$logPath = $this->config->logPath;

		if (!is_dir($logPath) && !mkdir($logPath, 0o755, true)) {
			throw ApplicationException::unableToCreateRuntimePaths();
		}
	}
}
