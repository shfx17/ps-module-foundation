<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Domain;

use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;

final class TabDefinition
{
    public readonly string $parentClassName;

    /** @var non-empty-array<string, string> */
    private readonly array $labels;

    /**
     * @param string $className controller class name without the "Controller" suffix
     * @param string|array<string, string> $label one label, or labels indexed by ISO code
     * @param bool $visible hidden tabs give a controller its permissions without a menu entry
     * @param string $icon Material icon name, displayed for first-level entries only
     */
    public function __construct(
        public readonly string $className,
        string|array $label,
        CoreTab|string $parent = CoreTab::Root,
        public readonly bool $visible = true,
        public readonly string $icon = '',
    ) {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $className) !== 1 || str_ends_with($className, 'Controller')) {
            throw new InvalidDefinition(sprintf('"%s" is not a tab class name. Omit the "Controller" suffix.', $className));
        }

        $labels = is_array($label) ? array_change_key_case($label) : ['en' => $label];

        if ($labels === []) {
            throw new InvalidDefinition(sprintf('Tab "%s" needs a label.', $className));
        }

        $this->labels = $labels;
        $this->parentClassName = $parent instanceof CoreTab ? $parent->value : $parent;
    }

    public function labelFor(string $isoCode): string
    {
        return $this->labels[strtolower($isoCode)]
            ?? $this->labels['en']
            ?? $this->labels[array_key_first($this->labels)];
    }
}
