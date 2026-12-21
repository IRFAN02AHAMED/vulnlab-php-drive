<?php

namespace MiniDrive;

class Config
{
    public static function env($name)
    {
        $value = getenv($name);
        if ($value === false || $value === '') {
            throw new \RuntimeException("Missing environment variable $name");
        }
        return $value;
    }

    public static function uploadDir()
    {
        return dirname(__DIR__) . '/public/uploads';
    }

    public static function uploadPath($name)
    {
        $dir = realpath(self::uploadDir());
        $path = realpath($dir . '/' . basename((string) $name));
        return $path && is_file($path) && strpos($path, $dir . DIRECTORY_SEPARATOR) === 0 ? $path : null;
    }

    public static function dbPath()
    {
        return dirname(__DIR__) . '/data/app.sqlite';
    }
}
