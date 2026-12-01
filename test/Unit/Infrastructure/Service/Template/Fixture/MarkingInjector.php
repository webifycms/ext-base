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

namespace Webify\Base\Test\Unit\Infrastructure\Service\Template\Fixture;

use Dom\HTMLDocument;
use Webify\Base\Infrastructure\Contract\Template\DocumentInjectorInterface;

/**
 * Marks the document it is given, so a test can prove the injectors run last.
 */
final readonly class MarkingInjector implements DocumentInjectorInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function inject(HTMLDocument $document): void
	{
		$head = $document->head;

		if (null === $head) {
			return;
		}

		$meta = $document->createElement('meta');

		$meta->setAttribute('name', 'injected');
		$meta->setAttribute('content', 'yes');
		$head->appendChild($meta);
	}
}
