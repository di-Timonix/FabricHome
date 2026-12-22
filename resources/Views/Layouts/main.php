<?php

declare(strict_types=1);

use App\Helpers\I18n;
use Atom\Atom;

$lang = I18n::getLang();
$cssBase = isset(Atom::$app->webResourcesPath) ? Atom::$app->webResourcesPath->css : '/storage/assets/css/';
$jsBase = isset(Atom::$app->webResourcesPath) ? Atom::$app->webResourcesPath->js : '/storage/assets/js/';
$appCfg = isset(Atom::$app->config) ? (Atom::$app->config->get('app') ?? []) : [];
$shrinkOn = \is_array($appCfg) && !empty($appCfg['shrink']['on']);
$cssExt = $shrinkOn ? '.min.css' : '.css';
$jsExt = $shrinkOn ? '.min.js' : '.js';
?>
<!DOCTYPE html>
<html lang="<?= \htmlspecialchars($lang, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \htmlspecialchars(__('app_name'), \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <link rel="icon" type="image/svg+xml" href="/public/svg/favicon.svg">
    <link rel="stylesheet" href="<?= \htmlspecialchars($cssBase . 'app' . $cssExt, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8') ?>">
</head>
<body>
    <main class="tindex-shell">
        {{content}}
    </main>
    <script src="<?= \htmlspecialchars($jsBase . 'app' . $jsExt, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8') ?>" defer></script>
</body>
</html>
