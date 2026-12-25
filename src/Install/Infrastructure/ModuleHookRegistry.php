<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Infrastructure;

use Shfx17\PsModule\Foundation\Exception\PersistenceFailed;
use Shfx17\PsModule\Foundation\Install\Domain\HookRegistry;

final class ModuleHookRegistry implements HookRegistry
{
    public function __construct(private readonly \Module $module) {}

    public function isRegistered(string $hook): bool
    {
        return (bool) $this->module->isRegisteredInHook($hook);
    }

    public function register(string $hook): void
    {
        if (!$this->module->registerHook($hook)) {
            throw new PersistenceFailed('PrestaShop refused to register it.');
        }
    }

    public function unregister(string $hook): void
    {
        if (!$this->module->unregisterHook($hook)) {
            throw new PersistenceFailed('PrestaShop refused to unregister it.');
        }
    }
}
