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

use function sprintf;

/**
 * Raised when a template file cannot be found.
 */
final class TemplateNotFoundException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * Private so that every instance is made through a factory method below,
	 * which attaches the translation key the error page needs.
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
	 * The named page or document does not exist.
	 *
	 * @param string $view the path that was asked for
	 */
	public static function forView(string $view): self
	{
		return new self(
			new ExceptionTranslation(
				'base.view',
				'view_not_found',
				['view' => $view]
			),
			sprintf('View %s not found', $view)
		);
	}

	/**
	 * A template asked for a partial that no source supplies.
	 *
	 * The name is reported rather than the full path, because the same name is
	 * looked for in several packages and the question a reader asks is which
	 * one was meant.
	 *
	 * @param string $partial the partial name that was asked for
	 */
	public static function forPartial(string $partial): self
	{
		return new self(
			new ExceptionTranslation(
				'base.view',
				'partial_not_found',
				['partial' => $partial]
			),
			sprintf('Partial %s not found', $partial)
		);
	}
}
