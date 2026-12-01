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

use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\RotatingFileHandler;
use Monolog\{Level, Logger};
use Psr\Log\LoggerInterface;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Container\DefinitionsInterface;
use Webify\Base\Infrastructure\Environment\Environment;

use function DI\factory;
use function is_string;

/**
 * The logging definitions: a logger that writes one JSON line per entry to a
 * file. It records everything when debug mode is on, and only warnings
 * otherwise.
 */
final class LoggingDefinitions implements DefinitionsInterface
{
	/**
	 * {@inheritDoc}
	 */
	public static function getDefinitions(): array
	{
		return [
			LoggerInterface::class => factory(
				static function (ConfigInterface $config, Environment $environment): Logger {
					$handler = new RotatingFileHandler(
						$config->logPath . '/app.log',
						7,
						$environment->isDebugEnabled() ? Level::Debug : Level::Warning,
					);
					$handler->setFormatter(new JsonFormatter());

					// The name written beside every entry. It is only a label, so a
					// setting of the wrong type falls back to the usual name
					// instead of stopping the application.
					$id = $config->get('id');

					return new Logger(is_string($id) ? $id : 'app')->pushHandler($handler);
				}
			),
		];
	}
}
