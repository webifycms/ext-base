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

namespace Webify\Base\Infrastructure\Contract;

/**
 * The configured extensions as objects, in configuration order.
 *
 * The renderer walks the extensions after the application and the themes, so it
 * needs them resolved once rather than reading the configuration itself.
 */
interface ExtensionRegistryInterface
{
	/**
	 * Returns every configured extension, in configuration order.
	 *
	 * The order is the resolution priority: the first listed wins a same-path
	 * collision between two extensions.
	 *
	 * @return list<ExtensionInterface>
	 */
	public function all(): array;
}
