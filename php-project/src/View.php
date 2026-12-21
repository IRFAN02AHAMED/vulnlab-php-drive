<?php

namespace MiniDrive;

class View
{
    public static function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function render($template, array $vars = [])
    {
        extract($vars);
        ob_start();
        include __DIR__ . "/../templates/$template.php";
        return ob_get_clean();
    }
}
