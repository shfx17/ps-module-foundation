<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Exception;

/**
 * PrestaShop or the filesystem refused to store something.
 */
final class PersistenceFailed extends \RuntimeException implements FoundationException {}
