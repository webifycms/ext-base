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

namespace Webify\Base\Test\Unit\Infrastructure\Theme\Example\Active;

use Webify\Base\Infrastructure\Contract\ServiceProviderInterface;

/**
 * Example theme service provider fixture — declared by the example active
 * theme's manifest `serviceProvider` key and resolved by the generic theme.
 *
 * @internal
 */
final class ExampleActiveServiceProvider implements ServiceProviderInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function getDefinitions(): array
	{
		return [
			'active.definition' => 'active-value',
		];
	}
}
