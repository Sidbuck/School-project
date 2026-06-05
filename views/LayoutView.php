<?php
require_once __DIR__ . '/../helpers/Auth.php';

function renderLayout(string $title, string $content, string $activePage = ''): void {
    $loggedIn = Auth::isLoggedIn();
    $user     = Auth::user();

    // Belso menupontok csak bejelentkezve lathatok
    $nav = ['' => 'Fooldal'];
    if ($loggedIn) {
        $nav['karbantartas'] = 'Karbantartas';
        $nav['szures']       = 'Szuresi opciok';
    }
    ?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?> - School</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<nav>
    <a class="brand" href="index.php">School</a>
    <span class="nav-left">
        <?php $i = 0; foreach ($nav as $key => $label): ?>
            <?= $i++ > 0 ? ' | ' : '' ?>
            <a href="index.php<?= $key ? '?page=' . $key : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </span>
    <span class="nav-right">
        <?php if ($loggedIn): ?>
            <a href="index.php?page=auth&action=profile">
                <?= htmlspecialchars($user['name'] ?: $user['email']) ?>
            </a>
            <span class="role-badge"><?= htmlspecialchars($user['role']) ?></span>
            &nbsp;|&nbsp;
            <a href="index.php?page=auth&action=logout">Kilepes</a>
        <?php else: ?>
            <a href="index.php?page=auth&action=register">Regisztracio</a>
            &nbsp;|&nbsp;
            <a href="index.php?page=auth&action=login">Bejelentkezes</a>
        <?php endif; ?>
    </span>
</nav>
<main>
<?php
    if (isset($_GET['msg'])) {
        $msgs = [
            'added'     => ['Rekord sikeresen hozzaadva.',  'msg-success'],
            'edited'    => ['Rekord sikeresen modositva.',  'msg-success'],
            'deleted'   => ['Rekord sikeresen torolve.',    'msg-success'],
            'forbidden' => ['Ehhez a muvelethez nincs jogosultsaga.', 'msg-warn'],
        ];
        if (!empty($msgs[$_GET['msg']])) {
            [$text, $type] = $msgs[$_GET['msg']];
            echo '<p class="msg ' . $type . '">' . htmlspecialchars($text) . '</p>';
        }
    }
?>
<?= $content ?>
</main>
</body>
</html>
<?php
}
