<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Install\Application;

use Shfx17\PsModule\Foundation\Install\Domain\InstallationFailed;

/**
 * Applies operations as a unit: either all of them take effect, or none.
 */
final class Installer
{
    /** @var list<Operation> */
    private readonly array $operations;

    public function __construct(Operation ...$operations)
    {
        $this->operations = array_values($operations);
    }

    /**
     * @throws InstallationFailed after everything done so far has been rolled back
     */
    public function install(): void
    {
        $done = [];

        foreach ($this->operations as $operation) {
            try {
                if ($operation->execute()) {
                    $done[] = $operation;
                }
            } catch (\Exception $exception) {
                throw new InstallationFailed(
                    [
                        sprintf('Could not create %s: %s', $operation->describe(), $exception->getMessage()),
                        ...$this->undo($done),
                    ],
                    $exception,
                );
            }
        }
    }

    /**
     * Removes as much as possible, then reports what is left. Calling it again is safe.
     *
     * @throws InstallationFailed
     */
    public function uninstall(): void
    {
        $problems = $this->undo($this->operations);

        if ($problems !== []) {
            throw new InstallationFailed($problems);
        }
    }

    /**
     * @param list<Operation> $operations
     *
     * @return list<string>
     */
    private function undo(array $operations): array
    {
        $problems = [];

        foreach (array_reverse($operations) as $operation) {
            try {
                $operation->undo();
            } catch (\Exception $exception) {
                $problems[] = sprintf('Could not remove %s: %s', $operation->describe(), $exception->getMessage());
            }
        }

        return $problems;
    }
}
