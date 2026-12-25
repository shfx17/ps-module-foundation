<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Form;

/**
 * Explains why a value was rejected, without deciding how it is worded for the user.
 */
final class Violation
{
    private function __construct(
        public readonly string $fieldLabel,
        public readonly ViolationKind $kind,
        public readonly string $message = '',
    ) {}

    public static function required(string $fieldLabel): self
    {
        return new self($fieldLabel, ViolationKind::Required);
    }

    public static function invalid(string $fieldLabel): self
    {
        return new self($fieldLabel, ViolationKind::Invalid);
    }

    public static function custom(string $fieldLabel, string $message): self
    {
        return new self($fieldLabel, ViolationKind::Custom, $message);
    }
}
