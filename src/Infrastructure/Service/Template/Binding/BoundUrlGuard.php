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

namespace Webify\Base\Infrastructure\Service\Template\Binding;

use function in_array;
use function preg_match;
use function preg_replace;
use function strcspn;
use function strpos;
use function strtolower;
use function substr;
use function trim;

/**
 * Checks the addresses a page writes into `href`, `src` and `poster`.
 *
 * A browser treats some addresses as instructions, so escaping alone is not
 * enough. The guard cleans an address and says whether the browser may follow
 * it; the cleaned form is also used when reporting a refused address.
 *
 * 1. Removes line breaks and other invisible characters, because a browser
 *    removes them too and could otherwise read a hidden address as code.
 * 2. Reads the leading scheme, the part before a colon that comes before any
 *    `/`, `?`, `#` or `\`.
 * 3. Allows web addresses and ordinary paths, plus mail and telephone links
 *    only in `href`; everything else is refused.
 */
final readonly class BoundUrlGuard
{
	/**
	 * Schemes that are safe in every address a page may write.
	 *
	 * @var list<string>
	 */
	private const array SCHEMES = ['http', 'https'];

	/**
	 * Schemes that are safe only when a link opens a mail or telephone app.
	 *
	 * @var list<string>
	 */
	private const array LINK_SCHEMES = ['mailto', 'tel'];

	/**
	 * Checks an address and returns it in the form the browser will read.
	 *
	 * @return array{safe: bool, value: string} whether the address may be written and its cleaned form
	 */
	public static function check(string $value, string $target): array
	{
		$clean = preg_replace('/[\x00-\x1F\x7F]/', '', $value);

		if (null === $clean) {
			return ['safe' => false, 'value' => $value];
		}

		$clean    = trim($clean);
		$boundary = strcspn($clean, '/?#\\');
		$colon    = strpos(substr($clean, 0, $boundary), ':');

		if (false === $colon) {
			return ['safe' => true, 'value' => $clean];
		}

		$scheme = strtolower(substr($clean, 0, $colon));

		if (1 !== preg_match('/^[a-z][a-z0-9+.-]*$/', $scheme)) {
			return ['safe' => true, 'value' => $clean];
		}

		if (in_array($scheme, self::SCHEMES, true)) {
			return ['safe' => true, 'value' => $clean];
		}

		if ('href' === $target && in_array($scheme, self::LINK_SCHEMES, true)) {
			return ['safe' => true, 'value' => $clean];
		}

		return ['safe' => false, 'value' => $clean];
	}
}
