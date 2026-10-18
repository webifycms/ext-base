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

namespace Webify\Base\Test\Unit\Contract\Fixture;

use Webify\Base\Contract\ArraySearchHelper;

/**
 * A subject carrying the trait under test.
 *
 * The trait is exercised through a named class rather than an anonymous one
 * because the subject has to be typed: a property holding an anonymous class
 * instance can only be `mixed`, and `mixed` is exactly what cannot be called.
 *
 * @internal
 */
final class ArraySearchSubject
{
	use ArraySearchHelper;
}
