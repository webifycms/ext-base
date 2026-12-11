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
 * Outcome of publishing: one entry per source that was published.
 */
final readonly class PublishAssetsResult
{
	/**
	 * @param list<array{label: string, id: string}> $published
	 */
	public function __construct(public array $published) {}
}
