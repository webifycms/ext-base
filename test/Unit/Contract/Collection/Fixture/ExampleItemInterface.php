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

namespace Webify\Base\Test\Unit\Contract\Collection\Fixture;

/**
 * The shape of a thing a collection is allowed to hold.
 */
interface ExampleItemInterface
{
	/**
	 * The value this thing carries.
	 */
	public function getValue(): string;
}
