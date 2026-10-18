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

use RuntimeException;

/**
 * The asset pipeline contract.
 *
 * A pipeline is shared by every asset provider in the system; the provider is
 * passed in per call rather than baked into the implementation. That is what
 * lets the application, the theme and every extension resolve assets through
 * the same service without any of them owning it.
 */
interface AssetsPipelineInterface
{
	/**
	 * Resolves the full HTML tags (script + associated CSS links) needed to
	 * load an entry point, since a single entry can pull in CSS and dependency
	 * chunks that must be emitted alongside it.
	 *
	 * How an entry point is resolved — or whether it can be at all — is the
	 * pipeline's own business, so implementations are free to refuse entry
	 * points they do not manage.
	 *
	 * @param AssetsProviderInterface $provider the owner of the entry point
	 * @param string                  $entry    the entry point name
	 *
	 * @throws RuntimeException when the implementation cannot resolve the entry
	 *                          point for the given provider
	 */
	public function entrypoint(AssetsProviderInterface $provider, string $entry): string;

	/**
	 * Resolves the URL for a single static asset (image, font, etc.).
	 *
	 * @param AssetsProviderInterface $provider the owner of the asset
	 * @param string                  $entry    the asset path
	 */
	public function url(AssetsProviderInterface $provider, string $entry): string;
}
