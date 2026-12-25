<?php

declare(strict_types=1);

// Smarty is a Composer dependency of PrestaShop, so it is missing from the plain sources.
class Smarty
{
    public function assign(string $name, mixed $value): static
    {
        return $this;
    }
}
