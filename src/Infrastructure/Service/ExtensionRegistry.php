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

use Webify\Base\Infrastructure\Contract\{ExtensionInterface, ExtensionRegistryInterface};

/**
 * The configured extensions, resolved once and held in configuration order.
 *
 * The container builder instantiates every configured extension while it wires
 * their providers; this collects them, so the renderer can walk the extensions
 * without reading the configuration or building them a second time.
 */
final readonly class ExtensionRegistry implements ExtensionRegistryInterface
{
	/**
	 * The constructor.
	 *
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
