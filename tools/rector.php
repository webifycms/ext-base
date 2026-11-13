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

use Webify\Tools\Rector\Rector;

return new Rector()
	->initialize(
		[
			dirname(__DIR__) . '/src',
			dirname(__DIR__) . '/test',
		]
	)->withPhpSets(php84: true)
;
