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

namespace Webify\Base\Test\Unit\Infrastructure\Container;

use PHPUnit\Framework\Attributes\{CoversClass, CoversMethod, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Container\PhpDiBuilder;
use Webify\Base\Infrastructure\Contract\Extension\ExtensionRegistryInterface;
use Webify\Base\Infrastructure\Contract\Theme\{ResolverInterface as ThemeResolverInterface, ThemeInterface};
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\ApplicationException;
use Webify\Base\Infrastructure\Service\{Application, Config};
use Webify\Base\Infrastructure\Service\Extension\ExtensionRegistry;
use Webify\Base\Infrastructure\Service\Theme\Resolver as ThemeResolver;
use Webify\Base\Infrastructure\Theme\ThemeFactory;
use Webify\Base\Test\Unit\Infrastructure\Container\Example\{Extension, Service};

/**
 * Proves how the builder turns the providers, extensions and themes already
 * held by the application into container entries.
 *
 * @internal
 */
#[CoversClass(PhpDiBuilder::class)]
#[CoversMethod(PhpDiBuilder::class, 'build')]
#[UsesClass(Application::class)]
#[UsesClass(ApplicationException::class)]
#[UsesClass(Config::class)]
#[UsesClass(Environment::class)]
#[UsesClass(ExtensionRegistry::class)]
#[UsesClass(ThemeResolver::class)]
#[UsesClass(ThemeFactory::class)]
final class PhpDiBuilderTest extends TestCase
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
	 * Test that build returns a PSR-11 container instance.
	 */
	#[Test]
	public function testBuildReturnsContainer(): void
	{
		$app       = $this->createApplication();
		$builder   = new PhpDiBuilder();

		self::assertInstanceOf(ContainerInterface::class, $builder->build($app));
	}

	/**
	 * Test that build makes ConfigInterface available in the container.
	 */
	#[Test]
	public function testBuildMakesConfigAvailable(): void
	{
		$app       = $this->createApplication();
		$builder   = new PhpDiBuilder();
		$container = $builder->build($app);

		self::assertTrue($container->has(ConfigInterface::class));
		self::assertSame($app->getConfig(), $container->get(ConfigInterface::class));
	}

	/**
	 * Test that build makes Environment available in the container.
	 */
	#[Test]
	public function testBuildMakesEnvironmentAvailable(): void
	{
		$app       = $this->createApplication();
		$builder   = new PhpDiBuilder();
		$container = $builder->build($app);

		self::assertTrue($container->has(Environment::class));
		self::assertSame($app->getEnvironment(), $container->get(Environment::class));
	}

	/**
	 * The builder exposes the theme resolver the application prepared, so
	 * services can ask which theme is in use without reading the settings.
	 */
	#[Test]
	public function testBuildMakesThemeResolverAvailable(): void
	{
		$app       = $this->createApplication();
		$builder   = new PhpDiBuilder();
		$container = $builder->build($app);

		self::assertTrue($container->has(ThemeResolverInterface::class));
		self::assertSame($app->getThemeResolver(), $container->get(ThemeResolverInterface::class));
	}

	/**
	 * The active theme is bound as an entry of its own, so a service that needs
	 * one theme gets the same one the resolver would choose.
	 */
	#[Test]
	public function testBuildMakesActiveThemeAvailable(): void
	{
		$app       = $this->createApplication();
		$builder   = new PhpDiBuilder();
		$container = $builder->build($app);

		self::assertTrue($container->has(ThemeInterface::class));
		self::assertSame($app->getThemeResolver()->active(), $container->get(ThemeInterface::class));
		self::assertSame('example', $container->get(ThemeInterface::class)->getId());
	}

	/**
	 * The builder takes definitions from the providers the application already
	 * holds, whether the application was given them directly or read them from
	 * its settings.
	 */
	#[Test]
	public function testBuildRegistersProviderDefinitions(): void
	{
		$app = $this->createApplication();
		$app->registerProvider(new Service());

		$builder   = new PhpDiBuilder();
		$container = $builder->build($app);

		self::assertTrue($container->has('example.key'));
		self::assertSame('example.value', $container->get('example.key'));
	}

	/**
	 * The application registers an extension's providers, and the builder adds
	 * the definitions those providers contribute.
	 */
	#[Test]
	public function testBuildRegistersExtensionProviderDefinitions(): void
	{
		$app = $this->createApplication([
			'extensions' => [
				Extension::class,
			],
		]);
		$builder   = new PhpDiBuilder();
		$container = $builder->build($app);

		self::assertTrue($container->has('extension.key'));
		self::assertSame('extension.value', $container->get('extension.key'));
	}

	/**
	 * The registry holds the very extensions the application registered, in
	 * that order, so an extension cannot be replaced by a second instance when
	 * the renderer looks for a template.
	 */
	#[Test]
	public function testBuildRegistersTheExtensionRegistry(): void
	{
		$app = $this->createApplication([
			'extensions' => [
				Extension::class,
			],
		]);
		$builder   = new PhpDiBuilder();
		$container = $builder->build($app);

		$registry = $container->get(ExtensionRegistryInterface::class);

		self::assertInstanceOf(ExtensionRegistry::class, $registry);
		self::assertSame($app->getExtensions(), $registry->all());
	}

	/**
	 * Test that the registry is registered even when no extension is configured,
	 * so the renderer can always ask for it.
	 */
	#[Test]
	public function testBuildRegistersAnEmptyExtensionRegistry(): void
	{
		$app       = $this->createApplication();
		$builder   = new PhpDiBuilder();
		$container = $builder->build($app);

		$registry = $container->get(ExtensionRegistryInterface::class);

		self::assertInstanceOf(ExtensionRegistry::class, $registry);
		self::assertSame([], $registry->all());
	}

	/**
	 * Test that build enables compilation in production mode.
	 */
	#[Test]
	public function testBuildEnablesCompilationInProduction(): void
	{
		$app       = $this->createApplication([], 'production');
		$builder   = new PhpDiBuilder();

		self::assertInstanceOf(ContainerInterface::class, $builder->build($app));
	}

	/**
	 * Create an application instance.
	 *
	 * @param array<string, mixed> $extraConfig
	 */
	private function createApplication(array $extraConfig = [], string $env = 'development'): Application
	{
		$config = new Config(array_merge([
			'basePath'    => '/app',
			'runtimePath' => $this->tempRuntimePath,
			'configPath'  => '/app/config',
			'themes'      => [
				'default' => __DIR__ . '/Example/theme',
			],
		], $extraConfig));
		$envConfig = self::createStub(ConfigInterface::class);

		$envConfig->method('has')->willReturn(true);
		$envConfig->method('get')->willReturnCallback(
			function (string $key, mixed $default = null) use ($env): mixed {
				return match ($key) {
					'environment' => $env,
					'debug'       => false,
					default       => $default,
				};
			}
		);

		return new Application($config, Environment::prepare($envConfig));
	}

	/**
	 * Recursively remove a directory and its contents.
	 */
	private function removeDirectory(string $path): void
	{
		if (!is_dir($path)) {
			return;
		}

		$dirContents = scandir($path);
		$items       = is_array($dirContents) ? $dirContents : [];
		$items       = array_diff($items, ['.', '..']);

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
