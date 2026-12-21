<?php

namespace MiniDrive;

use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

class FileController
{
    const ALLOWED_EXTENSIONS = ['txt', 'csv', 'pdf', 'png', 'jpg', 'jpeg', 'gif'];

    private $request;
    private $storage;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->storage = new Filesystem(new LocalFilesystemAdapter(Config::uploadDir()));
    }

    public function index()
    {
        $prefs = json_decode($this->request->cookies->get('prefs', '{}'), true);
        return new Response(View::render('index', ['files' => $this->find(''), 'q' => '', 'theme' => $prefs['theme'] ?? 'light']));
    }

    public function search()
    {
        $q = $this->request->query->get('q', '');
        return new Response(View::render('index', ['files' => $this->find($q), 'q' => $q, 'theme' => 'light']));
    }

    public function upload()
    {
        $file = $this->request->files->get('file');
        if (!$file || !$file->isValid()) {
            return new Response('No file uploaded', 400);
        }
        return $this->store($file->getClientOriginalName(), function ($name) use ($file) {
            $file->move(Config::uploadDir(), $name);
        });
    }

    public function importUrl()
    {
        $url = (string) $this->request->request->get('url');
        try {
            $body = SafeFetcher::fetch($url);
        } catch (\InvalidArgumentException $e) {
            return new Response($e->getMessage(), 400);
        } catch (\Exception $e) {
            return new Response('Import failed', 502);
        }
        $name = basename(parse_url($url, PHP_URL_PATH)) ?: 'import.txt';
        return $this->store($name, function ($stored) use ($body) {
            $this->storage->write($stored, $body);
        });
    }

    public function download()
    {
        return $this->fileResponse($this->request->query->get('name'));
    }

    public function share()
    {
        $id = (int) $this->request->query->get('id');
        if (!hash_equals(self::shareToken($id), (string) $this->request->query->get('token'))) {
            return new Response('Invalid share token', 403);
        }
        $stmt = Database::connect()->prepare('SELECT name FROM files WHERE id = ?');
        $stmt->execute([$id]);
        return $this->fileResponse($stmt->fetchColumn());
    }

    public function delete()
    {
        $name = basename((string) $this->request->request->get('name'));
        $this->storage->delete($name);
        Database::connect()->prepare('DELETE FROM files WHERE name = ?')->execute([$name]);
        return new RedirectResponse('/');
    }

    public static function shareToken($id)
    {
        return hash_hmac('sha256', (string) $id, Config::env('APP_SECRET'));
    }

    private function find($q)
    {
        $stmt = Database::connect()->prepare('SELECT id, name, original_name, size FROM files WHERE original_name LIKE ? ORDER BY id DESC');
        $stmt->execute(["%$q%"]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    private function fileResponse($name)
    {
        $path = Config::uploadPath($name);
        if (!$path) {
            return new Response('Not found', 404);
        }
        $response = new BinaryFileResponse($path);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        return $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT);
    }

    private function store($originalName, callable $write)
    {
        $original = basename(str_replace('\\', '/', $originalName));
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            return new Response('File type not allowed', 400);
        }
        $name = bin2hex(random_bytes(16)) . ".$ext";
        $write($name);
        Database::connect()->prepare('INSERT INTO files (name, original_name, size) VALUES (?, ?, ?)')
            ->execute([$name, $original, filesize(Config::uploadDir() . "/$name")]);
        return new RedirectResponse('/');
    }
}
