<?php

declare(strict_types=1);

// PrestaShop declares FooCore and generates "class Foo extends FooCore" at runtime.
// This writes the same declarations to a file, so that PHPStan can see them.

[, $source, $target] = $argv;
$code = "<?php\n";

/** @var SplFileInfo $file */
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source . '/classes')) as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    if (preg_match('/^(abstract\s+)?class\s+(\w+)Core\b/m', (string) file_get_contents($file->getPathname()), $matches) === 1) {
        $code .= sprintf("%sclass %s extends %sCore {}\n", $matches[1], $matches[2], $matches[2]);
    }
}

file_put_contents($target, $code);
