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

namespace Webify\Base\Domain\Contract\Authentication\Service;

use RuntimeException;
use Webify\Base\Domain\Contract\Authentication\StrategyInterface;

/**
 * Keeps track of the different ways a visitor can sign in.
 */
interface StrategyRegisterInterface
{
	/**
	 * Adds a sign-in method to the list.
	 *
	 * The method is filed under the name it gives in
	 * {@see StrategyInterface::getIdentifier()}.
	 */
	public function register(StrategyInterface $strategy): void;

	/**
	 * Returns the sign-in method filed under the given name.
	 *
	 * Asking for a name that was never registered is an error.
	 *
	 * @throws RuntimeException if the strategy is not found
	 */
	public function get(string $identifier): StrategyInterface;

	/**
	 * Returns every registered sign-in method, filed by name.
	 *
	 * @return array<string, StrategyInterface>
	 */
	public function getAll(): array;
}
