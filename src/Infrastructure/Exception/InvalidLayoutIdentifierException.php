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

use InvalidArgumentException;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;

use function sprintf;

/**
 * Raised when a layout name is not one of the accepted forms.
 *
 * A layout name ends up in a manifest and is matched by exact text, so a name
 * with uppercase letters or spaces would simply never match rather than fail
 * where it was written. Checking it here turns that silent miss into a named
 * error that points at the value.
 */
final class InvalidLayoutIdentifierException extends InvalidArgumentException implements TranslatableExceptionInterface
{
	/**
	 * Private so that every instance is made by the factory method below,
	 * which attaches the translation key the error page needs.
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
	 * Builds the exception for a layout name that breaks the slug rule.
	 *
	 * @param string $identifier the layout name that was given
	 */
	public static function forInvalid(string $identifier): self
	{
		return new self(
			new ExceptionTranslation(
				'base.layout',
				'invalid_layout_identifier',
				['identifier' => $identifier]
			),
			sprintf(
				'Layout name "%s" is not valid: use lowercase letters, numbers and single hyphens.',
				$identifier
			)
		);
	}
}
