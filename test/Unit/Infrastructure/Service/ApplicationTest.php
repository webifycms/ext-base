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

use LogicException;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use stdClass;
use Symfony\Component\Console\Application as ConsoleApplication;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Bootstrap\{BootstrapContext, HttpBootstrapperInterface};
use Webify\Base\Infrastructure\Contract\Container\BuilderInterface;
use Webify\Base\Infrastructure\Contract\Extension\ExtensionInterface;
use Webify\Base\Infrastructure\Contract\Kernel\HttpInterface;
use Webify\Base\Infrastructure\Contract\Provider\ServiceInterface;
use Webify\Base\Infrastructure\Environment\{Environment, Type};
use Webify\Base\Infrastructure\Exception\ApplicationException;
use Webify\Base\Infrastructure\Provider\Service;
use Webify\Base\Infrastructure\Service\{Application, Config};
use Webify\Base\Infrastructure\Service\Theme\Resolver as ThemeResolver;
use Webify\Base\Infrastructure\Theme\ThemeFactory;
use Webify\Base\Test\Unit\Infrastructure\Service\Example\{
	ExampleConsoleCountingBootstrapper as ConsoleCounting,
	ExampleConstructionCountingConsoleBootstrapper as ConstructionCounting,
	ExampleHttpCountingBootstrapper as HttpCounting,
	ExampleNoopConsoleCommand,
	ExampleSharedCountingBootstrapper,
};

/**
 * ApplicationTest tests the functionality of the Application class.
 *
 * @internal
 */
