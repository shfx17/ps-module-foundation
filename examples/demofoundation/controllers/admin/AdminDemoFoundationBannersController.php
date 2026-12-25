<?php

declare(strict_types=1);

use DemoFoundation\DemoBanner;
use Shfx17\PsModule\Foundation\Admin\AbstractEntityController;
use Shfx17\PsModule\Foundation\Admin\Column;
use Shfx17\PsModule\Foundation\Form\Field;
use Shfx17\PsModule\Foundation\Media\Domain\ImageSlot;

class AdminDemoFoundationBannersController extends AbstractEntityController
{
    protected function entityClass(): string
    {
        return DemoBanner::class;
    }

    protected function formTitle(): string
    {
        return $this->trans('Banner', [], 'Modules.Demofoundation.Admin');
    }

    protected function columns(): array
    {
        return [
            Column::id('id_demo_banner'),
            Column::text('title', $this->trans('Title', [], 'Admin.Global')),
            Column::status($this->trans('Status', [], 'Admin.Global')),
            Column::position($this->trans('Position', [], 'Admin.Global')),
        ];
    }

    protected function fields(): array
    {
        return [
            Field::text('title', $this->trans('Title', [], 'Admin.Global'))->translatable()->required(),
            Field::image(new ImageSlot('cover', maxWidth: 1920), $this->trans('Image', [], 'Admin.Global')),
            Field::toggle('active', $this->trans('Enabled', [], 'Admin.Global'))->withDefault(true),
        ];
    }
}
