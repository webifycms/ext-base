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
 * A source of files for the browser, such as a theme or an extension.
 *
 * Copying files needs only the source's id and the folder it lives in. Naming
 * just those two things here keeps publishing independent of the site's
 * settings and of the classes that describe a theme or an extension.
 */
interface ProviderInterface
{
	public function getId(): string;

	public function getDirectory(): string;
}
