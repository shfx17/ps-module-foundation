<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Exception;

/**
 * A module described itself incorrectly. This is a programming error, never a user error.
 */
final class InvalidDefinition extends \LogicException implements FoundationException {}
