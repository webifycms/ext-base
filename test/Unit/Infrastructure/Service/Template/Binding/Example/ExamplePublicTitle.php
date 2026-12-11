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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Template\Binding\Example;

/**
 * A small object with a public title, used to prove that a template can read a
 * value from an object's public property.
 */
final class ExamplePublicTitle
{
	/**
	 * @param string $title the title the template should read
	 */
	public function __construct(
		public string $title,
	) {}
}
