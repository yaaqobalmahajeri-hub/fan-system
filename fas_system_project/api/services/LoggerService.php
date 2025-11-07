<?php
class LoggerService
{
    public function info($msg)
    {
        error_log($msg);
    }
}
