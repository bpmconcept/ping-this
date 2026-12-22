<?php

namespace PingThis\Alarm;

/**
 * Write alarm messages to a log file.
 */
class LogFileAlarm extends StreamAlarm
{
    public function __construct($file)
    {
        $stream = fopen($file, 'r+');

        if (!flock($stream, LOCK_EX | LOCK_NB)) {
            fclose($stream);
            throw new \RuntimeException(sprintf('Cannot open %s, file is already in use', $file));
        }

        parent::__construct($stream);
    }
}
