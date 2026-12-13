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
use Webify\Base\Infrastructure\Bootstrap\RegisterConsoleCommands;
use Webify\Base\Infrastructure\Contract\Bootstrap\{
	BootstrapContext,
	ConsoleBootstrapperInterface,
	HttpBootstrapperInterface,
};
use Webify\Base\Infrastructure\Contract\Container\BuilderInterface;
use Webify\Base\Infrastructure\Contract\Extension\ExtensionInterface;
use Webify\Base\Infrastructure\Contract\Kernel\{ConsoleInterface, HttpInterface};
use Webify\Base\Infrastructure\Contract\Provider\ServiceInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\ApplicationException;
use Webify\Base\Infrastructure\Provider\Service;
use Webify\Base\Infrastructure\Service\Theme\Resolver as ThemeResolver;
use Webify\Base\Infrastructure\Theme\ThemeFactory;

/**
 * The application itself: it holds the settings, the providers and the
 * container, and it starts the site.
 *
 * Usage:
 *
 * ```php
 * $environment = Environment::prepare($config);
 * $app         = new Application($config, $environment);
 *
 * $app->registerBootstrapper(new Bootstrapper()); // optional
 * $app->registerProvider(new ServiceProvider()); // optional
 *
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
	 * The application bootstrappers, as objects or class names.
	 *
	 * @var list<ConsoleBootstrapperInterface|HttpBootstrapperInterface|string>
	 */
	private array $bootstrappers = [];

	/**
	 * @var list<ServiceInterface> the application service providers
	 */
	private array $providers = [];

	/**
	 * @var list<ExtensionInterface> the application extensions
	 */
	private array $extensions = [];

	/**
	 * @var ThemeResolver theme resolver
	 */
	private ThemeResolver $themeResolver;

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
		$this->registerBootstrapper(RegisterConsoleCommands::class);
		$this->registerProvider(new Service());
		$this->registerBootstrappers();
		$this->registerProviders();
		$this->registerExtensions();
		$this->loadThemes();
	}

	/**
	 * Builds the container and then lets the bootstrappers set up the entry
	 * point that is starting.
	 *
	 * A bootstrapper marked for one entry point is skipped by the other. A
	 * bootstrapper with both marks runs in both. A bootstrapper given as a
	 * class name is built only after that check, so the commands a site never
	 * runs are not even created.
	 */
	public function bootstrap(
		BuilderInterface $containerBuilder,
		BootstrapContext $context = BootstrapContext::Http
	): void {
		$this->container = $containerBuilder->build($this);

		foreach ($this->bootstrappers as $bootstrapper) {
			$class = is_string($bootstrapper) ? $bootstrapper : $bootstrapper::class;

			$httpOnly    = is_a($class, HttpBootstrapperInterface::class, true)
				&& !is_a($class, ConsoleBootstrapperInterface::class, true);
			$consoleOnly = is_a($class, ConsoleBootstrapperInterface::class, true)
				&& !is_a($class, HttpBootstrapperInterface::class, true);

			if ($httpOnly && !$context->isHttp()) {
				continue;
			}

			if ($consoleOnly && !$context->isConsole()) {
				continue;
			}

			$resolved = $this->resolveBootstrapper($bootstrapper);

			if (null === $resolved) {
				continue;
			}

			$resolved->bootstrap($this->container);
		}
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
	 * Adds a bootstrapper, either as an object or as the name of its class.
	 *
	 * A class name is the cheaper form: the class is built when the entry point
	 * that is starting needs it, so a bootstrapper for commands is never built
	 * while answering a web request.
	 */
	public function registerBootstrapper(
		ConsoleBootstrapperInterface|HttpBootstrapperInterface|string $bootstrapper
	): void {
		$this->bootstrappers[] = $bootstrapper;
	}

	/**
	 * Adds a provider of services, which has to happen before the application is started.
	 */
	public function registerProvider(ServiceInterface $provider): void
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
	 * @return list<ServiceInterface>
	 */
	public function getProviders(): array
	{
		return $this->providers;
	}

	/**
	 * The extensions configured for the application.
	 *
	 * @return list<ExtensionInterface>
	 */
	public function getExtensions(): array
	{
		return $this->extensions;
	}

	/**
	 * The theme resolver.
	 */
	public function getThemeResolver(): ThemeResolver
	{
		return $this->themeResolver;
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
	 * The HTTP kernel, taken from the container entry it is registered under.
	 *
	 * A container entry can hold anything, so the kernel is recognized by the
	 * contract it implements. An entry holding something else is a wiring
	 * mistake, and is reported as one instead of being called.
	 *
	 * @throws ApplicationException when the entry holds something that is not an HTTP kernel
	 */
	private function httpKernel(): HttpInterface
	{
		$kernel = $this->container->get(HttpInterface::class);

		if (!$kernel instanceof HttpInterface) {
			throw ApplicationException::invalidKernel(HttpInterface::class, HttpInterface::class);
		}

		return $kernel;
	}

	/**
	 * The console kernel, taken from the container entry it is registered under.
	 *
	 * @throws ApplicationException when the entry holds something that is not a console kernel
	 */
	private function consoleKernel(): ConsoleInterface
	{
		$kernel = $this->container->get(ConsoleInterface::class);

		if (!$kernel instanceof ConsoleInterface) {
			throw ApplicationException::invalidKernel(ConsoleInterface::class, ConsoleInterface::class);
		}

		return $kernel;
	}

	/**
	 * Builds a bootstrapper that was given by its class name.
	 *
	 * Returns null when the name is not a class marked for either entry point,
	 * so a wrong entry in the settings file is skipped instead of stopping the
	 * site. The class is built without arguments on purpose: a bootstrapper
	 * reads what it needs from the container in bootstrap(), which is why it is
	 * safe to put its construction off until the entry point is known.
	 */
	private function resolveBootstrapper(
		ConsoleBootstrapperInterface|HttpBootstrapperInterface|string $bootstrapper
	): ConsoleBootstrapperInterface|HttpBootstrapperInterface|null {
		if (!is_string($bootstrapper)) {
			return $bootstrapper;
		}

		if (!class_exists($bootstrapper)) {
			return null;
		}

		$instance = new $bootstrapper();

		if (!$instance instanceof ConsoleBootstrapperInterface && !$instance instanceof HttpBootstrapperInterface) {
			return null;
		}

		return $instance;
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

	/**
	 * Register bootstrappers.
	 *
	 * The names are kept as text: whether a bootstrapper is needed is only
	 * known once the entry point that is starting is known.
	 */
	private function registerBootstrappers(): void
	{
		/** @var array<ConsoleBootstrapperInterface|HttpBootstrapperInterface|string> $bootstrappersList */
		$bootstrappersList = $this->config->get('bootstrappers', []);

		foreach ($bootstrappersList as $bootstrapper) {
			if (
				!is_string($bootstrapper)
				&& !$bootstrapper instanceof ConsoleBootstrapperInterface
				&& !$bootstrapper instanceof HttpBootstrapperInterface) {
				continue;
			}

			$this->registerBootstrapper($bootstrapper);
		}
	}

	/**
	 * Register service providers.
	 */
	private function registerProviders(): void
	{
		/** @var array<ServiceInterface|string> $providerList */
		$providerList = $this->config->get('providers', []);

		foreach ($providerList as $provider) {
			if (is_string($provider)) {
				/** @var ServiceInterface $provider */
				$provider = new $provider();
			}

			if (!$provider instanceof ServiceInterface) {
				continue;
			}

			$this->registerProvider($provider);
		}
	}

	/**
	 * Register extensions.
	 */
	private function registerExtensions(): void
	{
		/** @var array<string> $extensionList */
		$extensionList = $this->config->get('extensions', []);

		foreach ($extensionList as $extension) {
			if (is_string($extension)) {
				$extension = new $extension();
			}

			if (!$extension instanceof ExtensionInterface) {
				continue;
			}

			$this->extensions[] = $extension;

			foreach ($extension->getBootstrappers() as $bootstrapper) {
				$this->registerBootstrapper($bootstrapper);
			}

			foreach ($extension->getProviders() as $provider) {
				$this->registerProvider($provider);
			}
		}
	}

	/**
	 * Load themes.
	 */
	private function loadThemes(): void
	{
		$this->themeResolver = new ThemeResolver($this->config, new ThemeFactory($this->config));
	}
}
