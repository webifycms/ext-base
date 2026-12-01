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

namespace Webify\Base\Domain\ValueObject;

use Webify\Base\Domain\Exception\InvalidExtensionSlugException;

/**
 * The short lowercase name of an extension, such as `ext-admin`.
 *
 * It follows the same rule as every other slug in the system, so it is safe to
 * use in a web address and in a folder name.
 */
final readonly class ExtensionSlug extends Slug
{
	/**
	 * {@inheritDoc}
	 */
	protected function throwException(string $value): never
	{
		throw InvalidExtensionSlugException::forInvalid($value);
	}
}
