<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Form;

enum ViolationKind
{
    case Required;
    case Invalid;
    case Custom;
}
