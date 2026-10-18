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

namespace Webify\Base\Infrastructure\Exception;

use RuntimeException;
use Webify\Base\Contract\Exception\TranslatableExceptionInterface;
use Webify\Base\Contract\Translation\ExceptionTranslation;

/**
 * Exception thrown when an asset URL is requested but no asset provider can be
 * determined for it.
 */
final class AssetProviderNotFoundException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * Private constructor enforces the use of the factory methods to initiate this exception.
	 *
	 * @param ExceptionTranslation $translation the translation object for this exception
	 * @param string               $message     the exception message (optional)
	 */
	private function __construct(
		public readonly ExceptionTranslation $translation,
		string $message = ''
	) {
		parent::__construct($message);
	}

	/**
	 * Factory method for when no provider is in scope for an asset call.
	 */
	public static function noProviderInScope(): self
	{
		return new self(
			new ExceptionTranslation(
				'base.asset_provider',
				'no_provider_in_scope',
				[]
			),
			'No asset provider is in scope for this asset call. Either the template '
			. 'belongs to a theme or extension that declares no assets provider, or the '
			. 'application never registered its own assets provider.'
		);
	}
}
