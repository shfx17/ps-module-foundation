<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Admin;

use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;
use Shfx17\PsModule\Foundation\Exception\PersistenceFailed;
use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Form\Violation;
use Shfx17\PsModule\Foundation\Media\Domain\ImageRejected;
use Shfx17\PsModule\Foundation\Media\Domain\ImageSlot;
use Shfx17\PsModule\Foundation\Media\Domain\RejectionReason;
use Shfx17\PsModule\Foundation\Media\Domain\SourceImage;
use Shfx17\PsModule\Foundation\Media\Infrastructure\UploadInspector;
use Shfx17\PsModule\Foundation\Ordering\Application\PositionManager;

/**
 * List and form for an ObjectModel. Table, identifier, languages, multistore
 * and ordering are configured from the ObjectModel definition.
 */
abstract class AbstractEntityController extends AbstractAdminController
{
    /** @var array<string, mixed> */
    private array $entityDefinition;

    private string $primaryKey;

    /** @var array<string, SourceImage> verified uploads indexed by slot name */
    private array $uploads = [];

    /** @var array<string, Field>|null */
    private ?array $formFields = null;

    /**
     * @return class-string<\ObjectModel>
     */
    abstract protected function entityClass(): string;

    /**
     * @return list<Column>
     */
    abstract protected function columns(): array;

    /**
     * @return list<Field>
     */
    abstract protected function fields(): array;

    public function __construct()
    {
        $class = $this->entityClass();
        $this->entityDefinition = $class::$definition;
        $this->className = self::loggableClass($class);
        $this->table = (string) $this->entityDefinition['table'];
        $this->primaryKey = (string) $this->entityDefinition['primary'];
        $this->identifier = $this->primaryKey;
        $this->lang = !empty($this->entityDefinition['multilang']);

        if ($this->isMultishop()) {
            \Shop::addTableAssociation($this->table, ['type' => 'shop']);
        }

        if ($this->isOrdered()) {
            $this->position_identifier = $this->primaryKey;
            $this->_defaultOrderBy = 'position';
        }

        parent::__construct();

        // Set up before the request is processed, because filters depend on the columns.
        foreach ($this->columns() as $column) {
            $this->fields_list[$column->name] = $column->toArray($this->entityDefinition);
        }

        $this->addRowAction('edit');
        $this->addRowAction('delete');
        $this->bulk_actions = [
            'delete' => [
                'text' => $this->trans('Delete selected', [], 'Admin.Actions'),
                'confirm' => $this->trans('Delete selected items?', [], 'Admin.Notifications.Warning'),
                'icon' => 'icon-trash',
            ],
        ];
    }

    protected function formTitle(): string
    {
        return $this->trans('Settings', [], 'Admin.Global');
    }

    /**
     * Called after entities were added, updated, deleted or reordered, for example to clear a cache.
     */
    protected function onChanged(): void {}

    /**
     * @return void
     */
    public function initProcess()
    {
        parent::initProcess();

        if (\Tools::getIsset('deleteSlotImage')) {
            $this->action = 'delete_slot_image';
        }
    }

    public function renderForm()
    {
        $fields = $this->formFields();
        $form = HelperFormMapper::map($fields);
        $id = (int) ($this->object->id ?? 0);

        foreach (array_values($fields) as $index => $field) {
            if ($field->imageSlot !== null && $id > 0) {
                $form['input'][$index] += $this->imagePreview($field->imageSlot, $id);
            }
        }

        if ($this->isMultishop() && \Shop::isFeatureActive()) {
            $form['input'][] = [
                'type' => 'shop',
                'label' => $this->trans('Shop association', [], 'Admin.Global'),
                'name' => 'checkBoxShopAsso',
            ] + (isset($form['tabs']) ? ['tab' => array_key_first($form['tabs'])] : []);
        }

        $this->fields_form = [
            'legend' => ['title' => $this->formTitle(), 'icon' => 'icon-edit'],
            'submit' => ['title' => $this->trans('Save', [], 'Admin.Actions')],
            'buttons' => [[
                'type' => 'submit',
                'name' => 'submitAdd' . $this->table . 'AndStay',
                'title' => $this->trans('Save and stay', [], 'Admin.Actions'),
                'icon' => 'process-icon-save',
                'class' => 'pull-right',
            ]],
        ] + $form;

        if ($id === 0 && !\Tools::isSubmit('submitAdd' . $this->table) && !\Tools::isSubmit('submitAdd' . $this->table . 'AndStay')) {
            $this->fields_value += $this->defaultValues($fields);
        }

        return parent::renderForm();
    }

