<?php
require_once __DIR__ . '/LayoutView.php';
require_once __DIR__ . '/../helpers/Auth.php';

function _maintenanceSubMenu(array $labels, string $activeTable = ''): string {
    $html  = '<p>';
    $html .= '<a href="index.php?page=karbantartas">Attekintes</a>';
    if (Auth::hasRole(Auth::ROLE_ADMIN)) {
        $html .= ' | <a href="index.php?page=karbantartas&action=install">Adatgeneralas</a>';
    }
    foreach ($labels as $key => $label) {
        $html .= ' | <a href="index.php?page=karbantartas&action=list&sub=' . $key . '">' . htmlspecialchars($label) . '</a>';
    }
    $html .= '</p>';
    return $html;
}

function renderMaintenanceIndex(array $labels, ?string $role, bool $canManageUsers): void {
    ob_start(); ?>
    <h1>Karbantartas</h1>
    <?= _maintenanceSubMenu($labels) ?>
    <p>Valasszon muveletet a fenti menubol.</p>
    <p class="muted">
        Aktualis szerepkor: <strong><?= htmlspecialchars((string)$role) ?></strong>.<br>
        <?php if (Auth::hasRole(Auth::ROLE_ADMIN)): ?>
            Adminisztratorkent minden adatot megnezhet, modosithat, torolhet,
            es felhasznalokat is kezelhet.
        <?php elseif (Auth::hasRole(Auth::ROLE_EDITOR)): ?>
            Editorkent minden adatot megnezhet, modosithat, torolhet,
            kivetel a felhasznalok kezeleset.
        <?php else: ?>
            Felhasznalokent az adatokat megnezheti, de nem modosithatja.
            A felhasznalok adatait nem latja.
        <?php endif; ?>
    </p>
    <?php
    renderLayout('Karbantartas', ob_get_clean(), 'karbantartas');
}

function renderMaintenanceInstall(array $log, array $labels): void {
    ob_start(); ?>
    <h1>Adatgeneralas</h1>
    <?= _maintenanceSubMenu($labels) ?>
    <ul>
        <?php foreach ($log as $line): ?>
            <li><?= htmlspecialchars($line) ?></li>
        <?php endforeach; ?>
    </ul>
    <p><a href="index.php?page=karbantartas">Vissza</a></p>
    <?php
    renderLayout('Adatgeneralas', ob_get_clean(), 'karbantartas');
}

function renderMaintenanceList(
    string $table,
    string $tableLabel,
    array $records,
    array $columns,
    array $labels,
    bool $canWriteAny,
    bool $canWriteThis
): void {
    ob_start(); ?>
    <h1><?= htmlspecialchars($tableLabel) ?></h1>
    <?= _maintenanceSubMenu($labels, $table) ?>

    <?php if ($canWriteThis): ?>
        <p><a href="index.php?page=karbantartas&action=add&sub=<?= htmlspecialchars($table) ?>">+ Uj hozzaadasa</a></p>
    <?php else: ?>
        <p class="muted">Csak megtekintes &mdash; modositasi joga nincs ehhez a tablahoz.</p>
    <?php endif; ?>

    <?php if (empty($records)): ?>
        <p>Nincs adat.</p>
    <?php else: ?>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <?php foreach ($columns as $col => $colLabel): ?>
                    <th><?= htmlspecialchars($colLabel) ?></th>
                <?php endforeach; ?>
                <?php if ($canWriteThis): ?><th>Muveletek</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($records as $row): ?>
            <tr>
                <?php foreach ($columns as $col => $colLabel): ?>
                    <td><?= htmlspecialchars((string)($row[$col] ?? '')) ?></td>
                <?php endforeach; ?>
                <?php if ($canWriteThis): ?>
                <td>
                    <a href="index.php?page=karbantartas&action=edit&sub=<?= htmlspecialchars($table) ?>&id=<?= (int)$row['id'] ?>">Szerkeszt</a>
                    <?php
                    // Sajat magat nem torolheti
                    $isSelf = ($table === 'users' && (int)$row['id'] === Auth::id());
                    if (!$isSelf): ?>
                        |
                        <a href="index.php?page=karbantartas&action=delete&sub=<?= htmlspecialchars($table) ?>&id=<?= (int)$row['id'] ?>">Torol</a>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    <?php
    renderLayout($tableLabel, ob_get_clean(), 'karbantartas');
}

