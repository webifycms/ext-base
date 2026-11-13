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

use ValueError;
use Webify\Base\Infrastructure\Exception\ApplicationEnvironmentException;

/**
 * The two environments a site can run in.
 */
enum Type: string
{
	case Production  = 'production';
	case Development = 'development';

	/**
	 * Whether this is the production environment.
	 */
	public function isProduction(): bool
	{
		return self::Production === $this;
	}

	/**
	 * Whether this is the development environment.
	 */
	public function isDevelopment(): bool
	{
		return self::Development === $this;
	}

	/**
	 * The environment named in the settings, or an error when the name is
	 * neither of the two.
	 */
	public static function fromString(string $value): self
	{
		try {
			return self::from($value);
		} catch (ValueError) {
			throw ApplicationEnvironmentException::notDefinedInConfig();
		}
	}
}
