<?php

declare(strict_types=1);

namespace DemoFoundation;

final class DemoBanner extends \ObjectModel
{
    /** @var int */
    public $position = 0;

    /** @var bool */
    public $active = true;

    /** @var string|array<int, string> */
    public $title;

    /** @var array<string, mixed> */
    public static $definition = [
        'table' => 'demo_banner',
        'primary' => 'id_demo_banner',
        'multilang' => true,
        'multishop' => true,
        'fields' => [
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'title' => ['type' => self::TYPE_STRING, 'lang' => true, 'required' => true, 'validate' => 'isGenericName', 'size' => 255],
        ],
    ];
}
