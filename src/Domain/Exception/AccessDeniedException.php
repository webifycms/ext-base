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

namespace Webify\Base\Domain\Exception;

use RuntimeException;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;

/**
 * Thrown when someone is refused the thing they asked to do, because the rules
 * about who may do what do not allow it.
 */
final class AccessDeniedException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * The exception is only built through {@see deniedFor()}, so that it always
	 * carries the wording the message needs.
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
	 * Builds the exception for a refused action, naming what was asked for, who
	 * asked, and what they wanted to act on.
	 *
	 * @param string $action     the action being performed
	 * @param string $subjectId  the ID of the subject
	 * @param string $resourceId the ID of the resource
	 */
	public static function deniedFor(string $action, string $subjectId, string $resourceId): self
	{
		return new self(
			new ExceptionTranslation(
				'base.authorization',
				'access_denied',
				[
					'action'     => $action,
					'subjectId'  => $subjectId,
					'resourceId' => $resourceId,
				]
			),
			sprintf(
				'Access denied for action "%s" on subject "%s" and resource "%s".',
				$action,
				$subjectId,
				$resourceId
			)
		);
	}
}
