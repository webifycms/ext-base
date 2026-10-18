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

namespace Webify\Base\Infrastructure\Service;

use Webify\Base\Infrastructure\Contract\{AssetsProviderInterface, AssetsScopeInterface};

/**
 * A stack of template asset owners.
 *
 * The renderer pushes the owner of every template file it includes and pops it
 * again afterwards, so a page template and the layout wrapping it each resolve
 * their asset URLs against their own provider without either having to know
 * about the other.
 */
final class AssetsScope implements AssetsScopeInterface
{
	/**
	 * The provider used when no template scope is active.
	 */
	private ?AssetsProviderInterface $defaultOwner = null;

	/**
	 * The stack of template owners, innermost last.
	 *
	 * @var list<AssetsProviderInterface>
	 */
	private array $stack = [];

	/**
	 * {@inheritDoc}
	 */
	public function setDefaultOwner(AssetsProviderInterface $provider): void
	{
		$this->defaultOwner = $provider;
	}

	/**
	 * {@inheritDoc}
	 */
	public function defaultOwner(): ?AssetsProviderInterface
	{
		return $this->defaultOwner;
	}

	/**
	 * {@inheritDoc}
	 */
	public function push(AssetsProviderInterface $provider): void
	{
		$this->stack[] = $provider;
	}

	/**
	 * {@inheritDoc}
	 */
	public function pop(): void
	{
		array_pop($this->stack);
	}

	/**
	 * {@inheritDoc}
	 */
	public function reset(): void
	{
		$this->stack = [];
	}

	/**
	 * {@inheritDoc}
	 */
	public function current(): ?AssetsProviderInterface
	{
		return $this->stack[array_key_last($this->stack)] ?? null;
	}
}
