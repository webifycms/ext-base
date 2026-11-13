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

namespace Webify\Base\Infrastructure\Service\Extension;

use Webify\Base\Infrastructure\Contract\Extension\{ExtensionInterface, ExtensionRegistryInterface};

/**
 * The extensions this site uses, in the order they are configured.
 *
 * The container builder builds every configured extension while it wires their
 * providers, and this gathers them up. That way the rest of the application
 * can walk the extensions without reading the settings or building them a
 * second time.
 */
final readonly class ExtensionRegistry implements ExtensionRegistryInterface
{
	/**
	 * @param list<ExtensionInterface> $extensions the configured extensions, in configuration order
	 */
	public function __construct(private array $extensions) {}

	/**
	 * {@inheritDoc}
	 */
	public function all(): array
	{
		return $this->extensions;
	}
}
