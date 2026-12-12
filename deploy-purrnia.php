<?php
// Key-gated deployer for the Purrnia site at iainreid.dev/purrnia.
// PHP-native only (no shell calls): the host scanner quarantines shell-out scripts.
// The server stores only the SHA-256 hash of the deploy key.
// The purrnia repo is public: files are fetched through the GitHub contents API
// (API responses are not CDN-cached, so fetches are fresh).
declare(strict_types=1);

const PURRNIA_KEY_HASH = 'fb57c8f4ba9303f2f909bfe226486a70977d8d95287cc6864753cdb1e4464968';
const PURRNIA_DIR = '/home/iainmcok/public_html/purrnia';
const PURRNIA_REPO_API = 'https://api.github.com/repos/cubixmeow-commits/purrnia/contents/';

header('Content-Type: text/plain; charset=UTF-8');

$key = (string) ($_POST['key'] ?? $_GET['key'] ?? '');
if (!hash_equals(PURRNIA_KEY_HASH, hash('sha256', $key))) {
    http_response_code(404);
    echo "Not found.\n";
    exit;
}

if (($_POST['status'] ?? '') === '1') {
    echo 'site_dir: ' . (is_dir(PURRNIA_DIR) ? 'exists' : 'missing') . "\n";
    foreach (['index.html', 'adventures.html', 'building-purrnia.html', 'purrnia.php', 'about.php', 'movies.php', 'watermelonmowmoney/dashboard.html', 'watermelonmowmoney/dashboard.php', '.user.ini', 'purrnia-map-homepage.png', 'agent-mow.webp', 'peanut-mow.jpg', 'cactus.jpg', 'banana.jpg', 'ghost.jpg', 'mr-meow.jpg', 'mrs-meow.jpg', 'angus.jpg', 'templeton.jpg', 'maya.jpg', 'garro.jpg', 'tony.jpg', 'brappie.jpg', 'group-scene.jpg', 'cactus-adventure-01.html', 'cactus-adventure-01.php', 'empty-stone-01.html', 'empty-stone-01.php', 'cactus-seasick-1.jpg', 'cactus-seasick-2.jpg', 'cactus-seasick-3.jpg', 'cactus-seasick-4.jpg', 'cactus-seasick-5.jpg', 'cactus-seasick-6.jpg', 'cactus-seasick.mp4', 'empty-stone-1.jpg', 'empty-stone-2.jpg', 'empty-stone-3.jpg', 'empty-stone-4.jpg', 'empty-stone-5.jpg', 'empty-stone-6.jpg', 'empty-stone.mp4'] as $f) {
        echo $f . ': ' . (is_file(PURRNIA_DIR . '/' . $f) ? filesize(PURRNIA_DIR . '/' . $f) . ' bytes' : 'MISSING') . "\n";
    }
    exit;
}

if (($_POST['syncfile'] ?? '') !== '') {
    $allowed = ['index.html', 'adventures.html', 'building-purrnia.html', 'purrnia.php', 'about.php', 'movies.php', 'watermelonmowmoney/dashboard.html', 'watermelonmowmoney/dashboard.php', '.user.ini', 'purrnia-map-homepage.png', 'agent-mow.webp', 'peanut-mow.jpg', 'cactus.jpg', 'banana.jpg', 'ghost.jpg', 'mr-meow.jpg', 'mrs-meow.jpg', 'angus.jpg', 'templeton.jpg', 'maya.jpg', 'garro.jpg', 'tony.jpg', 'brappie.jpg', 'group-scene.jpg', 'cactus-adventure-01.html', 'cactus-adventure-01.php', 'empty-stone-01.html', 'empty-stone-01.php', 'cactus-seasick-1.jpg', 'cactus-seasick-2.jpg', 'cactus-seasick-3.jpg', 'cactus-seasick-4.jpg', 'cactus-seasick-5.jpg', 'cactus-seasick-6.jpg', 'cactus-seasick.mp4', 'empty-stone-1.jpg', 'empty-stone-2.jpg', 'empty-stone-3.jpg', 'empty-stone-4.jpg', 'empty-stone-5.jpg', 'empty-stone-6.jpg', 'empty-stone.mp4'];
    $f = (string) $_POST['syncfile'];
    if (!in_array($f, $allowed, true)) {
        exit("file not in allowlist\n");
    }
    $ctx = stream_context_create(['http' => ['header' => "User-Agent: deploy-purrnia\r\nAccept: application/vnd.github.raw+json\r\n", 'timeout' => 30]]);
    $data = @file_get_contents(PURRNIA_REPO_API . $f . '?ref=main', false, $ctx);
    if ($data === false || $data === '') {
        exit("sync failed: could not fetch $f\n");
    }
    if (!is_dir(PURRNIA_DIR)) {
        mkdir(PURRNIA_DIR, 0775, true);
    }
    $parent = dirname(PURRNIA_DIR . '/' . $f);
    if (!is_dir($parent)) {
        mkdir($parent, 0775, true);
    }
    $tmp = PURRNIA_DIR . '/' . $f . '.tmp';
    if (file_put_contents($tmp, $data) === false || !rename($tmp, PURRNIA_DIR . '/' . $f)) {
        exit("sync failed: could not write $f\n");
    }
    echo "SYNCED $f (" . strlen($data) . " bytes)\n";
    exit;
}

echo "deploy-purrnia ready\n";
