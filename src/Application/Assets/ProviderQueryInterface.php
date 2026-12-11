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

namespace Webify\Base\Application\Assets;

/**
 * Lists the sources that can publish files.
 *
 * The source of the list stays outside the publishing step, so the same step
 * works whether the sources come from configuration, a theme or an extension.
 */
interface ProviderQueryInterface
{
	/**
	 * Returns the sources in the order files are resolved.
	 *
	 * @return list<ProviderInterface>
	 */
	public function all(): array;
}
