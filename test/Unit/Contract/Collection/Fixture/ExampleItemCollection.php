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

use Webify\Base\Contract\Collection\Collection;

/**
 * A collection that only accepts the small things used in the tests.
 *
 * @extends Collection<ExampleItem>
 */
final class ExampleItemCollection extends Collection
{
	/**
	 * {@inheritDoc}
	 */
	protected function type(): string
	{
		return ExampleItem::class;
	}
}
