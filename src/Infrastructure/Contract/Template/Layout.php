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
 * How a rendered view is wrapped.
 *
 * A layout named by text — the argument passed when rendering — names a file
 * inside the reserved `layouts/` folder. This enum carries the two cases a
 * name cannot express: use the active theme's own layout, or use none at all.
 */
enum Layout
{
	/**
	 * Wrap in the active theme's own layout (the default).
	 */
	case Theme;

	/**
	 * Render the view on its own; the caller supplies the whole document.
	 */
	case None;
}
