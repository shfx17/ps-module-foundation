<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Form;

enum FieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case RichText = 'rich_text';
    case Password = 'password';
    case Color = 'color';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Toggle = 'toggle';
    case Select = 'select';
    case MultiSelect = 'multi_select';
    case Categories = 'categories';
    case Image = 'image';

    public function isList(): bool
    {
        return $this === self::MultiSelect || $this === self::Categories;
    }

    public function isTranslatable(): bool
    {
        return match ($this) {
            self::Text, self::Textarea, self::RichText => true,
            default => false,
        };
    }

    /**
     * Whether the stored representation is HTML and must survive PrestaShop's tag stripping.
     */
    public function isStoredAsHtml(): bool
    {
        return $this === self::Textarea || $this === self::RichText;
    }

    public function emptyValue(): mixed
    {
        return match ($this) {
            self::Toggle => false,
            self::Integer, self::Decimal => null,
            self::MultiSelect, self::Categories => [],
            default => '',
        };
    }
}
