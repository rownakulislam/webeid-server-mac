<?php

class Pages
{
    private Template $template;
    private array $data = [];
    private $config;

    public function __construct($config)
    {
        $this->config = $config;
        $this->template = new Template();
    }

    private function generateCsrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $_SESSION["csrf-token"] = $token;
        return $token;
    }

    public function login(): void
    {
        $this->data["content"] = $this->template->getHtml(__DIR__ . "/../tpl/login.phtml", $this->data);
    }

    public function welcome(): void
    {
        $this->data["auth_user"] = $_SESSION["auth-user"];
        $this->data["content"] = $this->template->getHtml(__DIR__ . "/../tpl/welcome.phtml", $this->data);
    }

    public function __destruct()
    {
        $this->data["token"] = $this->generateCsrfToken();
        echo $this->template->getHtml(__DIR__ . "/../tpl/site.phtml", $this->data);
    }
}
