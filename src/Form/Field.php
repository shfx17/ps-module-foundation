<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Form;

use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;
use Shfx17\PsModule\Foundation\Media\Domain\ImageSlot;

/**
 * Immutable description of a single form field.
 *
 * The field owns the rules of its value: how user input is read, when it is valid,
 * and how it is represented in storage.
 */
final class Field
{
    /**
     * @param array<int|string, string> $choices
     * @param (\Closure(mixed): ?string)|null $rule
     */
    private function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly FieldType $type,
        public readonly mixed $default,
        public readonly array $choices = [],
        public readonly bool $required = false,
        public readonly bool $translatable = false,
        public readonly ?string $tab = null,
        public readonly ?string $hint = null,
        public readonly ?ImageSlot $imageSlot = null,
        private readonly ?\Closure $rule = null,
    ) {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name) !== 1) {
            throw new InvalidDefinition(sprintf('"%s" is not a valid field name.', $name));
        }

        if ($translatable && !$type->isTranslatable()) {
            throw new InvalidDefinition(sprintf('Field "%s" of type "%s" cannot be translatable.', $name, $type->value));
        }
    }

    public static function text(string $name, string $label): self
    {
        return self::of($name, $label, FieldType::Text);
    }

    public static function textarea(string $name, string $label): self
    {
        return self::of($name, $label, FieldType::Textarea);
    }

    public static function richText(string $name, string $label): self
    {
        return self::of($name, $label, FieldType::RichText);
    }

    /**
     * The stored value is never sent back to the browser. Submitting a blank field keeps it.
     */
    public static function password(string $name, string $label): self
    {
        return self::of($name, $label, FieldType::Password);
    }

    public static function color(string $name, string $label): self
    {
        return self::of($name, $label, FieldType::Color);
    }

    public static function integer(string $name, string $label): self
    {
        return self::of($name, $label, FieldType::Integer);
    }

    public static function decimal(string $name, string $label): self
    {
        return self::of($name, $label, FieldType::Decimal);
    }

    public static function toggle(string $name, string $label): self
    {
        return self::of($name, $label, FieldType::Toggle);
    }

    /**
     * @param array<int|string, string> $choices labels indexed by value
     */
    public static function select(string $name, string $label, array $choices): self
    {
        return new self($name, $label, FieldType::Select, (string) array_key_first($choices), $choices);
    }

    /**
     * @param array<int|string, string> $choices labels indexed by value
     */
    public static function multiSelect(string $name, string $label, array $choices): self
    {
        foreach (array_keys($choices) as $value) {
            if (str_contains((string) $value, ',')) {
                throw new InvalidDefinition(sprintf('Choice "%s" of field "%s" must not contain a comma.', $value, $name));
            }
        }

        return new self($name, $label, FieldType::MultiSelect, [], $choices);
    }

    public static function categories(string $name, string $label): self
    {
        return self::of($name, $label, FieldType::Categories);
    }

    public static function image(ImageSlot $slot, string $label): self
    {
        return new self($slot->name, $label, FieldType::Image, '', imageSlot: $slot);
    }

    public function required(): self
    {
        return $this->with(['required' => true]);
    }

    public function translatable(): self
    {
        return $this->with(['translatable' => true]);
    }

    public function withDefault(mixed $default): self
    {
        if ($this->violationOf($default, false) !== null) {
            throw new InvalidDefinition(sprintf('The default value of field "%s" is not valid.', $this->name));
        }

        return $this->with(['default' => $default]);
    }

    public function withHint(string $hint): self
    {
        return $this->with(['hint' => $hint]);
    }

    /**
     * @param string $tab label of the form tab this field is displayed on
     */
    public function onTab(string $tab): self
    {
        return $this->with(['tab' => $tab]);
    }

    /**
     * @param \Closure(mixed): ?string $rule returns an error message, or null when the value is valid
     */
    public function withRule(\Closure $rule): self
    {
        return $this->with(['rule' => $rule]);
    }

    /**
     * Turns raw request data into a typed value. Input that has no typed equivalent
     * is returned as a string, so that validation can reject it and the form can show it.
     */
    public function fromInput(mixed $raw): mixed
    {
        if ($this->type->isList()) {
            $items = [];
            $submitted = (array) $raw;
            array_walk_recursive($submitted, static function (mixed $item) use (&$items): void {
                if (is_scalar($item) && (string) $item !== '') {
                    $items[] = (string) $item;
                }
            });

            return $this->castList(array_values(array_unique($items)));
        }

        $text = is_scalar($raw) ? str_replace("\0", '', (string) $raw) : '';

        return match ($this->type) {
            FieldType::Toggle => $text !== '' && $text !== '0',
            FieldType::Integer => $this->castNumber(trim($text), FILTER_VALIDATE_INT),
            FieldType::Decimal => $this->castNumber(str_replace(',', '.', trim($text)), FILTER_VALIDATE_FLOAT),
            FieldType::Textarea, FieldType::RichText => str_replace(["\r\n", "\r"], "\n", $text),
            FieldType::Password => $text,
            default => trim($text),
        };
    }

    public function violationOf(mixed $value, bool $checkRequired = true): ?Violation
    {
        if ($value === null || $value === '' || $value === []) {
            return $checkRequired && $this->required ? Violation::required($this->label) : null;
        }

        if (!$this->accepts($value)) {
            return Violation::invalid($this->label);
        }

        $message = $this->rule === null ? null : ($this->rule)($value);

        return $message === null ? null : Violation::custom($this->label, $message);
    }

    public function toStorage(mixed $value): string
    {
        return match (true) {
            is_array($value) => implode(',', $value),
            is_bool($value) => $value ? '1' : '0',
            // Encoded, so that PrestaShop's HTML purifier cannot alter plain text.
            $this->type === FieldType::Textarea => htmlspecialchars((string) $value, ENT_NOQUOTES),
            default => (string) $value,
        };
    }

    public function fromStorage(string $stored): mixed
    {
        return match ($this->type) {
            FieldType::Toggle => $stored !== '' && $stored !== '0',
            FieldType::Integer => $stored === '' ? null : (int) $stored,
            FieldType::Decimal => $stored === '' ? null : (float) $stored,
            FieldType::MultiSelect, FieldType::Categories => $stored === '' ? [] : $this->castList(explode(',', $stored)),
            FieldType::Textarea => htmlspecialchars_decode($stored, ENT_NOQUOTES),
            default => $stored,
        };
    }

    private static function of(string $name, string $label, FieldType $type): self
    {
        return new self($name, $label, $type, $type->emptyValue());
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function with(array $changes): self
    {
        return new self(...array_replace(get_object_vars($this), $changes));
    }

    private function accepts(mixed $value): bool
    {
        return match ($this->type) {
            FieldType::Toggle => is_bool($value),
            FieldType::Integer => is_int($value),
            FieldType::Decimal => is_int($value) || is_float($value),
            FieldType::Select => is_scalar($value) && array_key_exists((string) $value, $this->choices),
            FieldType::MultiSelect => is_array($value)
                && array_diff(array_map(strval(...), $value), array_map(strval(...), array_keys($this->choices))) === [],
            FieldType::Categories => is_array($value) && array_filter($value, static fn(mixed $id): bool => !is_int($id) || $id < 1) === [],
            FieldType::Textarea, FieldType::RichText => is_string($value),
            FieldType::Color => is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value) === 1,
            // PrestaShop silently strips tags and line breaks here. Rejecting them beats storing a damaged value.
            FieldType::Text, FieldType::Password => is_string($value)
                && strip_tags($value) === $value
                && strpbrk($value, "\r\n") === false,
            FieldType::Image => false,
        };
    }

    /**
     * @return int|float|string|null
     */
    private function castNumber(string $text, int $filter): mixed
    {
        if ($text === '') {
            return null;
        }

        $number = filter_var($text, $filter);

        return $number === false ? $text : $number;
    }

    /**
     * @param list<string> $items
     *
     * @return list<int|string>
     */
    private function castList(array $items): array
    {
        return $this->type === FieldType::Categories ? array_map(intval(...), $items) : $items;
    }
}
