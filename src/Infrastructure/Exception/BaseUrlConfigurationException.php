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

namespace Webify\Base\Infrastructure\Exception;

use RuntimeException;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;

/**
 * Raised when the site's base address in the settings cannot be used.
 */
final class BaseUrlConfigurationException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * Private so that every instance is made by one of the factory methods
	 * below, which attach the translation key the error page needs.
	 *
	 * @param ExceptionTranslation $translation the translation object for this exception
	 * @param string               $message     the exception message (optional)
	 */
	private function __construct(
		public readonly ExceptionTranslation $translation,
		string $message = ''
	) {
		parent::__construct($message);
	}

	/**
	 * The base address in the settings cannot be read as an address.
	 *
	 * @param string $value the invalid base URL value from the configuration
	 */
	public static function forInvalid(string $value): BaseUrlConfigurationException
	{
		return new self(
			new ExceptionTranslation(
				'base.configuration',
				'invalid_base_url',
				['baseUrl' => $value]
			),
			sprintf('Unable to parse base URL "%s" from configuration.', $value)
		);
	}

	/**
	 * An address with a host was asked for, but no base address is set in the
	 * settings.
	 */
	public static function notConfigured(): BaseUrlConfigurationException
	{
		return new self(
			new ExceptionTranslation(
				'base.configuration',
				'base_url_not_configured'
			),
			'Cannot generate an absolute URL because no base URL is configured (config key "baseUrl").'
		);
	}
}
