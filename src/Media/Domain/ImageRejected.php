<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Media\Domain;

use Shfx17\PsModule\Foundation\Exception\FoundationException;

final class ImageRejected extends \RuntimeException implements FoundationException
{
    public function __construct(public readonly RejectionReason $reason)
    {
        parent::__construct('Image rejected: ' . $reason->name);
    }
}
