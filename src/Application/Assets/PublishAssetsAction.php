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

namespace Webify\Base\Application\Assets;

/**
 * Publishes the files of every source the site uses.
 *
 * 1. Asks for the sources in the order files are resolved.
 * 2. Publishes each one through the shared publisher.
 * 3. Returns one entry per source, naming its class and id for the report.
 *
 * Each source writes into a folder named after its own id, so the order cannot
 * make one source overwrite another — it only keeps the report in the same
 * order the site resolves files. A source that cannot be published stops the
 * command and the problem is reported unchanged.
 */
final readonly class PublishAssetsAction
{
	public function __construct(
		private ProviderQueryInterface $providers,
		private PublisherInterface $publisher,
	) {}

	/**
	 * Publishes every source the query reports.
	 */
	public function __invoke(): PublishAssetsResult
	{
		$published = [];

		foreach ($this->providers->all() as $provider) {
			$this->publisher->publish($provider);

			$published[] = [
				'label' => $provider::class,
				'id'    => $provider->getId(),
			];
		}

		return new PublishAssetsResult($published);
	}
}
