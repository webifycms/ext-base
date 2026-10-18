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
use Webify\Base\Infrastructure\Contract\{TemplateRendererInterface, ViewInterface};

/**
 * Exception thrown when a fragment is asked for with no template being rendered to
 * resolve it against, which {@see TemplateRendererInterface::partial()} does.
 *
 * Deliberately its own type rather than a reuse of {@see NestedRenderException}: nothing
 * is nested here, and widening a `catch` on that one to cover this would silently widen
 * error handling for the case it was written for.
 */
final class PartialWithoutTemplateException extends RuntimeException implements TranslatableExceptionInterface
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
	 * Factory method for when {@see ViewInterface::partial()} is called with no
	 * template currently being rendered.
	 *
	 * A fragment path is relative to the file that asks for it, so with nothing
	 * rendering there is no directory to resolve it against. Calling this from a
	 * controller is the usual cause: there, {@see ViewInterface::render()} is the call
	 * that makes sense.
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
