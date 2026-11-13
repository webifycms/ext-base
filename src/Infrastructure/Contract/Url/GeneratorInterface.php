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

use Webify\Base\Domain\ValueObject\ResourcePath;

/**
 * Builds the addresses of the site's pages.
 */
interface GeneratorInterface
{
	/**
	 * The address of a named route.
	 *
	 * @param string            $name       the name to get the route
	 * @param array<int|string> $parameters route values to substitute into placeholders; any
	 *                                      parameter that does not match a placeholder is
	 *                                      appended as a query string parameter
	 * @param Type              $type       the url type, default relative
	 */
	public function route(string $name, array $parameters = [], Type $type = Type::Relative): string;

	/**
	 * The address of a resource path.
	 *
	 * @param array<int|string, mixed> $query the query parametrs
	 * @param Type                     $type  the url type, default relative
	 */
	public function to(ResourcePath $path, array $query = [], Type $type = Type::Relative): string;

	/**
	 * The address of a plain path, such as a file or a direct link, built from
	 * the site's base address.
	 *
	 * @param string                   $path  the path to resolve, typically starting with `/`
	 * @param array<int|string, mixed> $query the query parametrs
	 * @param Type                     $type  the URL type, default relative
	 */
	public function path(string $path, array $query = [], Type $type = Type::Relative): string;
}
