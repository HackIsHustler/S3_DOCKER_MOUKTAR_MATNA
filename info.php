<?php
declare(strict_types=1);

// 1. Autoriser uniquement GET / HEAD
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Method Not Allowed'], JSON_UNESCAPED_SLASHES);
    exit;
}

// 2. En-têtes de sécurité et anti-cache
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

// 3. Chargement de métadonnées non sensibles (idéalement générées au build par Jenkins)
$buildMetaFile = __DIR__ . '/build-info.json';
$buildMeta = [];
if (is_readable($buildMetaFile)) {
    $decoded = json_decode((string) file_get_contents($buildMetaFile), true);
    if (is_array($decoded)) {
        $buildMeta = $decoded;
    }
}

// 4. Liste blanche stricte (aucune variable $_SERVER / $_ENV brute exposée)
$allowedEnvs = ['development', 'staging', 'production'];
$env = (string) ($buildMeta['environment'] ?? 'production');
if (!in_array($env, $allowedEnvs, true)) {
    $env = 'production';
}

$info = [
    'name'        => 'Site E-Commerce',
    'version'     => preg_replace('/[^0-9A-Za-z._-]/', '', (string) ($buildMeta['version'] ?? '1.2.0')),
    'environment' => $env,
    'release'     => [
        'commit_short' => substr(preg_replace('/[^0-9a-f]/i', '', (string) ($buildMeta['commit'] ?? '')), 0, 7) ?: null,
        'built_at'     => isset($buildMeta['built_at']) ? (string) $buildMeta['built_at'] : null,
    ],
    'status'      => 'ok',
    'timestamp'   => gmdate('c'),
    'features'    => [
        'catalog'  => true,
        'checkout' => true,
        'search'   => true,
    ],
    'runtime'     => [
        // Version majeure/mineure uniquement (évite l'empreinte détaillée du patch)
        'php_minor' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
        'timezone'  => date_default_timezone_get(),
    ],
];

// 5. Rendu JSON (par défaut) ou HTML minimaliste
$format = strtolower((string) ($_GET['format'] ?? 'json'));

if ($format === 'html') {
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline';");

    $esc = static fn (?string $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $commit = $info['release']['commit_short'] ?? 'n/a';
    $builtAt = $info['release']['built_at'] ?? 'n/a';
    ?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title><?= $esc($info['name']) ?> — Infos</title>
  <style>
    body { font-family: system-ui, sans-serif; margin: 2rem; color: #111827; }
    .card { max-width: 560px; border: 1px solid #e5e7eb; border-radius: 10px; padding: 1.5rem; }
    .badge { display: inline-block; padding: .2rem .6rem; border-radius: 999px; background: #dcfce7; color: #166534; font-weight: 600; }
    dl { display: grid; grid-template-columns: 150px 1fr; gap: .5rem 1rem; }
    dt { color: #6b7280; }
    dd { margin: 0; font-weight: 500; }
  </style>
</head>
<body>
  <div class="card">
    <h1><?= $esc($info['name']) ?></h1>
    <p>État : <span class="badge"><?= $esc(strtoupper($info['status'])) ?></span></p>
    <dl>
      <dt>Version</dt><dd><?= $esc($info['version']) ?></dd>
      <dt>Environnement</dt><dd><?= $esc($info['environment']) ?></dd>
      <dt>Commit</dt><dd><?= $esc($commit) ?></dd>
      <dt>Build</dt><dd><?= $esc($builtAt) ?></dd>
      <dt>PHP</dt><dd><?= $esc($info['runtime']['php_minor']) ?></dd>
      <dt>Horodatage UTC</dt><dd><?= $esc($info['timestamp']) ?></dd>
    </dl>
  </div>
</body>
</html>
    <?php
    exit;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);