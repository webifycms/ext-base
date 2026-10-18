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

namespace Webify\Base\Infrastructure\Container\Definitions;

use Symfony\Component\Filesystem\Filesystem;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\{
	AssetsPipelineInterface,
	AssetsPublisherInterface,
	AssetsScopeInterface,
	CurrentUrlInterface,
	DefinitionsInterface,
	TemplateRendererInterface,
	UrlGeneratorInterface,
	ViewInterface,
};
use Webify\Base\Infrastructure\Service\{
	AssetsPublisher,
	AssetsScope,
	View,
};

use function DI\{autowire, get};

/**
 * Theme related definitions.
 */
final class ServiceDefinitions implements DefinitionsInterface
{
	/**
	 * {@inheritDoc}
	 */
	public static function getDefinitions(): array
	{
		return [
			AssetsPublisherInterface::class => autowire(AssetsPublisher::class)
				->constructor(get(ConfigInterface::class), get(Filesystem::class)),
			AssetsScopeInterface::class     => autowire(AssetsScope::class),
			ViewInterface::class            => autowire(View::class)
				->constructor(
					get(UrlGeneratorInterface::class),
					get(AssetsPipelineInterface::class),
					get(TemplateRendererInterface::class),
					get(AssetsScopeInterface::class),
					get(CurrentUrlInterface::class)
				),
		];
	}
}
