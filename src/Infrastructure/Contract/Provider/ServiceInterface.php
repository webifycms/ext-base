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

namespace Webify\Base\Infrastructure\Contract\Provider;

/**
 * A provider that adds services to the application.
 *
 * `getDefinitions()` runs before the container is built, so the bindings are
 * registered here.
 */
interface ServiceInterface
{
	/**
	 * The bindings this provider contributes.
	 *
	 * @return array<string, mixed> the definitions
	 */
	public function getDefinitions(): array;
}
