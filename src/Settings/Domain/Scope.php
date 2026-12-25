<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Settings\Domain;

enum Scope
{
    /** The shop, group or "all shops" selected in the back office. */
    case Current;
    /** The value inherited by every shop. */
    case Global;
}
