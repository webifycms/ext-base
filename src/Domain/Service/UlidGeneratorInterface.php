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

namespace Webify\Base\Domain\Service;

use Webify\Base\Domain\Exception\InvalidUlidException;

/**
 * Makes the identifiers that name a single record.
 *
 * The identifiers are ULIDs: 26-character codes built from the moment the
 * record was created plus a random part. Because the creation time comes
 * first, the codes sort in the order the records were made, and because of the
 * random part no two records can share one.
 */
interface UlidGeneratorInterface
{
	/**
	 * Makes a new identifier for a record that has just been created.
	 *
	 * @return string the generated ULID
	 */
	public function generate(): string;

	/**
	 * Puts a given value into the exact form an identifier takes, so that two
	 * spellings of the same identifier compare equal.
	 *
	 * @param string $value the valid ULID string for normalize
	 *
	 * @return string the generated ULID
	 *
	 * @throws InvalidUlidException if the provided value is not a valid ULID
	 */
	public function normalize(string $value): string;
}
