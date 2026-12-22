<?php

declare(strict_types=1);

/** @var string $appName */
/** @var string $lang */
/** @var string $phpVersion */
?>
<section class="tindex-card">
    <header class="tindex-header">
        <span class="tindex-badge">Atom v3 · PHP <?= \htmlspecialchars($phpVersion, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8') ?></span>
        <nav class="tindex-lang" aria-label="Language">
            <a href="/lang/pl" class="<?= $lang === 'pl' ? 'active' : '' ?>">PL</a>
            <a href="/lang/en" class="<?= $lang === 'en' ? 'active' : '' ?>">EN</a>
        </nav>
    </header>

    <h1><?= \htmlspecialchars($appName, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8') ?></h1>
    <p class="tindex-lead"><?= \htmlspecialchars(__('slogan'), \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8') ?></p>

    <div class="tindex-status">
        <span class="status-dot" aria-hidden="true"></span>
        <span><?= \htmlspecialchars(__('status_ready'), \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8') ?></span>
    </div>
</section>
