<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Domain;

interface HookRegistry
{
    public function isRegistered(string $hook): bool;

    public function register(string $hook): void;

    public function unregister(string $hook): void;
}
