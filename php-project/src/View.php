<?php

namespace MiniDrive;

class View
{
    public static function render($template, array $vars = [])
    {
        extract($vars);
        ob_start();
        include __DIR__ . "/../templates/$template.php";
        return ob_get_clean();
    }
}
