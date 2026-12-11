<?php

declare(strict_types=1);

namespace App;

/**
 * PSR-4 автозагрузчик: префикс пространства имён → базовая директория.
 */
final class Autoloader
{
    /** @var array<string, string> */
    private array $prefixes = [];

    public function addNamespace(string $prefix, string $baseDir): self
    {
        $prefix = trim($prefix, '\\') . '\\';
        $this->prefixes[$prefix] = rtrim($baseDir, '/\\') . '/';

        // Более длинные (специфичные) префиксы проверяем первыми.
        uksort($this->prefixes, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return $this;
    }

    public function register(): void
    {
        spl_autoload_register($this->load(...));
    }

    private function load(string $class): void
    {
        foreach ($this->prefixes as $prefix => $baseDir) {
            if (!str_starts_with($class, $prefix)) {
                continue;
            }

            $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }

            return;
        }
    }
}
