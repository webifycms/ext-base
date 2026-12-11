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
 * A small class the tests use to carry the piece of shared code being checked.
 *
 * The shared code is used through a named class rather than an anonymous one
 * because the tests have to hold it in a typed property: a property holding an
 * anonymous class can only be `mixed`, and `mixed` is exactly what cannot be
 * called.
 *
 * @internal
 */
final class ExampleArraySearchSubject
{
	use ArraySearchHelper;
}
