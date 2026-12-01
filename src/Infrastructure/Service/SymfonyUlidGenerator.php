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

namespace Webify\Base\Infrastructure\Service;

use Symfony\Component\Uid\Ulid;
use Webify\Base\Domain\Exception\InvalidUlidException;
use Webify\Base\Domain\Service\UlidGeneratorInterface;

/**
 * Hands out the short, unique codes used to identify things.
 *
 * A code is 128 bits of text that sorts by the time it was made, so a code
 * made later comes after an older one — handy when records are listed newest
 * first.
 */
final readonly class SymfonyUlidGenerator implements UlidGeneratorInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function generate(): string
	{
		return new Ulid()->toBase32();
	}

	/**
	 * {@inheritDoc}
	 */
	public function normalize(string $value): string
	{
		if (!Ulid::isValid($value)) {
			throw InvalidUlidException::forInvalid($value);
		}

		return Ulid::fromString($value)->toBase32();
	}
}