    /**
     * @return void
     */
    public function validateRules($class_name = false)
    {
        parent::validateRules($class_name);

        $id = (int) \Tools::getValue($this->primaryKey);

        // Images are verified up front, so a bad file does not leave a half-saved entity behind.
        foreach ($this->formFields() as $field) {
            if ($field->imageSlot === null) {
                continue;
            }

            try {
                $upload = (new UploadInspector())->inspect($_FILES[$field->name] ?? null, $field->imageSlot);
            } catch (ImageRejected $exception) {
                $this->errors[] = $field->label . ': ' . $this->rejectionMessage($exception->reason);

                continue;
            }

            if ($upload !== null) {
                $this->uploads[$field->name] = $upload;
            } elseif ($field->required && ($id === 0 || $this->foundation()->images()->url($field->imageSlot, $id) === null)) {
                $this->errors[] = $this->violationMessage(Violation::required($field->label));
            }
        }
    }

    public function processSave()
    {
        $result = parent::processSave();

        if ($result) {
            $this->onChanged();
        }

        return $result;
    }

    public function processStatus()
    {
        $result = parent::processStatus();
        $this->onChanged();

        return $result;
    }

    public function processDelete()
    {
        $id = (int) \Tools::getValue($this->primaryKey);
        $result = parent::processDelete();
        $this->cleanUpAfterDeleted($id);

        return $result;
    }

    public function processDeleteSlotImage(): bool
    {
        $id = (int) \Tools::getValue($this->primaryKey);
        $field = $this->formFields()[(string) \Tools::getValue('deleteSlotImage')] ?? null;

        // Checked here and not only when the action is chosen: PrestaShop also accepts "?action=".
        if (!$this->isGranted('edit') || $field?->imageSlot === null || $id < 1) {
            return false;
        }

        try {
            $this->foundation()->images()->delete($field->imageSlot, $id);
        } catch (PersistenceFailed $exception) {
            $this->errors[] = $exception->getMessage();

            return false;
        }

        $this->onChanged();
        $this->setRedirectAfter($this->url([$this->primaryKey => $id, 'update' . $this->table => '', 'conf' => 7]));

        return true;
    }

    /**
     * Receives the order of the rows currently displayed after one of them was dragged.
     */
    public function ajaxProcessUpdatePositions(): void
    {
        if (!$this->isOrdered() || !$this->isGranted('edit')) {
            $this->respond(403, ['hasError' => true, 'errors' => $this->errors]);

            return;
        }

        // PrestaShop names the parameter after the table, or after the identifier without "id_".
        $rows = \Tools::getValue(substr($this->primaryKey, 3)) ?: \Tools::getValue($this->table);
        $ids = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            // tr_<group>_<id>_<position>
            if (is_string($row) && preg_match('/^tr_[^_]*_(\d+)_/', $row, $matches) === 1) {
                $ids[] = (int) $matches[1];
            }
        }

        if ($ids === []) {
            $this->respond(400, ['hasError' => true, 'errors' => ['No rows received.']]);

            return;
        }

        try {
            $this->positions()->rearrange(...$ids);
        } catch (PersistenceFailed $exception) {
            $this->respond(500, ['hasError' => true, 'errors' => [$exception->getMessage()]]);

            return;
        }

