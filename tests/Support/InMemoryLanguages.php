<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Support;

use Shfx17\PsModule\Foundation\Shared\Domain\Languages;

final class InMemoryLanguages implements Languages
{
    /**
     * @param array<int, string> $isoCodes
     */
    public function __construct(private readonly array $isoCodes = [1 => 'en', 2 => 'pl'], private readonly int $currentId = 1) {}

    public function isoCodes(): array
    {
        return $this->isoCodes;
    }

    public function currentId(): int
    {
        return $this->currentId;
    }
}
