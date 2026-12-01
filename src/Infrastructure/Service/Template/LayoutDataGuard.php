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

namespace Webify\Base\Infrastructure\Service\Template;

use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Exception\TemplateBindingException;
use Webify\Base\Infrastructure\Service\Template\Binding\{PathExpression, ValueReader};
use Webify\Base\Infrastructure\ValueObject\ResolvedLayout;

use function sprintf;

/**
 * Checks the values a layout and its partials need before a page is bound.
 *
 * A layout is shared by many pages, so its data requirement belongs to the
 * manifest rather than to each page. The check runs before binding: a missing
 * value is a mistake in the controller that chose to render this page, not a
 * gap in the template's markup.
 */
final readonly class LayoutDataGuard
{
	public function __construct(
		private Environment $environment,
		private ValueReader $reader,
		private LoggerInterface $logger,
	) {}

	/**
	 * Checks one chosen layout against the data the page was given.
	 *
	 * A page rendered without a layout never reaches this method. While
	 * developing a missing value is reported; in production it is logged and
	 * the render continues, so one missing field cannot take a page down.
	 *
	 * @param array<string, mixed> $data the values the page was given
	 *
	 * @throws InvalidArgumentException when a declared path is malformed, which the manifest validator prevents
	 */
	public function check(ResolvedLayout $layout, array $data, string $templatePath): void
	{
		$layoutName = $layout->identifier->toNative();

		foreach ($layout->requiredData as $declared) {
			$path = PathExpression::parse($declared);

			if ($this->reader->read($data, $path)['found']) {
				continue;
			}

			if ($this->environment->isDebugEnabled()) {
				throw TemplateBindingException::missingRequiredLayoutData($declared, $layoutName, $templatePath);
			}

			$this->logger->warning(sprintf(
				'Layout "%s" needs "%s", but %s did not pass it; the value will be empty.',
				$layoutName,
				$declared,
				$templatePath
			));
		}
	}
}
