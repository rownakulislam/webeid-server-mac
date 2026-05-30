<?php

class Logger extends \Psr\Log\AbstractLogger
{
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        error_log("[web-eid][$level] $message\n");
    }
}
