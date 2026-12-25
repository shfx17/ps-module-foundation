<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Admin;

/**
 * Immutable description of a list column.
 */
final class Column
{
    /**
     * @param array<string, mixed> $options options of PrestaShop's HelperList
     */
    private function __construct(
        public readonly string $name,
        private readonly array $options,
    ) {}

    public static function id(string $name, string $label = 'ID'): self
    {
        return new self($name, ['title' => $label, 'align' => 'center', 'class' => 'fixed-width-xs']);
    }

    public static function text(string $name, string $label): self
    {
        return new self($name, ['title' => $label]);
    }

    public static function dateTime(string $name, string $label): self
    {
        return new self($name, ['title' => $label, 'type' => 'datetime', 'align' => 'right']);
    }

    /**
     * @param array<int|string, string> $choices labels indexed by value, displayed as a filter
     */
    public static function choice(string $name, string $label, array $choices): self
    {
        return new self($name, ['title' => $label, 'type' => 'select', 'list' => $choices]);
    }

    /**
     * Clickable status of the "active" property.
     */
    public static function status(string $label): self
    {
        return new self('active', [
            'title' => $label,
            'active' => 'status',
            'type' => 'bool',
            'align' => 'center',
            'class' => 'fixed-width-sm',
            'orderby' => false,
        ]);
    }

    /**
     * Drag and drop handle. Requires a "position" field in the entity definition.
     */
    public static function position(string $label): self
    {
        return new self('position', ['title' => $label, 'position' => 'position', 'align' => 'center', 'class' => 'fixed-width-sm']);
    }

    /**
     * Adds or replaces any option supported by HelperList.
     *
     * @param array<string, mixed> $options
     */
    public function withOptions(array $options): self
    {
        return new self($this->name, array_replace($this->options, $options));
    }

    /**
     * @param array<string, mixed> $entityDefinition ObjectModel definition
     *
     * @return array<string, mixed>
     */
    public function toArray(array $entityDefinition): array
    {
        $options = $this->options;
        $field = $entityDefinition['fields'][$this->name] ?? null;

        // The table alias prevents "ambiguous column" errors in joined lists. PrestaShop
        // enables drag and drop only when ordering by a literal "position".
        if ($this->name !== 'position' && ($field !== null || $this->name === $entityDefinition['primary'])) {
            $options += ['filter_key' => (empty($field['lang']) ? 'a!' : 'b!') . $this->name];
        }

        if (($options['type'] ?? null) === 'select') {
            $options += ['filter_type' => 'string'];
        }

        return $options;
    }
}
