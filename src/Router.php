<?php

class Router
{
    private $config;

    public function __construct($config)
    {
        $this->config = $config;
    }

    public function init()
    {
        $router = new AltoRouter();
        $router->setBasePath("");

        $router->map("GET",  "/",        ["controller" => "Pages",     "method" => "login"]);
        $router->map("GET",  "/logout",  ["controller" => "Auth",      "method" => "logout"]);
        $router->map("POST", "/logger",  ["controller" => "LogWriter", "method" => "add"]);
        $router->map("GET",  "/nonce",   ["controller" => "Auth",      "method" => "getNonce"]);
        $router->map("POST", "/validate",["controller" => "Auth",      "method" => "validate"]);

        if (isset($_SESSION["auth-user"])) {
            $router->map("GET", "/welcome", ["controller" => "Pages", "method" => "welcome"]);
        }

        $match = $router->match();

        if (!$match) {
            header("Location: /");
            return;
        }

        $controller = new $match["target"]["controller"]($this->config);
        $method = $match["target"]["method"];
        call_user_func([$controller, $method], $match["params"], []);
    }
}
