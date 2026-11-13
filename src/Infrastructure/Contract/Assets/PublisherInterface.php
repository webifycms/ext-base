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

namespace Webify\Base\Infrastructure\Contract\Assets;

use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;

/**
 * Copies the files of a source into the public web folder so that a browser
 * can fetch them.
 */
interface PublisherInterface
{
	/**
	 * Copies the given source's files into the public web folder.
	 *
	 * The files land in `public/assets/<the source's folder>/`. Nothing is
	 * copied when that folder already holds a complete copy of the source — a
	 * small marker file records that it does. A folder that is incomplete or
	 * out of date is brought back in line with the source.
	 */
	public function publish(AssetsInterface $provider): void;
}
