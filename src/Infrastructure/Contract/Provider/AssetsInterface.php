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

namespace Webify\Base\Infrastructure\Contract\Provider;

use Webify\Base\Application\Assets\ProviderInterface;
use Webify\Base\Infrastructure\ValueObject\Assets\Owner;

/**
 * A source of files for the browser, such as a theme or an extension.
 *
 * The files are copied into the public web folder under
 * `public/assets/<directory>/`, where the folder name comes from
 * {@see getId()}. {@see Owner} is the one place that mapping is made.
 */
interface AssetsInterface extends ProviderInterface
{
	/**
	 * The id of this source: `app`, a theme id (`canvas`), an extension id
	 * (`ext-admin`).
	 *
	 * The id names the source in a file name (`canvas:css/app.css`) and is the
	 * only thing the published folder name is built from. It must therefore
	 * stay the same for as long as the source exists: changing it leaves the
	 * old folder behind and breaks every name that pinned it.
	 */
	public function getId(): string;

	/**
	 * The absolute path of the folder holding the files to publish.
	 *
	 * The folder's contents are copied into `public/assets/<directory>/` when
	 * publishing. An optional `imports.json` beside it names the files a page may
	 * import and is deliberately never copied into the web folder.
	 */
	public function getDirectory(): string;
}
