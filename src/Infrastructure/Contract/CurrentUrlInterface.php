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

namespace Webify\Base\Infrastructure\Contract;

use Webify\Base\Infrastructure\Exception\CurrentUrlUnavailableException;

/**
 * The contract for the URLs of the request being handled.
 *
 * Separate from {@see UrlGeneratorInterface} on purpose. Generation is a pure
 * function of its arguments and is available everywhere; these two read mutable
 * state belonging to the request in flight, and mean nothing at all outside HTTP.
 * Keeping them apart is what lets a console command inject a generator without
 * also having to answer "which URL is current?".
 */
interface CurrentUrlInterface
{
	/**
	 * Returns the URL of the request being handled.
	 *
	 * The path is taken from the request as it arrived, so when the application is
	 * mounted below a subdirectory the returned path already includes it and is
	 * not prefixed a second time.
	 *
	 * @param UrlType $type      the url type, default relative
	 * @param bool    $withQuery whether to keep the query string, default true
	 *
	 * @throws CurrentUrlUnavailableException if there is no request being handled
	 */
	public function current(UrlType $type = UrlType::Relative, bool $withQuery = true): string;

	/**
	 * Returns the URL of the page that referred to the one being handled, or null
	 * when there is no such page this application should link back to.
	 *
	 * Null is an ordinary outcome, not a failure: there is no referring page on a
	 * direct visit, and the header is routinely withheld by browser privacy
	 * settings and by the Referrer-Policy response header. It is also withheld on
	 * cross-origin arrivals, and a header naming another origin is dropped here
	 * rather than handed back — a caller redirecting to this value must not be
	 * able to be pointed off-site by whoever sent the request.
	 *
	 * @param UrlType $type the url type, default relative
	 */
	public function previous(UrlType $type = UrlType::Relative): ?string;
}
