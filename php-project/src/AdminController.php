<?php

namespace MiniDrive;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminController
{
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
        return new Response('<pre>' . shell_exec("ping -c 1 $host") . '</pre>');
    }

    public function page()
    {
        if (!$this->isAdmin()) {
            return new Response('Admin only', 403);
        }
        ob_start();
        include __DIR__ . '/../templates/' . $this->request->query->get('name', 'about') . '.php';
        return new Response(ob_get_clean());
    }

    private function isAdmin()
    {
        return $this->request->cookies->get('role') === 'admin';
    }
}
