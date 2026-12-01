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

namespace Webify\Base\Infrastructure\Contract\Template;

/**
 * How a rendered page is placed in a layout.
 *
 * A layout named by text is a layout identifier the theme offers. This enum
 * carries the two choices a name cannot express: let the theme decide, or
 * treat the page as a whole document of its own.
 */
enum LayoutSelection
{
	/**
	 * Use the layout the theme says is the default.
	 */
	case Auto;

	/**
	 * The page is a complete document; no layout is used.
	 */
	case None;
}
