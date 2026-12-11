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
 * A small thing carrying one value, used to fill the collections in the tests.
 */
final readonly class ExampleItem implements ExampleItemInterface
{
	/**
	 * The value this thing carries.
	 */
	public function __construct(
		private string $value
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function getValue(): string
	{
		return $this->value;
	}
}
