<?php

declare(strict_types=1);

/*
 * Gives the module a private copy of its dependencies, see "Releasing a module" in the README.
 *
 * Only namespaces shipped in vendor/ are prefixed. PrestaShop, Symfony and other classes
 * provided by the shop, as well as the module's own classes, keep their names.
 */
return [
    'prefix' => 'DemoFoundation\\Vendor',
    'finders' => [
        Isolated\Symfony\Component\Finder\Finder::create()
            ->files()
            ->in(__DIR__)
            ->exclude('build')
            ->notName(['scoper.inc.php', 'composer.lock']),
    ],
    'exclude-namespaces' => [
        '~^$~',
        'DemoFoundation',
        'PrestaShop',
        'PrestaShopBundle',
        'Symfony',
        'Doctrine',
        'Twig',
        'Psr',
    ],
];
