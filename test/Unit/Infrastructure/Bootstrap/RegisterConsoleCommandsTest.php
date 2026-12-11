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

namespace Webify\Base\Test\Unit\Infrastructure\Bootstrap;

use DI\ContainerBuilder;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application as ConsoleApplication;
use Symfony\Component\Filesystem\Filesystem;
use Webify\Base\Application\Assets\{ProviderQueryInterface, PublisherInterface};
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Bootstrap\RegisterConsoleCommands;
use Webify\Base\Infrastructure\Container\Definitions\ConsoleDefinitions;
use Webify\Base\Infrastructure\Contract\Assets\WatcherInterface;
use Webify\Base\Infrastructure\Contract\Theme\ResolverInterface as ThemeResolverInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Presentation\Console\Command\{
	ClearCache,
	PublishAssets,
	ValidateTheme,
	WarmCache,
	WatchAssets,
};
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Theme\ThemeFactory;

use function DI\factory;

/**
 * RegisterConsoleCommandsTest tests that the kernel's commands reach the
 * console application.
 *
 * @internal
 */
#[CoversClass(RegisterConsoleCommands::class)]
#[UsesClass(ConsoleDefinitions::class)]
#[UsesClass(Config::class)]
#[UsesClass(Environment::class)]
#[UsesClass(ThemeFactory::class)]
#[UsesClass(PublishAssets::class)]
#[UsesClass(ClearCache::class)]
#[UsesClass(WarmCache::class)]
#[UsesClass(ValidateTheme::class)]
#[UsesClass(WatchAssets::class)]
final class RegisterConsoleCommandsTest extends TestCase
{
	/**
	 * Every kernel command is built by the container and added to the console
	 * application, so the class list is the only wiring.
	 */
	#[Test]
	public function testBootstrapAddsEveryKernelCommand(): void
	{
		$builder = new ContainerBuilder();
		$builder->addDefinitions(ConsoleDefinitions::getDefinitions());
		$builder->addDefinitions([
			ConfigInterface::class        => new Config([
				'basePath'    => sys_get_temp_dir(),
				'environment' => 'development',
			]),
			Environment::class            => factory(
				static fn (ConfigInterface $config): Environment => Environment::prepare($config)
			),
			ThemeResolverInterface::class => factory(
				static fn (): ThemeResolverInterface => self::createStub(ThemeResolverInterface::class)
			),
			ProviderQueryInterface::class => factory(static function (): ProviderQueryInterface {
				$query = self::createStub(ProviderQueryInterface::class);
				$query->method('all')->willReturn([]);

				return $query;
			}),
			PublisherInterface::class     => factory(
				static fn (): PublisherInterface => self::createStub(PublisherInterface::class)
			),
			WatcherInterface::class       => factory(
				static fn (): WatcherInterface => self::createStub(WatcherInterface::class)
			),
			Filesystem::class             => new Filesystem(),
		]);

		$container = $builder->build();

		new RegisterConsoleCommands()->bootstrap($container);

		$application = $container->get(ConsoleApplication::class);

		self::assertInstanceOf(ConsoleApplication::class, $application);
		self::assertTrue($application->has('assets:publish'));
		self::assertTrue($application->has('assets:watch'));
		self::assertTrue($application->has('cache:clear'));
		self::assertTrue($application->has('cache:warmup'));
		self::assertTrue($application->has('theme:validate'));
	}
}
