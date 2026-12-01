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

namespace Webify\Base\Infrastructure\Contract\Url;

/**
 * The shape of an address.
 */
enum Type
{
	/**
	 * A path only, such as `/blog/my-post`. It names no host, so it works
	 * whatever the settings say.
	 */
	case Relative;

	/**
	 * The whole address, such as `https://example.com/blog/my-post`.
	 */
	case Absolute;

	/**
	 * An address with no protocol, such as `//example.com/blog/my-post`. The
	 * browser fills in the protocol it is already using.
	 */
	case NetworkPath;
}
