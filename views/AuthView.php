<?php
require_once __DIR__ . '/LayoutView.php';

/* ====================================================================== */
/*  REGISZTRACIO                                                           */
/* ====================================================================== */

function renderAuthRegister(?string $error, ?array $successInfo, array $values): void {
    ob_start(); ?>
    <h1>Regisztracio</h1>

    <?php if ($successInfo !== null): ?>
        <p class="alert alert-success"><strong>Sikeres regisztracio!</strong></p>
        <p>
            Megerosito linket kuldtunk a megadott e-mail cimre
            (<em><?= htmlspecialchars($successInfo['email']) ?></em>).
            A regisztracio befejezesehez kerjuk, kattintson a linkre.
        </p>
        <?php if (!empty($successInfo['devLink'])): ?>
            <hr>
            <p><em>Fejlesztoi mod &mdash; a megerosito link kozvetlenul itt is elerheto:</em></p>
            <p><a href="<?= htmlspecialchars($successInfo['devLink']) ?>">
                <?= htmlspecialchars($successInfo['devLink']) ?>
            </a></p>
            <p><small>(Eles modban a felhasznalo csak az e-mailben lathatja ezt a linket. A kuldott e-mailek a <code>data/mail_outbox.log</code> allomanyban is olvashatoak.)</small></p>
        <?php endif; ?>
        <p><a href="index.php?page=auth&action=login">Tovabb a bejelentkezeshez</a></p>
    <?php else: ?>
        <?php if ($error): ?>
            <p class="alert alert-error"><strong>Hiba:</strong> <?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="POST">
            <p>
                <label for="email">E-mail cim:</label><br>
                <input type="email" name="email" id="email" required
                       value="<?= htmlspecialchars($values['email'] ?? '') ?>">
            </p>
            <p>
                <label for="name">Nev (opcionalis):</label><br>
                <input type="text" name="name" id="name"
                       value="<?= htmlspecialchars($values['name'] ?? '') ?>">
            </p>
            <p>
                <label for="password">Jelszo (min. 6 karakter):</label><br>
                <input type="password" name="password" id="password" required minlength="6">
            </p>
            <p>
                <label for="password2">Jelszo megegyszer:</label><br>
                <input type="password" name="password2" id="password2" required minlength="6">
            </p>
            <p>
                <button type="submit">Regisztracio</button>
            </p>
        </form>
        <p>Mar van fiokja? <a href="index.php?page=auth&action=login">Bejelentkezes</a></p>
    <?php endif; ?>
    <?php
    renderLayout('Regisztracio', ob_get_clean(), 'auth');
}

/* ====================================================================== */
/*  MEGEROSITES                                                            */
/* ====================================================================== */

function renderAuthVerify(?string $error, ?string $email): void {
    ob_start(); ?>
    <h1>Regisztracio megerositese</h1>
    <?php if ($error): ?>
        <p class="alert alert-error"><strong>Hiba:</strong> <?= htmlspecialchars($error) ?></p>
        <p><a href="index.php?page=auth&action=register">Uj regisztracio</a></p>
    <?php else: ?>
        <p class="alert alert-success">
            <strong>Sikeres megerosites.</strong>
            A <em><?= htmlspecialchars((string)$email) ?></em> cimhez tartozo fiok elkeszult.
        </p>
        <p><a href="index.php?page=auth&action=login&msg=verified">Bejelentkezes</a></p>
    <?php endif; ?>
    <?php
    renderLayout('Megerosites', ob_get_clean(), 'auth');
}

/* ====================================================================== */
/*  BEJELENTKEZES                                                          */
/* ====================================================================== */

function renderAuthLogin(?string $error, ?string $notice, string $email): void {
    ob_start(); ?>
    <h1>Bejelentkezes</h1>
    <?php if ($notice): ?>
        <p class="alert alert-info"><?= htmlspecialchars($notice) ?></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p class="alert alert-error"><strong>Hiba:</strong> <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="POST">
        <p>
            <label for="email">E-mail cim:</label><br>
            <input type="email" name="email" id="email" required
                   value="<?= htmlspecialchars($email) ?>">
        </p>
        <p>
            <label for="password">Jelszo:</label><br>
            <input type="password" name="password" id="password" required>
        </p>
        <p>
            <button type="submit">Bejelentkezes</button>
        </p>
    </form>
    <p>Nincs meg fiokja? <a href="index.php?page=auth&action=register">Regisztracio</a></p>
    <?php
    renderLayout('Bejelentkezes', ob_get_clean(), 'auth');
}

/* ====================================================================== */
/*  PROFIL                                                                 */
/* ====================================================================== */

function renderAuthProfile(array $user, ?string $error, ?string $success): void {
    ob_start(); ?>
    <h1>Sajat adatok</h1>
    <p>
        E-mail: <strong><?= htmlspecialchars($user['email']) ?></strong><br>
        Szerepkor: <strong><?= htmlspecialchars($user['role']) ?></strong>
    </p>

    <?php if ($success): ?>
        <p class="alert alert-success"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p class="alert alert-error"><strong>Hiba:</strong> <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <p>
            <label for="name">Nev:</label><br>
            <input type="text" name="name" id="name" required
                   value="<?= htmlspecialchars($user['name']) ?>">
        </p>
        <p>
            <label for="password">Uj jelszo (ures = valtoztatlan):</label><br>
            <input type="password" name="password" id="password" minlength="6">
        </p>
        <p>
            <label for="password2">Uj jelszo megegyszer:</label><br>
            <input type="password" name="password2" id="password2" minlength="6">
        </p>
        <p>
            <button type="submit">Mentes</button>
        </p>
    </form>
    <hr>
    <p>
        <a href="index.php?page=auth&action=logout">Kilepes</a>
    </p>
    <?php
    renderLayout('Sajat adatok', ob_get_clean(), 'auth');
}
