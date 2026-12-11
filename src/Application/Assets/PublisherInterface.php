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
 * Copies the files of one source into the public web folder so that a browser
 * can fetch them.
 */
interface PublisherInterface
{
	/**
	 * Copies the given source's files into the public web folder.
	 *
	 * The files land in `public/assets/` in a folder named after the source's
	 * id. Nothing is copied when that folder already holds a complete copy of
	 * the source — a small marker file records that it does. A folder that is
	 * incomplete or out of date is brought back in line with the source.
	 */
	public function publish(ProviderInterface $provider): void;
}
