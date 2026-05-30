<?php

class Template
{
    public function getHtml(string $template, array $data = []): string
    {
        if (!file_exists($template)) {
            throw new Exception("Template not found: $template");
        }
        extract($data);
        ob_start();
        require $template;
        $html = ob_get_contents();
        ob_end_clean();
        return $html;
    }
}
