<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Domain;

use Shfx17\PsModule\Foundation\Exception\FoundationException;

final class InstallationFailed extends \RuntimeException implements FoundationException
{
    /**
     * @param non-empty-list<string> $problems
     */
    public function __construct(public readonly array $problems, ?\Throwable $previous = null)
    {
        parent::__construct(implode(' ', $problems), 0, $previous);
    }
}
