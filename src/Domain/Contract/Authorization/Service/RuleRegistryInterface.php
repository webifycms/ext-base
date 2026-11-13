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

namespace Webify\Base\Domain\Contract\Authorization\Service;

use Webify\Base\Domain\Contract\Authorization\{AuthorizableResourceInterface, RuleInterface};

/**
 * Keeps track of the extra conditions that have to be met before access is
 * granted.
 */
interface RuleRegistryInterface
{
	/**
	 * Adds a rule to the list.
	 *
	 * @param RuleInterface $rule the authorization rule to be added
	 */
	public function register(RuleInterface $rule): void;

	/**
	 * Returns every registered rule.
	 *
	 * @return RuleInterface[] an array containing all rules
	 */
	public function getAll(): array;

	/**
	 * Returns the rules that apply to the given resource.
	 *
	 * @param AuthorizableResourceInterface $resource the resource for which applicable rules are to be retrieved
	 *
	 * @return RuleInterface[] an array of policies applicable to the provided resource
	 */
	public function getAllApplicableTo(AuthorizableResourceInterface $resource): array;
}
