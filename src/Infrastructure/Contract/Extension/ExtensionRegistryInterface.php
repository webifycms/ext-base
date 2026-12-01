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

namespace Webify\Base\Infrastructure\Contract\Extension;

/**
 * The extensions this site uses, in the order they were configured.
 *
 * Templates are looked up in the extensions after the application and the
 * themes, so the extensions are resolved once here rather than read from the
 * configuration each time.
 */
interface ExtensionRegistryInterface
{
	/**
	 * Every extension this site uses, in configuration order.
	 *
	 * The order is the priority order: the first one listed wins when two
	 * extensions ship a file with the same name.
	 *
	 * @return list<ExtensionInterface>
	 */
	public function all(): array;
}