function renderMaintenanceForm(
    string $mode,
    string $table,
    string $tableLabel,
    array $record,
    array $fields,
    array $options,
    ?string $error,
    array $labels
): void {
    $isEdit = $mode === 'edit';
    $title  = $isEdit ? "$tableLabel szerkesztese" : "Uj $tableLabel";
    ob_start(); ?>
    <h1><?= htmlspecialchars($title) ?></h1>
    <?= _maintenanceSubMenu($labels, $table) ?>
    <?php if ($error): ?>
        <p class="alert alert-error"><strong>Hiba:</strong> <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="POST">
        <?php foreach ($fields as $field):
            $name        = $field['name'];
            $type        = $field['type'];
            $required    = !($type === 'password' && $isEdit); // edit-nel a jelszo opcionalis
            $placeholder = $field['placeholder'] ?? '';
            $value       = (string)($record[$name] ?? '');
        ?>
        <p>
            <label for="<?= htmlspecialchars($name) ?>"><?= htmlspecialchars($field['label']) ?>:</label><br>
            <?php if ($type === 'select'): ?>
                <select name="<?= htmlspecialchars($name) ?>" id="<?= htmlspecialchars($name) ?>" <?= $required ? 'required' : '' ?>>
                    <option value="">-- Valasszon --</option>
                    <?php foreach ($options[$field['key']] ?? [] as $optId => $optLabel): ?>
                        <option value="<?= htmlspecialchars((string)$optId) ?>"
                                <?= (isset($record[$name]) && (string)$record[$name] === (string)$optId) ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$optLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ($type === 'number'): ?>
                <input type="number" name="<?= htmlspecialchars($name) ?>" id="<?= htmlspecialchars($name) ?>"
                       <?php /* min/max csak a jegyeknel kotelezo - de a teljes ellenorzes a modelben tortenik */ ?>
                       <?= $name === 'value' ? 'min="1" max="5"' : '' ?>
                       <?= $required ? 'required' : '' ?>
                       placeholder="<?= htmlspecialchars($placeholder) ?>"
                       value="<?= htmlspecialchars($value) ?>">
            <?php elseif ($type === 'password'): ?>
                <input type="password" name="<?= htmlspecialchars($name) ?>" id="<?= htmlspecialchars($name) ?>"
                       <?= $required ? 'required' : '' ?>
                       minlength="6"
                       placeholder="<?= htmlspecialchars($placeholder) ?>">
            <?php else: ?>
                <input type="text" name="<?= htmlspecialchars($name) ?>" id="<?= htmlspecialchars($name) ?>"
                       <?= $required ? 'required' : '' ?>
                       placeholder="<?= htmlspecialchars($placeholder) ?>"
                       value="<?= htmlspecialchars($value) ?>">
            <?php endif; ?>
        </p>
        <?php endforeach; ?>
        <p>
            <button type="submit"><?= $isEdit ? 'Mentes' : 'Hozzaadas' ?></button>
            <a href="index.php?page=karbantartas&action=list&sub=<?= htmlspecialchars($table) ?>">Megsem</a>
        </p>
    </form>
    <?php
    renderLayout($title, ob_get_clean(), 'karbantartas');
}

function renderMaintenanceDelete(
    string $table,
    string $tableLabel,
    array $record,
    int $id,
    ?string $error,
    array $labels
): void {
    ob_start(); ?>
    <h1>Torles megerositese</h1>
    <?= _maintenanceSubMenu($labels, $table) ?>
    <?php if ($error): ?>
        <p class="alert alert-error"><strong>Hiba:</strong> <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <p class="alert alert-warn"><strong>Biztosan torli ezt a rekordot?</strong></p>
    <?php if ($record): ?>
    <table border="1" cellpadding="5" cellspacing="0">
        <tbody>
            <?php foreach ($record as $key => $val): ?>
            <tr>
                <th><?= htmlspecialchars((string)$key) ?></th>
                <td><?= htmlspecialchars((string)$val) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>
    <?php endif; ?>
    <?php if (!$error): ?>
    <form method="POST">
        <button type="submit">Igen, torlom</button>
        <a href="index.php?page=karbantartas&action=list&sub=<?= htmlspecialchars($table) ?>">Megsem</a>
    </form>
    <?php else: ?>
        <p><a href="index.php?page=karbantartas&action=list&sub=<?= htmlspecialchars($table) ?>">Vissza</a></p>
    <?php endif; ?>
    <?php
    renderLayout('Torles', ob_get_clean(), 'karbantartas');
}
