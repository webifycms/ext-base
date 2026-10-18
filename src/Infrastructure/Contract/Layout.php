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
 * How a rendered view is wrapped.
 *
 * A `string` layout (the render argument) names a layout template inside the
 * reserved `layouts/` folder; this enum carries the two cases a name cannot
 * express — use the active theme's declared layout, or use none at all.
 */
enum Layout
{
	/**
	 * Wrap in the active theme's declared document layout (the default).
	 */
	case Theme;

	/**
	 * Render the view bare; the caller owns the whole document.
	 */
	case None;
}
