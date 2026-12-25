<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Admin;

use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Form\FieldType;

/**
 * Settings page generated from the settings schema of the module.
 */
abstract class AbstractSettingsController extends AbstractAdminController
{
    private const SUBMIT_ACTION = 'submitFoundationSettings';

    /** @var array<string, mixed>|null input to display again after it was rejected */
    private ?array $rejectedInput = null;

    protected function formTitle(): string
    {
        return $this->trans('Settings', [], 'Admin.Global');
    }

    /**
     * Called after the settings have been stored, for example to clear a cache.
     */
    protected function onSaved(): void {}

    /**
     * @return void
     */
    public function initProcess()
    {
        parent::initProcess();

        if (\Tools::isSubmit(self::SUBMIT_ACTION)) {
            $this->action = 'save_settings';
        }
    }

    /**
     * @return void
     */
    public function initToolbar()
    {
        // The default toolbar offers "Add new", which makes no sense here.
    }

    public function processSaveSettings(): bool
    {
        if (!$this->isGranted('edit')) {
            return false;
        }

        $input = \Tools::getAllValues();
        $violations = $this->foundation()->settingsWriter()->save($input);

        if ($violations !== []) {
            array_push($this->errors, ...array_map($this->violationMessage(...), $violations));
            $this->rejectedInput = $input;

            return false;
        }

        $this->onSaved();
        $this->setRedirectAfter($this->url(['conf' => 6]));

        return true;
    }

    public function renderList()
    {
        return $this->renderSettings();
    }

    private function renderSettings(): string
    {
        $fields = $this->foundationModule()->settingsSchema()->fields;
        $form = HelperFormMapper::map($fields);
        $this->getLanguages();

        $helper = new \HelperForm();
        $this->setHelperDisplay($helper);
        $helper->submit_action = self::SUBMIT_ACTION;

        foreach (array_keys($fields) as $index => $key) {
            $field = $fields[$key];
            $value = $this->displayedValue($key, $field);
            $helper->fields_value[HelperFormMapper::inputName($key, $field)] = $value;

            if ($field->type === FieldType::Categories) {
                $form['input'][$index]['tree']['selected_categories'] = $value;
            }
        }

        return $helper->generateForm([[
            'form' => [
                'legend' => ['title' => $this->formTitle(), 'icon' => 'icon-cogs'],
                'submit' => ['title' => $this->trans('Save', [], 'Admin.Actions')],
            ] + $form,
        ]]);
    }

    private function displayedValue(string $key, Field $field): mixed
    {
        if (!$field->translatable) {
            return HelperFormMapper::inputValue($field, $this->rejectedInput === null
                ? $this->foundation()->settings()->get($field->name)
                : $field->fromInput($this->rejectedInput[$key] ?? null));
        }

        $values = [];

        foreach (array_keys($this->foundation()->languages()->isoCodes()) as $languageId) {
            $values[$languageId] = HelperFormMapper::inputValue($field, $this->rejectedInput === null
                ? $this->foundation()->settings()->get($field->name, $languageId)
                : $field->fromInput($this->rejectedInput[$key . '_' . $languageId] ?? null));
        }

        return $values;
    }
}
