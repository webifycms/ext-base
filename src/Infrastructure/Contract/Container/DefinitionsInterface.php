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

namespace Webify\Base\Infrastructure\Contract\Container;

/**
 * A group of container definitions kept in one class.
 *
 * The web, logging, event, theme and storage definitions each live in their
 * own class, so the application only has to gather them and each group can be
 * worked on on its own.
 */
interface DefinitionsInterface
{
	/**
	 * The definitions in this group.
	 *
	 * @return array<string, mixed> the PHP-DI definitions
	 */
	public static function getDefinitions(): array;
}
