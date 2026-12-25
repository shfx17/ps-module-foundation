<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Shared\Infrastructure;

use Shfx17\PsModule\Foundation\Shared\Domain\Languages;

final class PrestaShopLanguages implements Languages
{
    public function isoCodes(): array
    {
        $isoCodes = [];

        // Inactive languages are included, so enabling one later does not leave gaps.
        foreach (\Language::getLanguages(false) as $language) {
            if (is_array($language)) {
                $isoCodes[(int) $language['id_lang']] = (string) $language['iso_code'];
            }
        }

        return $isoCodes;
    }

    public function currentId(): int
    {
        return (int) \Context::getContext()?->language?->id;
    }
}
