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
use Webify\Base\Infrastructure\Exception\ApplicationEnvironmentException;

use function is_string;

/**
 * Which environment the site runs in, and whether debugging is switched on.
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
	 * Reads the environment and the debugging switch from the settings.
	 *
	 * @throws ApplicationEnvironmentException if the environment is not defined in the configurations
	 */
	public static function prepare(ConfigInterface $config): self
	{
		// A setting that is missing and one that holds something other than
		// text are the same problem: the site has not said which environment it
		// runs in. `get()` hands back anything at all, so a key being present
		// does not mean its value can be used.
		$environment = $config->has('environment') ? $config->get('environment') : null;

		if (!is_string($environment)) {
			throw ApplicationEnvironmentException::notDefinedInConfig();
		}

		return new self(
			Type::fromString($environment),
			(bool) $config->get('debug', false)
		);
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
