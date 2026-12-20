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

use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Application as ConsoleApplication;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Container\DefinitionsInterface;
use Webify\Base\Infrastructure\Contract\Kernel\ConsoleInterface;
use Webify\Base\Infrastructure\Kernel\Console as ConsoleKernel;

use function DI\{autowire, factory};
use function is_string;

/**
 * The console definitions: the program that runs commands typed at the
 * terminal, and the object commands are added to.
 */
final class Console implements DefinitionsInterface
{
	/**
	 * {@inheritDoc}
	 */
	public static function getDefinitions(): array
	{
		return [
			ConsoleApplication::class     => factory(
				static function (ConfigInterface $config, ContainerInterface $container): ConsoleApplication {
					// The name and version come from the settings file. Anything
					// that is not text falls back to the values below, because
					// only text can be used here.
					$name    = $config->get('name');
					$version = $config->get('version');

					return new ConsoleApplication(
						is_string($name) ? $name : 'WebifyCMS',
						is_string($version) ? $version : '0.0.1',
						$container
					);
				}
			),
			ConsoleInterface::class       => autowire(ConsoleKernel::class),
		];
	}
}
