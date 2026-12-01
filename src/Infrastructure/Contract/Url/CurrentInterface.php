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

namespace Webify\Base\Infrastructure\Contract\Url;

use Webify\Base\Infrastructure\Exception\CurrentUrlUnavailableException;

/**
 * The addresses of the request being handled.
 *
 * These are kept apart from {@see GeneratorInterface} on purpose. Building
 * an address from its arguments works anywhere; these two read the request in
 * flight and mean nothing at all outside the web. Keeping them apart lets a
 * console command use the generator without also having to answer "which
 * address is the current one?".
 */
interface CurrentInterface
{
	/**
	 * The address of the request being handled.
	 *
	 * The path is taken from the request as it arrived, so when the site lives
	 * in a subfolder the returned path already includes it and is not given the
	 * folder a second time.
	 *
	 * @param Type $type      the url type, default relative
	 * @param bool $withQuery whether to keep the query string, default true
	 *
	 * @throws CurrentUrlUnavailableException if there is no request being handled
	 */
	public function current(Type $type = Type::Relative, bool $withQuery = true): string;

	/**
	 * The address of the page the visitor came from, or null when there is no
	 * such page this site should link back to.
	 *
	 * Null is an ordinary answer, not a failure: a direct visit has no
	 * referring page, and the header is often withheld by privacy settings and
	 * by the `Referrer-Policy` response header. A header naming another site is
	 * dropped here rather than handed back, so nobody can send a visitor off to
	 * somewhere else.
	 *
	 * @param Type $type the url type, default relative
	 */
	public function previous(Type $type = Type::Relative): ?string;
}
