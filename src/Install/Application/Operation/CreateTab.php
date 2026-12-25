<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Application\Operation;

use Shfx17\PsModule\Foundation\Exception\PersistenceFailed;
use Shfx17\PsModule\Foundation\Install\Application\Operation;
use Shfx17\PsModule\Foundation\Install\Domain\TabDefinition;
use Shfx17\PsModule\Foundation\Install\Domain\TabRepository;

final class CreateTab implements Operation
{
    public function __construct(
        private readonly TabRepository $tabs,
        private readonly TabDefinition $tab,
        private readonly string $moduleName,
    ) {}

    public function describe(): string
    {
        return sprintf('tab "%s"', $this->tab->className);
    }

    public function execute(): bool
    {
        $owner = $this->tabs->ownerOf($this->tab->className);

        if ($owner === null) {
            $this->tabs->add($this->tab, $this->moduleName);

            return true;
        }

        if (!$this->isOwn($owner)) {
            throw new PersistenceFailed(sprintf('it already belongs to %s.', $owner === '' ? 'PrestaShop' : 'module "' . $owner . '"'));
        }

        return false;
    }

    public function undo(): void
    {
        $owner = $this->tabs->ownerOf($this->tab->className);

        if ($owner !== null && $this->isOwn($owner)) {
            $this->tabs->remove($this->tab->className);
        }
    }

    private function isOwn(string $owner): bool
    {
        return strcasecmp($owner, $this->moduleName) === 0;
    }
}
