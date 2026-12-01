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

namespace Webify\Base\Infrastructure\Environment;

use Webify\Base\Application\Service\ConfigInterface;

/**
 * Which environment the site runs in, and whether debugging is switched on.
 *
 * Debugging follows the environment: development shows error details, while
 * production never does, even when a setting asks for them.
 */
final readonly class Environment
{
	/**
	 * Private so that the environment is always read from the settings through
	 * {@see self::prepare()}.
	 */
	private function __construct(
		private Type $type,
		private bool $debug
	) {}

	/**
	 * Reads the environment from the settings and ties debugging to development.
	 */
	public static function prepare(ConfigInterface $config): self
	{
		/** @var string $environment */
		$environment = $config->get('environment', '');

		// Fallback to production as default if not defined in the config.
		$type = '' !== $environment ? Type::fromString($environment) : Type::Production;

		return new self($type, $type->isDevelopment());
	}

	/**
	 * Whether the site is running as production.
	 */
	public function isProduction(): bool
	{
		return $this->type->isProduction();
	}

	/**
	 * Whether the site is running as development.
	 */
	public function isDevelopment(): bool
	{
		return $this->type->isDevelopment();
	}

	/**
	 * Whether debugging is switched on.
	 */
	public function isDebugEnabled(): bool
	{
		return $this->debug;
	}
}
