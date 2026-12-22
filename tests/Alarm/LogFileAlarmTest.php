<?php

use PingThis\Alarm\LogFileAlarm;

class LogFileAlarmTest extends \PHPUnit\Framework\TestCase
{
    public function testLock(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'alarm');
        $dispatcher = new LogFileAlarm($file);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(sprintf('Cannot open %s, file is already in use', $file));

        try {
            new LogFileAlarm($file);
        } finally {
            unset($dispatcher);
            unlink($file);
        }
    }
}
