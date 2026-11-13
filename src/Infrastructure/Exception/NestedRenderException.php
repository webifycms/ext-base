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
use Webify\Base\Infrastructure\Contract\View\ViewInterface;

/**
 * Raised when a template asks for a whole page while one is already being
 * built.
 */
final class NestedRenderException extends RuntimeException implements TranslatableExceptionInterface
{
	/**
	 * Private so that every instance is made by one of the factory methods
	 * below, which attach the translation key the error page needs.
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
	 * A template asked for a whole page while one was already being built.
	 *
	 * {@see ViewInterface::render()} is meant for controllers. A template
	 * composes other markup with {@see ViewInterface::partial()}, which never
	 * wraps its result in a layout, so it cannot put one document inside
	 * another.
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
