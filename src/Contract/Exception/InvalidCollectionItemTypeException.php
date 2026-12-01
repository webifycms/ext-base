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

namespace Webify\Base\Contract\Exception;

use InvalidArgumentException;
use Webify\Base\Contract\Translation\ExceptionTranslation;

/**
 * Thrown when an item of the wrong kind is added to a collection.
 */
final class InvalidCollectionItemTypeException extends InvalidArgumentException implements
	TranslatableExceptionInterface
{
	/**
	 * The exception is only built through {@see forInvalidItemType()}, so that
	 * it always carries the wording the message needs.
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
	 * Builds the exception for an item of the wrong kind, naming the kind that
	 * was expected and the kind that was given.
	 *
	 * @param string $classname    the name of the collection class where the type violation occurred
	 * @param string $expectedType the expected type of the item
	 * @param string $givenType    the actual type of the item that was provided
	 *
	 * @return InvalidCollectionItemTypeException an instance of the exception configured for the invalid type scenario
	 */
	public static function forInvalidItemType(
		string $classname,
		string $expectedType,
		string $givenType,
	): InvalidCollectionItemTypeException {
		return new self(
			new ExceptionTranslation(
				'base.domain',
				'invalid_type_of_collection',
				[
					'class'        => $classname,
					'expectedType' => $expectedType,
					'givenType'    => $givenType,
				]
			),
			sprintf(
				'%s only accepts items of type %s, got %s.',
				$classname,
				$expectedType,
				$givenType
			),
		);
	}
}
