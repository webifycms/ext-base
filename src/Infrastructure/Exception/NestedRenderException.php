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
use Webify\Base\Infrastructure\Contract\ViewInterface;

/**
 * Exception thrown when a template asks for a whole document while one is already
 * being rendered.
 */
final class NestedRenderException extends RuntimeException implements TranslatableExceptionInterface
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
	 * Factory method for when {@see ViewInterface::render()}
	 * is called from inside a template that is itself being rendered.
	 */
	public static function reentrantRender(string $template): self
	{
		return new self(
			new ExceptionTranslation(
				'base.view',
				'nested_render',
				['template' => $template]
			),
			'Cannot render "' . $template . '" as a full page: a document is already being '
			. 'rendered. A template composes other markup with '
			. 'ViewInterface::partial(), which resolves the template relative to its own '
			. 'caller and never wraps it in a layout, so it cannot nest one document inside '
			. 'another.'
		);
	}
}
