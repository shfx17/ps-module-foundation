<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Admin;

use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Form\FieldType;

/**
 * Translates fields to the array structure understood by PrestaShop's HelperForm.
 */
final class HelperFormMapper
{
    /**
     * @param array<string, Field> $fields fields indexed by input name
     *
     * @return array{tabs?: array<string, string>, input: list<array<string, mixed>>}
     */
    public static function map(array $fields): array
    {
        $tabs = [];
        $inputs = [];

        foreach ($fields as $name => $field) {
            if ($field->tab !== null) {
                $tabs[$field->tab] ??= 'tab_' . count($tabs);
            }
        }

        foreach ($fields as $name => $field) {
            $input = self::input($name, $field);

            if ($tabs !== []) {
                // Fields without a tab would be invisible, so they join the first one.
                $input['tab'] = $tabs[$field->tab ?? array_key_first($tabs)];
            }

            $inputs[] = $input;
        }

        return $tabs === [] ? ['input' => $inputs] : ['tabs' => array_flip($tabs), 'input' => $inputs];
    }

    /**
     * Name under which HelperForm looks up the value of a field.
     */
    public static function inputName(string $name, Field $field): string
    {
        return $field->type === FieldType::MultiSelect ? $name . '[]' : $name;
    }

    /**
     * Value in the form HelperForm expects.
     */
    public static function inputValue(Field $field, mixed $value): mixed
    {
        return match ($field->type) {
            FieldType::Toggle => (int) (bool) $value,
            FieldType::MultiSelect, FieldType::Categories => (array) $value,
            FieldType::Password => '',
            default => (string) $value,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function input(string $name, Field $field): array
    {
        $input = [
            'name' => self::inputName($name, $field),
            'label' => $field->label,
            'required' => $field->required,
            'lang' => $field->translatable,
        ];

        if ($field->hint !== null) {
            $input['desc'] = $field->hint;
        }

        return $input + match ($field->type) {
            FieldType::Text => ['type' => 'text'],
            FieldType::Integer, FieldType::Decimal => ['type' => 'text', 'class' => 'fixed-width-sm'],
            FieldType::Textarea => ['type' => 'textarea', 'rows' => 6],
            FieldType::RichText => ['type' => 'textarea', 'autoload_rte' => true],
            FieldType::Password => ['type' => 'password', 'autocomplete' => false],
            FieldType::Color => ['type' => 'color'],
            FieldType::Toggle => [
                'type' => 'switch',
                'is_bool' => true,
                // HelperForm adds translated "Yes" and "No" labels.
                'values' => [['id' => $name . '_on', 'value' => 1], ['id' => $name . '_off', 'value' => 0]],
            ],
            FieldType::Select, FieldType::MultiSelect => [
                'type' => 'select',
                'multiple' => $field->type === FieldType::MultiSelect,
                'options' => ['query' => self::options($field), 'id' => 'value', 'name' => 'label'],
            ],
            FieldType::Categories => [
                'type' => 'categories',
                'tree' => ['id' => $name . '_tree', 'use_checkbox' => true, 'use_search' => true],
            ],
            FieldType::Image => ['type' => 'file'],
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private static function options(Field $field): array
    {
        $options = [];

        foreach ($field->choices as $value => $label) {
            $options[] = ['value' => (string) $value, 'label' => $label];
        }

        return $options;
    }
}
