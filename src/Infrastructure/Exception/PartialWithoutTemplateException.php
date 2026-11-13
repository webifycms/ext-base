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
use Webify\Base\Infrastructure\Contract\Template\RendererInterface;
use Webify\Base\Infrastructure\Contract\View\ViewInterface;

/**
 * Raised when a fragment is asked for while no template is being built.
 *
 * {@see RendererInterface::partial()} finds a fragment next to the
 * file that asks for it, so when no file is being built there is nothing to
 * look beside.
 *
 * It is a type of its own rather than a reuse of {@see NestedRenderException}:
 * nothing is nested here, and catching that one to cover this would quietly
 * widen the error handling written for the other case.
 */
final class PartialWithoutTemplateException extends RuntimeException implements TranslatableExceptionInterface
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
	 * A fragment was asked for while no template was being built.
	 *
	 * A fragment is found next to the file that asks for it, so with nothing
	 * being built there is no folder to look in. Calling this from a
	 * controller is the usual cause: there, {@see ViewInterface::render()} is
	 * the call that makes sense.
	 *
	 * @param string $template the fragment path that could not be resolved
	 */
	public static function forPartial(string $template): self
	{
		return new self(
			new ExceptionTranslation(
				'base.view',
				'partial_without_template',
				['%template%' => $template]
			),
			'Cannot resolve the fragment "' . $template . '": a fragment is resolved '
			. 'relative to the template that asks for it, and no template is being '
			. 'rendered. ViewInterface::partial() is only meaningful inside a template. '
			. 'Call ViewInterface::render() instead when the caller is not itself a '
			. 'template, such as a controller.'
		);
	}
}
