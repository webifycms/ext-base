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
 * Tracks which asset provider owns the template currently being rendered.
 *
 * Asset ownership is a property of the *template*, not of the request: a page
 * template and the layout wrapping it routinely belong to different owners
 * (for example an application page wrapped in a theme layout). The renderer
 * therefore pushes the owner of each resolved template file for the duration of
 * that single `include`, and asset resolution reads the top of the stack.
 *
 * This keeps asset URLs correct for layouts, partials and extension templates
 * without any template needing to declare who it belongs to.
 */
interface AssetsScopeInterface
{
	/**
	 * Sets the default owner used when no template scope is currently pushed.
	 *
	 * This is the application's own asset provider, registered at bootstrap.
	 */
	public function setDefaultOwner(AssetsProviderInterface $provider): void;

	/**
	 * Returns the default owner used when no template scope is currently pushed.
	 */
	public function defaultOwner(): ?AssetsProviderInterface;

	/**
	 * Pushes the owner of the template about to be rendered.
	 */
	public function push(AssetsProviderInterface $provider): void;

	/**
	 * Discards the innermost pushed owner.
	 */
	public function pop(): void;

	/**
	 * Discards every pushed owner, leaving the stack empty.
	 *
	 * Called before a render so a provider leaked by an earlier failed render
	 * cannot be inherited by the next document.
	 */
	public function reset(): void;

	/**
	 * Returns the owner of the template currently being rendered, or `null` when
	 * no render is active.
	 */
	public function current(): ?AssetsProviderInterface;
}
