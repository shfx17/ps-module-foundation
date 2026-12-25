<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Settings\Application;

use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Form\FieldType;
use Shfx17\PsModule\Foundation\Form\Violation;
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsSchema;
use Shfx17\PsModule\Foundation\Settings\Domain\SettingsStore;
use Shfx17\PsModule\Foundation\Shared\Domain\Languages;

final class SettingsWriter
{
    public function __construct(
        private readonly SettingsSchema $schema,
        private readonly SettingsStore $store,
        private readonly Languages $languages,
    ) {}

    /**
     * Validates the whole form first: nothing is stored unless everything is valid.
     *
     * @param array<string, mixed> $input request data, translatable fields use the "KEY_<language id>" convention
     *
     * @return list<Violation>
     */
    public function save(array $input): array
    {
        $violations = [];
        $writes = [];

        foreach ($this->schema->fields as $key => $field) {
            if ($field->type === FieldType::Password && $field->fromInput($input[$key] ?? null) === '') {
                if ($field->required && (string) $this->store->read($key) === '') {
                    $violations[] = Violation::required($field->label);
                }

                continue;
            }

            $values = [];

            foreach ($this->inputNames($key, $field) as $languageId => $inputName) {
                $value = $field->fromInput($input[$inputName] ?? null);
                $violation = $field->violationOf($value);

                if ($violation !== null) {
                    // One message per field is enough, however many languages are affected.
                    $violations[] = $violation;

                    continue 2;
                }

                $values[$languageId] = $field->toStorage($value);
            }

            $writes[$key] = $field->translatable ? $values : $values[0];
        }

        if ($violations !== []) {
            return $violations;
        }

        foreach ($writes as $key => $value) {
            $this->store->write($key, $value, $this->schema->fields[$key]->type->isStoredAsHtml());
        }

        return [];
    }

    /**
     * @return array<int, string>
     */
    private function inputNames(string $key, Field $field): array
    {
        if (!$field->translatable) {
            return [$key];
        }

        $names = [];

        foreach (array_keys($this->languages->isoCodes()) as $languageId) {
            $names[$languageId] = $key . '_' . $languageId;
        }

        return $names;
    }
}
