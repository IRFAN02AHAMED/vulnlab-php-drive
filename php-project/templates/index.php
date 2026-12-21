<!doctype html>
<title>Mini Drive</title>
<body style="font-family: sans-serif; max-width: 720px; margin: 2rem auto; background: <?= $theme === 'dark' ? '#222' : '#fff' ?>; color: <?= $theme === 'dark' ? '#eee' : '#111' ?>">
<h1>Mini Drive</h1>

<form method="get" action="/search">
    <input name="q" value="<?= $q ?>" placeholder="Search files">
    <button>Search</button>
</form>
<?php if ($q !== ''): ?><p>Results for: <?= $q ?></p><?php endif; ?>

<h3>Files</h3>
<ul>
<?php foreach ($files as $f): ?>
    <li>
        <a href="/download?name=<?= $f['name'] ?>"><?= $f['original_name'] ?></a> (<?= $f['size'] ?> bytes)
        &middot; <a href="/share?id=<?= $f['id'] ?>&token=<?= \MiniDrive\FileController::shareToken($f['id']) ?>">share link</a>
        <form method="post" action="/delete" style="display:inline">
            <input type="hidden" name="name" value="<?= $f['name'] ?>"><button>delete</button>
        </form>
    </li>
<?php endforeach; ?>
</ul>

<h3>Upload</h3>
<form method="post" action="/upload" enctype="multipart/form-data">
    <input type="file" name="file"><button>Upload</button>
</form>

<h3>Import from URL</h3>
<form method="post" action="/import">
    <input name="url" size="50" placeholder="https://example.com/file.txt"><button>Import</button>
</form>
</body>
