<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Admin;

use Shfx17\PsModule\Foundation\Exception\InvalidDefinition;
use Shfx17\PsModule\Foundation\Form\Violation;
use Shfx17\PsModule\Foundation\Form\ViolationKind;
use Shfx17\PsModule\Foundation\Module\AbstractModule;
use Shfx17\PsModule\Foundation\Module\Foundation;

abstract class AbstractAdminController extends \ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;

        parent::__construct();

        if (!$this->module instanceof AbstractModule) {
            throw new InvalidDefinition(sprintf('%s requires a module that extends %s.', static::class, AbstractModule::class));
        }
    }

    public function postProcess()
    {
        return $this->isShopMissing() ? false : parent::postProcess();
    }

    /**
     * @return void
     */
    public function initContent()
    {
        if ($this->isShopMissing()) {
            $this->informations[] = $this->shopSelectionMessage();
            $this->context->smarty?->assign('content', $this->content);

            return;
        }

        parent::initContent();
    }

    /**
     * Return true to block the page until a single shop is selected in a multistore.
     */
    protected function requiresShopContext(): bool
    {
        return false;
    }

    final protected function foundation(): Foundation
    {
        return $this->foundationModule()->foundation();
    }

    final protected function foundationModule(): AbstractModule
    {
        /** @var AbstractModule $module checked in the constructor */
        $module = $this->module;

        return $module;
    }

    /**
     * Checks a permission of the current employee: "view", "add", "edit" or "delete".
     */
    final protected function isGranted(string $permission): bool
    {
        if ($this->access($permission)) {
            return true;
        }

        $this->errors[] = $this->trans('You do not have permission to edit this.', [], 'Admin.Notifications.Error');

        return false;
    }

    final protected function violationMessage(Violation $violation): string
    {
        return match ($violation->kind) {
            ViolationKind::Required => $this->trans('The %s field is required.', [$violation->fieldLabel], 'Admin.Notifications.Error'),
            ViolationKind::Invalid => $this->trans('The %s field is invalid.', [$violation->fieldLabel], 'Admin.Notifications.Error'),
            ViolationKind::Custom => $violation->fieldLabel . ': ' . $violation->message,
        };
    }

    /**
     * Address of this controller, including the security token.
     *
     * @param array<int|string, int|string> $parameters
     */
    final protected function url(array $parameters = []): string
    {
        return self::$currentIndex . '&' . http_build_query($parameters + ['token' => $this->token]);
    }

    /**
     * Domain in which the module can translate the few messages PrestaShop has no translation for.
     */
    final protected function translationDomain(): string
    {
        return 'Modules.' . ucfirst((string) $this->module->name) . '.Admin';
    }

    private function isShopMissing(): bool
    {
        return $this->requiresShopContext()
            && \Shop::isFeatureActive()
            && \Shop::getContext() !== \Shop::CONTEXT_SHOP;
    }

    private function shopSelectionMessage(): string
    {
        $links = [];

        foreach (\Shop::getShops(true) as $shop) {
            $links[] = sprintf(
                '<a href="%s"><b>%s</b></a>',
                htmlspecialchars($this->url(['setShopContext' => 's-' . (int) $shop['id_shop']])),
                htmlspecialchars((string) $shop['name']),
            );
        }

        return $this->trans('Select a shop to continue:', [], $this->translationDomain())
            . ' ' . implode(', ', $links);
    }
}
