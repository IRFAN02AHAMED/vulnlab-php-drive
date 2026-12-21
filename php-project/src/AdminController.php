<?php

namespace MiniDrive;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminController
{
    const PAGES = ['about'];

    private $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function ping()
    {
        if (!$this->isAdmin()) {
            return new Response('Admin only', 403);
        }
        $host = $this->request->query->get('host', '127.0.0.1');
        if (!filter_var($host, FILTER_VALIDATE_IP) && !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return new Response('Invalid host', 400);
        }
        return new Response('<pre>' . shell_exec('ping -c 1 -W 2 ' . escapeshellarg($host) . ' 2>&1') . '</pre>');
    }

    public function page()
    {
        if (!$this->isAdmin()) {
            return new Response('Admin only', 403);
        }
        $name = $this->request->query->get('name', 'about');
        if (!in_array($name, self::PAGES, true)) {
            return new Response('Not found', 404);
        }
        ob_start();
        include __DIR__ . "/../templates/$name.php";
        return new Response(ob_get_clean());
    }

    private function isAdmin()
    {
        return hash_equals(Config::env('ADMIN_TOKEN'), (string) $this->request->cookies->get('admin_token', ''));
    }
}
