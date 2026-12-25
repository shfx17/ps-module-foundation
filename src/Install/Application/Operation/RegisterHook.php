<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Application\Operation;

use Shfx17\PsModule\Foundation\Install\Application\Operation;
use Shfx17\PsModule\Foundation\Install\Domain\HookRegistry;

final class RegisterHook implements Operation
{
    public function __construct(
        private readonly HookRegistry $hooks,
        private readonly string $hook,
    ) {}

    public function describe(): string
    {
        return sprintf('hook "%s"', $this->hook);
    }

    public function execute(): bool
    {
        if ($this->hooks->isRegistered($this->hook)) {
            return false;
        }

        $this->hooks->register($this->hook);

        return true;
    }

    public function undo(): void
    {
        if ($this->hooks->isRegistered($this->hook)) {
            $this->hooks->unregister($this->hook);
        }
    }
}
