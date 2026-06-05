<?php
require_once __DIR__ . '/LayoutView.php';
require_once __DIR__ . '/../helpers/Auth.php';

function renderHome(): void {
    $loggedIn = Auth::isLoggedIn();
    $user     = Auth::user();

    ob_start(); ?>
    <h1>School rendszer</h1>

    <?php if ($loggedIn): ?>
        <p>Udvozoljuk, <strong><?= htmlspecialchars($user['name'] ?: $user['email']) ?></strong>!
           Szerepkor: <em><?= htmlspecialchars($user['role']) ?></em>.</p>

        <p><a href="index.php?page=karbantartas">Karbantartas</a></p>
        <p><a href="index.php?page=szures">Szuresi opciok</a></p>
        <p><a href="index.php?page=auth&action=profile">Sajat adatok</a></p>
    <?php else: ?>
        <p>Az adatok megtekintesehez kerjuk, jelentkezzen be.</p>
        <p>
            <a href="index.php?page=auth&action=login">Bejelentkezes</a>
            &nbsp;|&nbsp;
            <a href="index.php?page=auth&action=register">Regisztracio</a>
        </p>
    <?php endif; ?>
    <?php
    renderLayout('Fooldal', ob_get_clean(), '');
}
