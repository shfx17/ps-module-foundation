<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Media\Domain;

enum RejectionReason
{
    case UploadFailed;
    case TooLarge;
    case UnsupportedFormat;
}
