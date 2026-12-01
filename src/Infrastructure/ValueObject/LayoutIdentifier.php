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

namespace Webify\Base\Infrastructure\ValueObject;

use Webify\Base\Domain\ValueObject\Slug;
use Webify\Base\Infrastructure\Exception\InvalidLayoutIdentifierException;

/**
 * The short name a theme gives one of its layouts, such as `default`.
 *
 * It follows the same rule as every other slug, so a name can be stored in a
 * manifest and compared without a second check. It lives beside the other
 * layout types rather than in the business layer: only the theme manifest and
 * the renderer name a layout, so the business rules never use this word.
 */
final readonly class LayoutIdentifier extends Slug
{
	/**
	 * {@inheritDoc}
	 */
	protected function throwException(string $value): never
	{
		throw InvalidLayoutIdentifierException::forInvalid($value);
	}
}
