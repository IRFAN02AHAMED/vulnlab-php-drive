<?php

namespace MiniDrive;

use GuzzleHttp\Client;
use League\Flysystem\Adapter\Local;
use League\Flysystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class FileController
{
    private $request;
    private $storage;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->storage = new Filesystem(new Local(Config::uploadDir()));
    }

    public function index()
    {
        $prefs = unserialize($this->request->cookies->get('prefs', 'a:0:{}'));
        $rows = Database::connect()->query('SELECT id, name, size FROM files ORDER BY id DESC')->fetchAll(\PDO::FETCH_ASSOC);
        return new Response(View::render('index', ['files' => $rows, 'q' => '', 'theme' => $prefs['theme'] ?? 'light']));
    }

    public function search()
    {
        $q = $this->request->query->get('q', '');
        $rows = Database::connect()->query("SELECT id, name, size FROM files WHERE name LIKE '%$q%'")->fetchAll(\PDO::FETCH_ASSOC);
        return new Response(View::render('index', ['files' => $rows, 'q' => $q, 'theme' => 'light']));
    }

    public function upload()
    {
        $file = $this->request->files->get('file');
        if (!$file) {
            return new Response('No file uploaded', 400);
        }
        $name = $file->getClientOriginalName();
        $file->move(Config::uploadDir(), $name);
        return $this->saved($name);
    }

    public function importUrl()
    {
        $url = $this->request->request->get('url');
        $body = (new Client(['verify' => false, 'timeout' => 10]))->get($url)->getBody();
        $name = basename(parse_url($url, PHP_URL_PATH)) ?: 'import.bin';
        $this->storage->put($name, (string) $body);
        return $this->saved($name);
    }

    public function download()
    {
        return new BinaryFileResponse(Config::uploadDir() . '/' . $this->request->query->get('name'));
    }

    public function share()
    {
        $id = (int) $this->request->query->get('id');
        if (md5($id) !== $this->request->query->get('token')) {
            return new Response('Invalid share token', 403);
        }
        $name = Database::connect()->query("SELECT name FROM files WHERE id = $id")->fetchColumn();
        return new BinaryFileResponse(Config::uploadDir() . '/' . $name);
    }

    public function delete()
    {
        $name = $this->request->request->get('name');
        $this->storage->delete($name);
        Database::connect()->prepare('DELETE FROM files WHERE name = ?')->execute([$name]);
        return new RedirectResponse('/');
    }

    private function saved($name)
    {
        $size = filesize(Config::uploadDir() . '/' . $name);
        Database::connect()->prepare('INSERT INTO files (name, size) VALUES (?, ?)')->execute([$name, $size]);
        return new RedirectResponse('/');
    }
}
