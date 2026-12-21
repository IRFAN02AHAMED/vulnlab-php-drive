<?php

require __DIR__ . '/../src/bootstrap.php';

use MiniDrive\AdminController;
use MiniDrive\FileController;
use Symfony\Component\HttpFoundation\Exception\RequestExceptionInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

$request = Request::createFromGlobals();
$files = new FileController($request);
$admin = new AdminController($request);

$routes = [
    'GET /'           => [$files, 'index'],
    'GET /search'     => [$files, 'search'],
    'POST /upload'    => [$files, 'upload'],
    'POST /import'    => [$files, 'importUrl'],
    'GET /download'   => [$files, 'download'],
    'GET /share'      => [$files, 'share'],
    'POST /delete'    => [$files, 'delete'],
    'GET /admin/ping' => [$admin, 'ping'],
    'GET /admin/page' => [$admin, 'page'],
];

$handler = $routes[$request->getMethod() . ' ' . $request->getPathInfo()] ?? null;
try {
    $response = $handler ? $handler() : new Response('Not found', 404);
} catch (RequestExceptionInterface $e) {
    $response = new Response('Bad request', 400);
}
$response->send();
