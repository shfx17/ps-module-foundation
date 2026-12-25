<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Infrastructure;

use Shfx17\PsModule\Foundation\Exception\PersistenceFailed;
use Shfx17\PsModule\Foundation\Install\Domain\TabDefinition;
use Shfx17\PsModule\Foundation\Install\Domain\TabRepository;
use Shfx17\PsModule\Foundation\Shared\Domain\Languages;

final class PrestaShopTabRepository implements TabRepository
{
    public function __construct(private readonly Languages $languages) {}

    public function ownerOf(string $className): ?string
    {
        $id = $this->idOf($className);

        return $id === 0 ? null : (string) (new \Tab($id))->module;
    }

    public function add(TabDefinition $tab, string $moduleName): void
    {
        $parentId = 0;

        if ($tab->parentClassName !== '') {
            $parentId = $this->idOf($tab->parentClassName);

            if ($parentId === 0) {
                throw new PersistenceFailed(sprintf('parent tab "%s" does not exist.', $tab->parentClassName));
            }
        }

        $entity = new \Tab();
        $entity->class_name = $tab->className;
        $entity->module = $moduleName;
        $entity->id_parent = $parentId;
        $entity->active = $tab->visible;
        $entity->icon = $tab->icon;
        $entity->name = array_map($tab->labelFor(...), $this->languages->isoCodes());

        if (!$entity->add()) {
            throw new PersistenceFailed('PrestaShop refused to add it.');
        }
    }

    public function remove(string $className): void
    {
        $id = $this->idOf($className);

        if ($id !== 0 && !(new \Tab($id))->delete()) {
            throw new PersistenceFailed('PrestaShop refused to delete it.');
        }
    }

    private function idOf(string $className): int
    {
        return (int) \Tab::getIdFromClassName($className);
    }
}
