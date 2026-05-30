<?php

class LogWriter
{
    private $config;

    public function __construct($config)
    {
        $this->config = $config;
    }

    public function add(): void
    {
        $code = $_POST["code"] ?? "";
        if ($code != "ERR_WEBEID_USER_CANCELLED" && $code != "ERR_WEBEID_EXTENSION_UNAVAILABLE") {
            error_log("[web-eid] extension error: $code\n");
        }
        header("HTTP/1.0 204 No Content");
    }
}
