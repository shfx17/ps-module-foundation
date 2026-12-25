<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Settings\Domain;

use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;
use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Form\FieldType;

/**
 * The settings of a module: single source of truth for defaults, form, validation and reading.
 */
final class SettingsSchema
{
    /** @var array<string, Field> fields indexed by configuration key */
    public readonly array $fields;

    /**
     * @param string $prefix prepended to every field name, keeps modules from sharing keys by accident
     */
    public function __construct(private readonly string $prefix, Field ...$fields)
    {
        if (preg_match('/^[A-Z][A-Z0-9_]*$/', $prefix) !== 1) {
            throw new InvalidDefinition(sprintf('"%s" is not a valid prefix. Use upper case letters, digits and underscores.', $prefix));
        }

        $indexed = [];
        $categoryTrees = 0;

        foreach ($fields as $field) {
            $key = $this->keyOf($field->name);

            if ($field->type === FieldType::Image) {
                throw new InvalidDefinition(sprintf('Setting "%s" cannot be an image.', $key));
            }

            if (isset($indexed[$key])) {
                throw new InvalidDefinition(sprintf('Setting "%s" is declared more than once.', $key));
            }

            if ($field->type === FieldType::Categories && ++$categoryTrees > 1) {
                throw new InvalidDefinition('PrestaShop can render only one category tree per form.');
            }

            $indexed[$key] = $field;
        }

        $this->fields = $indexed;
    }

    public function keyOf(string $name): string
    {
        return $this->prefix . '_' . strtoupper($name);
    }

    public function field(string $name): Field
    {
        return $this->fields[$this->keyOf($name)]
            ?? throw new InvalidDefinition(sprintf('Setting "%s" is not declared.', $name));
    }
}
