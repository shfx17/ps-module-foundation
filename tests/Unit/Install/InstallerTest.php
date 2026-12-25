<?php

declare(strict_types=1);

namespace Shfx17\PsModule\Foundation\Tests\Unit\Install;

use PHPUnit\Framework\TestCase;
use Shfx17\PsModule\Foundation\Install\Application\Installer;
use Shfx17\PsModule\Foundation\Install\Domain\InstallationFailed;
use Shfx17\PsModule\Foundation\Tests\Support\RecordingOperation;

final class InstallerTest extends TestCase
{
    /** @var \ArrayObject<int, string> */
    private \ArrayObject $log;

    protected function setUp(): void
    {
        $this->log = new \ArrayObject();
    }

    public function testInstallsInOrderAndUninstallsInReverse(): void
    {
        $installer = new Installer(new RecordingOperation('a', $this->log), new RecordingOperation('b', $this->log));

        $installer->install();
        $installer->uninstall();

        self::assertSame(['+a', '+b', '-b', '-a'], $this->log->getArrayCopy());
    }

    public function testRollsBackOnlyWhatItChanged(): void
    {
        $installer = new Installer(
            new RecordingOperation('a', $this->log),
            new RecordingOperation('existing', $this->log, changes: false),
            new RecordingOperation('c', $this->log),
            new RecordingOperation('broken', $this->log, failsToExecute: true),
            new RecordingOperation('never', $this->log),
        );

        try {
            $installer->install();
            self::fail('The installation should have failed.');
        } catch (InstallationFailed $exception) {
            self::assertSame(['Could not create broken: execute failed.'], $exception->problems);
        }

        self::assertSame(['+a', '+existing', '+c', '-c', '-a'], $this->log->getArrayCopy());
    }

    public function testUninstallRemovesAsMuchAsPossible(): void
    {
        $installer = new Installer(
            new RecordingOperation('a', $this->log),
            new RecordingOperation('stuck', $this->log, failsToUndo: true),
            new RecordingOperation('c', $this->log),
        );

        try {
            $installer->uninstall();
            self::fail('The uninstallation should have failed.');
        } catch (InstallationFailed $exception) {
            self::assertSame(['Could not remove stuck: undo failed.'], $exception->problems);
        }

        self::assertSame(['-c', '-a'], $this->log->getArrayCopy());
    }
}
