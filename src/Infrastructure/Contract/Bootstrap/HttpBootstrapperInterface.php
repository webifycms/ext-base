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

namespace Webify\Base\Infrastructure\Contract\Bootstrap;

/**
 * Marks a bootstrapper that only sets up web requests.
 *
 * A console run skips these bootstrappers, so no routes or web middleware are
 * prepared when a command is the whole job.
 */
interface HttpBootstrapperInterface extends BootstrapperInterface {}
