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

namespace Webify\Base\Infrastructure\Contract\Assets;

use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Exception\AssetProviderNotFoundException;

/**
 * The sources that ship files for the browser, in the order they win.
 *
 * The order matches the order templates are looked up in
 * ({@see ResolverInterface}): the application first, then the active
 * theme, then the default theme as its fallback, then every configured
 * extension in configuration order. A file name without an owner is looked for
 * in each of them in turn and the first one that has it wins — that is how the
 * application can override a theme, a theme can override the default theme,
 * and any of them can override an extension.
 *
 * A source that ships no files at all does not appear in the list. A source is
 * only left out when it has nothing to offer, never when the file asked for is
 * missing.
 */
interface OwnerRegistryInterface
{
	/**
	 * Registers the application's own files as the first source to check.
	 *
	 * Called once when the application starts, after the container is built.
	 * Registering is all that happens then — the rest of the list is worked out
	 * only when it is needed, so nothing is read from disk at start-up.
	 */
	public function setApplicationProvider(AssetsInterface $provider): void;

	/**
	 * The sources to check, highest priority first; sources that ship no files
	 * are left out.
	 *
	 * @return list<AssetsInterface>
	 *
	 * @throws AssetProviderNotFoundException when the application provider was never registered
	 */
	public function ladder(): array;

	/**
	 * The source with the given id, or null when no source has it.
	 */
	public function byId(string $id): ?AssetsInterface;
}