#[CoversClass(Application::class)]
#[UsesClass(ApplicationException::class)]
#[UsesClass(Config::class)]
#[UsesClass(Environment::class)]
#[UsesClass(Type::class)]
#[UsesClass(ConfigInterface::class)]
#[UsesClass(ThemeResolver::class)]
#[UsesClass(ThemeFactory::class)]
final class ApplicationTest extends TestCase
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
		$this->tempRuntimePath = sys_get_temp_dir() . '/webify_test_' . uniqid();
		mkdir($this->tempRuntimePath, 0o755, true);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->tempRuntimePath);
	}

	/**
	 * Test that the constructor throws when the base path is not defined in config.
	 */
	#[Test]
	public function testConstructorThrowsExceptionWhenBasePathNotDefined(): void
	{
		$this->expectException(ApplicationException::class);
		$this->expectExceptionMessageIsOrContains('Application base path not defined in the configurations.');

		$config = new Config([
			'basePath'    => '',
			'runtimePath' => $this->tempRuntimePath,
			'configPath'  => '/app/config',
		]);
		$environment = $this->createDevelopmentEnvironment();

		new Application($config, $environment);
	}

	/**
	 * Test that the constructor throws when the runtime path is not defined in config.
	 */
	#[Test]
	public function testConstructorThrowsExceptionWhenRuntimePathNotDefined(): void
	{
		$this->expectException(ApplicationException::class);
		$this->expectExceptionMessageIsOrContains('Application runtime path not defined in the configurations.');

		$config = new Config([
			'basePath'    => '/app',
			'runtimePath' => '',
			'configPath'  => '/app/config',
		]);
		$environment = $this->createDevelopmentEnvironment();

		new Application($config, $environment);
	}

	/**
	 * Test that the constructor throws when the runtime path is not writable.
	 */
	#[Test]
	public function testConstructorThrowsExceptionWhenRuntimePathNotWritable(): void
	{
		$this->expectException(ApplicationException::class);
		$this->expectExceptionMessageIsOrContains('is not writable');

		$nonWritablePath = $this->tempRuntimePath . '/non_writable';
		mkdir($nonWritablePath, 0o444, true);

		$config = new Config([
			'basePath'    => '/app',
			'runtimePath' => $nonWritablePath,
			'configPath'  => '/app/config',
		]);
		$environment = $this->createDevelopmentEnvironment();

		try {
			new Application($config, $environment);
		} finally {
			chmod($nonWritablePath, 0o755);
		}
	}

	/**
	 * Test that getConfig returns the config instance passed to the constructor.
	 */
	#[Test]
	public function testGetConfig(): void
	{
		$config      = $this->createTestConfig();
		$environment = $this->createDevelopmentEnvironment();
		$application = new Application($config, $environment);

		self::assertSame($config, $application->getConfig());
	}

	/**
	 * Test that getEnvironment returns the environment instance passed to the constructor.
	 */
	#[Test]
	public function testGetEnvironment(): void
	{
		$config      = $this->createTestConfig();
		$environment = $this->createDevelopmentEnvironment();
		$application = new Application($config, $environment);

		self::assertSame($environment, $application->getEnvironment());
	}

	/**
	 * Test that registerProvider adds a provider to the application, after the
	 * kernel's own provider.
	 */
	#[Test]
	public function testRegisterProvider(): void
	{
		$config      = $this->createTestConfig();
		$environment = $this->createDevelopmentEnvironment();
		$application = new Application($config, $environment);

		$provider = self::createStub(ServiceInterface::class);
		$application->registerProvider($provider);

		self::assertCount(2, $application->getProviders());
		self::assertSame($provider, $application->getProviders()[1]);
	}

	/**
	 * Test that registerProvider accepts multiple providers of different types.
	 */
	#[Test]
	public function testRegisterMultipleProviders(): void
	{
		$config      = $this->createTestConfig();
		$environment = $this->createDevelopmentEnvironment();
		$application = new Application($config, $environment);
		$provider1   = self::createStub(ServiceInterface::class);
		$provider2   = self::createStub(ServiceInterface::class);

		$application->registerProvider($provider1);
		$application->registerProvider($provider2);

		self::assertCount(3, $application->getProviders());
	}

	/**
	 * Providers listed in the settings are ready before the container is built,
	 * so the builder can collect their definitions from the application.
	 */
	#[Test]
	public function testConstructorRegistersConfiguredProviders(): void
	{
		$provider    = self::createStub(ServiceInterface::class);
		$application = new Application(
			$this->createTestConfig(['providers' => [$provider, new stdClass()]]),
			$this->createDevelopmentEnvironment()
		);

		$providers = $application->getProviders();

		self::assertCount(2, $providers);
		self::assertInstanceOf(Service::class, $providers[0]);
		self::assertSame($provider, $providers[1]);
	}

	/**
	 * Bootstrappers listed in the settings are ready before the application
	 * starts, so a web request or a command can set up its own entry point.
	 */
	#[Test]
	public function testConstructorRegistersConfiguredBootstrappers(): void
	{
		$bootstrapper = $this->countingBootstrapper('both');
		$application  = new Application(
			$this->createTestConfig(['bootstrappers' => [$bootstrapper, new stdClass()]]),
			$this->createDevelopmentEnvironment()
		);

		$application->bootstrap($this->containerBuilder());

		self::assertSame(1, $bootstrapper->calls());
	}

	/**
	 * An extension brings its own providers and bootstrappers with it, and the
	 * application keeps the extension itself so the container can find its
	 * files.
	 */
	#[Test]
	public function testConstructorRegistersExtensionsAndWhatTheyContribute(): void
	{
		$provider     = self::createStub(ServiceInterface::class);
		$bootstrapper = $this->countingBootstrapper('both');
		$extension    = self::createStub(ExtensionInterface::class);
		$extension->method('getProviders')->willReturn([$provider]);
		$extension->method('getBootstrappers')->willReturn([$bootstrapper]);

		$application = new Application(
			$this->createTestConfig(['extensions' => [$extension, new stdClass()]]),
			$this->createDevelopmentEnvironment()
		);

		self::assertSame([$extension], $application->getExtensions());

		$providers = $application->getProviders();

		self::assertCount(2, $providers);
		self::assertInstanceOf(Service::class, $providers[0]);
		self::assertSame($provider, $providers[1]);

		$application->bootstrap($this->containerBuilder());

		self::assertSame(1, $bootstrapper->calls());
	}

	/**
	 * The theme named in the settings is resolved while the application is
	 * created, so every later service sees the same theme.
	 */
	#[Test]
	public function testGetThemeResolver(): void
	{
		$config = $this->createTestConfig([
			'themes' => [
				'default' => __DIR__ . '/../Container/Example/theme',
			],
		]);

		$application = new Application($config, $this->createDevelopmentEnvironment());
		$resolver    = $application->getThemeResolver();

		self::assertInstanceOf(ThemeResolver::class, $resolver);
		self::assertSame('example', $resolver->active()->getId());
	}

	/**
	 * Test that bootstrap builds the DI container and makes it accessible.
	 */
	#[Test]
	public function testBootstrapBuildsContainer(): void
	{
		$config           = $this->createTestConfig();
		$environment      = $this->createDevelopmentEnvironment();
		$application      = new Application($config, $environment);
		$container        = self::createStub(ContainerInterface::class);
		$containerBuilder = $this->createMock(BuilderInterface::class);

		$containerBuilder->expects(self::once())->method('build')->with($application)->willReturn($container);
		$application->bootstrap($containerBuilder);

		self::assertSame($container, $application->getContainer());
	}

	/**
	 * A registered bootstrapper must run after the container is built, or its
	 * routes and commands are never added.
	 */
	#[Test]
	public function testBootstrapCallsBootstrapOnBootstrapProviders(): void
	{
		$config            = $this->createTestConfig();
		$environment       = $this->createDevelopmentEnvironment();
		$application       = new Application($config, $environment);
		$bootstrapProvider = $this->createMock(HttpBootstrapperInterface::class);

		$bootstrapProvider->expects(self::once())->method('bootstrap');
		$application->registerBootstrapper($bootstrapProvider);

		$regularProvider = self::createStub(ServiceInterface::class);

		$application->registerProvider($regularProvider);

		$container        = self::createStub(ContainerInterface::class);
		$containerBuilder = $this->createMock(BuilderInterface::class);

		$containerBuilder->expects(self::once())->method('build')->with($application)->willReturn($container);
		$application->bootstrap($containerBuilder);
	}

	/**
	 * The context decides which marked bootstrappers run.
	 *
	 * Commands are set up on a console run and routes on a web request. A
	 * bootstrapper that carries both marks belongs to both.
	 */
	#[Test]
	public function testBootstrapFiltersBootstrappersByContext(): void
	{
		$http    = $this->countingBootstrapper('http');
		$console = $this->countingBootstrapper('console');
		$both    = $this->countingBootstrapper('both');

		$application = new Application($this->createTestConfig(), $this->createDevelopmentEnvironment());

		foreach ([$http, $console, $both] as $bootstrapper) {
			$application->registerBootstrapper($bootstrapper);
		}

		$application->bootstrap($this->containerBuilder(), BootstrapContext::Console);

		self::assertSame(0, $http->calls());
		self::assertSame(1, $console->calls());
		self::assertSame(1, $both->calls());
	}

	/**
	 * A web request runs web and shared bootstrappers, but skips those meant
	 * only for commands.
	 */
	#[Test]
	public function testBootstrapDefaultsToTheHttpContext(): void
	{
		$http    = $this->countingBootstrapper('http');
		$console = $this->countingBootstrapper('console');
		$both    = $this->countingBootstrapper('both');

		$application = new Application($this->createTestConfig(), $this->createDevelopmentEnvironment());

		foreach ([$http, $console, $both] as $bootstrapper) {
			$application->registerBootstrapper($bootstrapper);
		}

		$application->bootstrap($this->containerBuilder());

		self::assertSame(1, $http->calls());
		self::assertSame(0, $console->calls());
		self::assertSame(1, $both->calls());
	}

	/**
	 * A bootstrapper named by its class is not even built while answering a web
	 * request, so the commands a site never runs cost a page nothing.
	 */
	#[Test]
	public function testWebRequestDoesNotBuildAClassNamedBootstrapper(): void
	{
		ConstructionCounting::$constructed = 0;

		$application = new Application($this->createTestConfig(), $this->createDevelopmentEnvironment());
		$application->registerBootstrapper(ConstructionCounting::class);

		self::assertSame(0, ConstructionCounting::$constructed);

		$application->bootstrap($this->containerBuilder());

		self::assertSame(0, ConstructionCounting::$constructed);
	}

	/**
	 * The same bootstrapper is built when commands are the entry point.
	 */
	#[Test]
	public function testConsoleRunBuildsAClassNamedBootstrapper(): void
	{
		ConstructionCounting::$constructed = 0;

		$application = new Application($this->createTestConfig(), $this->createDevelopmentEnvironment());
		$application->registerBootstrapper(ConstructionCounting::class);
		$application->bootstrap($this->containerBuilder(), BootstrapContext::Console);

		self::assertSame(1, ConstructionCounting::$constructed);
	}

	/**
	 * Test that run gets the HTTP kernel from the container and invokes its handle method.
	 */
	#[Test]
	public function testRunGetsHttpKernelAndHandles(): void
	{
		$config      = $this->createTestConfig();
		$environment = $this->createDevelopmentEnvironment();
		$application = new Application($config, $environment);
		$httpKernel  = $this->createMock(HttpInterface::class);

		$httpKernel->expects(self::once())->method('handle');

		$container = $this->createMock(ContainerInterface::class);

		$container->expects(self::once())
			->method('get')
			->with(HttpInterface::class)
			->willReturn($httpKernel)
		;

		$containerBuilder = $this->createMock(BuilderInterface::class);

		$containerBuilder->expects(self::once())->method('build')->with($application)->willReturn($container);
		$application->bootstrap($containerBuilder);
		$application->run();
	}

	/**
	 * Test that run reports a container entry that is not an HTTP kernel.
	 *
	 * A container entry is `mixed` by contract, so an entry holding anything
	 * but a kernel is a wiring error — reported as one, instead of surfacing
	 * as a call to a `handle()` the object never had.
	 */
	#[Test]
	public function testRunReportsAContainerEntryThatIsNotAKernel(): void
	{
		$config      = $this->createTestConfig();
		$environment = $this->createDevelopmentEnvironment();
		$application = new Application($config, $environment);
		$container   = $this->createMock(ContainerInterface::class);

		$container
			->expects(self::once())
			->method('get')->with(HttpInterface::class)->willReturn(new stdClass())
		;

		$containerBuilder = $this->createMock(BuilderInterface::class);

		$containerBuilder->expects(self::once())->method('build')->with($application)->willReturn($container);
		$this->expectException(ApplicationException::class);
		$this->expectExceptionMessageIsOrContains('Container entry "' . HttpInterface::class . '" is not a');
		$application->bootstrap($containerBuilder);
		$application->run();
	}

	/**
	 * Test that the constructor creates the cache and log runtime directories.
	 */
	#[Test]
	public function testConstructorCreatesRuntimeDirectories(): void
	{
		$customRuntimePath = $this->tempRuntimePath . '/custom_runtime';
		mkdir($customRuntimePath, 0o755, true);

		$config = new Config([
			'basePath'    => '/app',
			'runtimePath' => $customRuntimePath,
			'configPath'  => '/app/config',
		]);
		$environment = $this->createDevelopmentEnvironment();

		new Application($config, $environment);

		self::assertDirectoryExists($customRuntimePath . '/cache');
		self::assertDirectoryExists($customRuntimePath . '/log');

		rmdir($customRuntimePath . '/cache');
		rmdir($customRuntimePath . '/log');
		rmdir($customRuntimePath);
	}

	/**
	 * A bootstrapper that counts how often it was run.
	 *
	 * The kind selects which markers it carries, so the tests can tell a
	 * web-only bootstrapper from a console-only or a shared one.
	 */
	private function countingBootstrapper(string $kind): ConsoleCounting|ExampleSharedCountingBootstrapper|HttpCounting
	{
		return match ($kind) {
			'http'    => new HttpCounting(),
			'console' => new ConsoleCounting(),
			'both'    => new ExampleSharedCountingBootstrapper(),
			default   => throw new LogicException('Unknown bootstrapper kind.'),
		};
	}

	/**
	 * The builder the application is bootstrapped against in the marker tests.
	 */
	private function containerBuilder(): BuilderInterface
	{
		$consoleApplication = new ConsoleApplication();

		$container = self::createStub(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static fn (string $id): mixed => match ($id) {
				ConsoleApplication::class => $consoleApplication,
				default                   => new ExampleNoopConsoleCommand(),
			}
		);

		$builder = self::createStub(BuilderInterface::class);
		$builder->method('build')->willReturn($container);

		return $builder;
	}

	/**
	 * Create a test config with default values.
	 *
	 * @param array<string, mixed> $extraConfig
	 */
	private function createTestConfig(array $extraConfig = []): Config
	{
		return new Config(array_merge([
			'basePath'    => '/app',
			'runtimePath' => $this->tempRuntimePath,
			'configPath'  => '/app/config',
		], $extraConfig));
	}

	/**
	 * Create a development environment with default values.
	 */
	private function createDevelopmentEnvironment(): Environment
	{
		$envConfig = self::createStub(ConfigInterface::class);
		$envConfig->method('has')->willReturn(true);
		$envConfig->method('get')->willReturnCallback(function (string $key, mixed $default = null): mixed {
			return match ($key) {
				'environment' => 'development',
				'debug'       => false,
				default       => $default,
			};
		});

		return Environment::prepare($envConfig);
	}

	/**
	 * Recursively remove a directory and its contents.
	 */
	private function removeDirectory(string $path): void
	{
		if (!is_dir($path)) {
			return;
		}

		$scandir = scandir($path);
		$items   = array_diff(false === $scandir ? [] : $scandir, ['.', '..']);

		foreach ($items as $item) {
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
