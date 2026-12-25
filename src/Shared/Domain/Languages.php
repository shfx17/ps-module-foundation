<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Shared\Domain;

interface Languages
{
    /**
     * @return array<int, string> ISO codes of all installed languages, indexed by language id
     */
    public function isoCodes(): array;

    public function currentId(): int;
}
