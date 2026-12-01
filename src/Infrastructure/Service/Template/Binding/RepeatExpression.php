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

namespace Webify\Base\Infrastructure\Service\Template\Binding;

/**
 * A repeat split into the name each item is given and the list it comes from.
 *
 * The two halves are kept apart because they are used at different moments:
 * the list is read once from the surrounding data, and the name is what the
 * item's own markup reads while it is repeated.
 */
final readonly class RepeatExpression
{
	/**
	 * @param string         $itemName   the name one item is available under inside the repeat
	 * @param PathExpression $collection the path of the list to walk
	 */
	public function __construct(
		public string $itemName,
		public PathExpression $collection,
	) {}
}
