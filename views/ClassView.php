<?php
require_once __DIR__ . '/LayoutView.php';

function renderClassList(array $classes): void {
    ob_start(); ?>
    <h1>Osztályok</h1>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead><tr><th>ID</th><th>Tanév</th><th>Osztály</th></tr></thead>
        <tbody>
        <?php foreach ($classes as $c): ?>
            <tr>
                <td><?= $c['id'] ?></td>
                <td><?= htmlspecialchars($c['year']) ?></td>
                <td><?= htmlspecialchars($c['grade'] . $c['letter']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php
    renderLayout('Osztályok', ob_get_clean());
}