        $this->onChanged();
        $this->respond(200, ['hasError' => false]);
    }

    protected function processBulkDelete()
    {
        $ids = array_map(intval(...), is_array($this->boxes) ? $this->boxes : []);
        $result = parent::processBulkDelete();
        $this->cleanUpAfterDeleted(...$ids);

        return $result;
    }

    protected function beforeAdd($object)
    {
        if ($this->isOrdered() && property_exists($object, 'position')) {
            $object->position = $this->positions()->next();
        }

        return parent::beforeAdd($object);
    }

    /**
     * PrestaShop's extension point for storing images, called for both new and updated entities.
     */
    protected function postImage($id)
    {
        $fields = $this->formFields();

        foreach ($this->uploads as $name => $upload) {
            $slot = $fields[$name]->imageSlot;

            if ($slot === null) {
                continue;
            }

            try {
                $this->foundation()->images()->store($slot, (int) $id, $upload);
            } catch (PersistenceFailed $exception) {
                $this->errors[] = $fields[$name]->label . ': ' . $exception->getMessage();
            }
        }

        return parent::postImage($id);
    }

    final protected function positions(): PositionManager
    {
        return $this->foundation()->positions($this->table, $this->primaryKey);
    }

    private function cleanUpAfterDeleted(int ...$ids): void
    {
        $deleted = false;

        foreach ($ids as $id) {
            // In a multistore, an entity removed from one shop may still exist in another.
            if ($id < 1 || \Validate::isLoadedObject(new $this->className($id))) {
                continue;
            }

            $deleted = true;

            foreach ($this->formFields() as $field) {
                if ($field->imageSlot !== null) {
                    try {
                        $this->foundation()->images()->delete($field->imageSlot, $id);
                    } catch (PersistenceFailed $exception) {
                        $this->warnings[] = $exception->getMessage();
                    }
                }
            }
        }

        if (!$deleted) {
            return;
        }

        if ($this->isOrdered()) {
            $this->positions()->compact();
        }

        $this->onChanged();
    }

    /**
     * @return array<string, Field>
     */
    private function formFields(): array
    {
        if ($this->formFields !== null) {
            return $this->formFields;
        }

        $fields = [];

        foreach ($this->fields() as $field) {
            if ($field->type->isList()) {
                throw new InvalidDefinition(sprintf('Field "%s": ObjectModel cannot store lists.', $field->name));
            }

            $fields[$field->name] = $field;
        }

        return $this->formFields = $fields;
    }

    /**
     * @param array<string, Field> $fields
     *
     * @return array<string, mixed>
     */
    private function defaultValues(array $fields): array
    {
        $values = [];

        foreach ($fields as $name => $field) {
            $value = HelperFormMapper::inputValue($field, $field->default);
            $values[$name] = $field->translatable
                ? array_map(static fn(): mixed => $value, $this->foundation()->languages()->isoCodes())
                : $value;
        }

        return $values;
    }

    /**
     * @return array<string, string>
     */
    private function imagePreview(ImageSlot $slot, int $id): array
    {
        $url = $this->foundation()->images()->url($slot, $id);

        return $url === null ? [] : [
            'image' => sprintf('<img src="%s" alt="" style="max-width: 200px">', htmlspecialchars($url)),
            'delete_url' => htmlspecialchars($this->url([$this->primaryKey => $id, 'deleteSlotImage' => $slot->name])),
        ];
    }

    private function rejectionMessage(RejectionReason $reason): string
    {
        return match ($reason) {
            RejectionReason::TooLarge => $this->trans('Image is too large.', [], $this->translationDomain()),
            RejectionReason::UnsupportedFormat => $this->trans('Filetype not allowed', [], 'Admin.Notifications.Error'),
            RejectionReason::UploadFailed => $this->trans('An error occurred while uploading the image.', [], 'Admin.Notifications.Error'),
        };
    }

    /**
     * PrestaShop 8.1.0 and 8.1.1 refuse to log changes of namespaced entities. The exception interrupts
     * the request after the entity was saved or deleted, so these versions get an alias without a namespace.
     *
     * @param class-string<\ObjectModel> $class
     *
     * @return class-string<\ObjectModel>
     */
    private static function loggableClass(string $class): string
    {
        if (!str_contains($class, '\\') || !in_array(_PS_VERSION_, ['8.1.0', '8.1.1'], true)) {
            return $class;
        }

        /** @var class-string<\ObjectModel> $alias */
        $alias = str_replace('\\', '_', $class);

        if (!class_exists($alias, false)) {
            class_alias($class, $alias);
        }

        return $alias;
    }

    private function isOrdered(): bool
    {
        return isset($this->entityDefinition['fields']['position']);
    }

    private function isMultishop(): bool
    {
        return !empty($this->entityDefinition['multishop']);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function respond(int $status, array $body): void
    {
        // The status matters: PrestaShop's script reports success for every 2xx response.
        http_response_code($status);
        $this->ajaxRender((string) json_encode($body));

        if ($status >= 400) {
            // PrestaShop 9 would wrap the output in a new response with status 200.
            exit;
        }
    }
}
