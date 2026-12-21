<?php

namespace MiniDrive;

class Config
{
    const API_SECRET = 'drive-api-secret-abcdef123456';
    const ADMIN_PASSWORD = 'admin-password-123456789';
    const AWS_ACCESS_KEY_ID = 'AKIAIOSFODNN7EXAMPLE';

    public static function adminToken()
    {
        return getenv('ADMIN_TOKEN') ?: self::ADMIN_PASSWORD;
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
