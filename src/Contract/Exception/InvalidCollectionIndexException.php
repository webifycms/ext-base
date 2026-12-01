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

use OutOfBoundsException;
use Webify\Base\Contract\Translation\ExceptionTranslation;

/**
 * Thrown when a position that is not in the collection is read.
 */
final class InvalidCollectionIndexException extends OutOfBoundsException implements TranslatableExceptionInterface
{
	/**
	 * The exception is only built through {@see forMissingIndex()}, so that it
	 * always carries the wording the message needs.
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
	 * Builds the exception for a position that is not in the collection.
	 *
	 * @param string $classname the name of the class where the collection exists
	 * @param int    $index     the index in the collection that does not exist
	 *
	 * @return InvalidCollectionIndexException an instance of the exception configured with the provided context
	 */
	public static function forMissingIndex(string $classname, int $index): InvalidCollectionIndexException
	{
		return new self(
			new ExceptionTranslation(
				'base.domain',
				'not_exist_in_collection',
				[
					'index' => $index,
					'class' => $classname,
				]
			),
			sprintf('Index %d does not exist in %s.', $index, $classname),
		);
	}
}
