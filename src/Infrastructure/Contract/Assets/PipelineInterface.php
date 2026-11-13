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

use RuntimeException;
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;

/**
 * Turns a file name into the address the browser can fetch it from.
 *
 * One service serves every source of files. The source is named in each call
 * rather than fixed inside the service, so the application, the themes and the
 * extensions all get their addresses from the same place without any of them
 * owning it.
 */
interface PipelineInterface
{
	/**
	 * The HTML tags that load an entry point.
	 *
	 * How an entry point turns into tags is up to each implementation — a
	 * bundle may add a stylesheet and a preload link beside its script, a
	 * plain module yields exactly one tag. An implementation may refuse kinds
	 * of entry point it cannot handle, but not a source: any source on the
	 * list may be handed to it.
	 *
	 * @param AssetsInterface $provider the owner of the entry point
	 * @param string          $entry    the entry point name
	 *
	 * @throws RuntimeException when the implementation cannot resolve the entry
	 *                          point for the given provider
	 */
	public function entrypoint(AssetsInterface $provider, string $entry): string;

	/**
	 * The address of a single file, such as an image or a font.
	 *
	 * @param AssetsInterface $provider the owner of the asset
	 * @param string          $entry    the asset path
	 *
	 * @throws RuntimeException when the provider does not publish the asset
	 */
	public function url(AssetsInterface $provider, string $entry): string;

	/**
	 * Whether the source has a file at the given path that can be served.
	 *
	 * This is the check that decides which source wins. An ordinary miss
	 * answers false so the next source is tried, and it must answer for the
	 * same paths {@see self::url()} accepts.
	 *
	 * An implementation may still stop with an error when the site is broken
	 * rather than merely missing the file — a theme whose files were never
	 * built is a deployment mistake, and a plain false would hide it behind an
	 * ordinary not-found.
	 *
	 * @param AssetsInterface $provider the owner of the asset
	 * @param string          $entry    the asset path
	 */
	public function has(AssetsInterface $provider, string $entry): bool;
}
