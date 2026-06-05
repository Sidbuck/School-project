<?php
require_once __DIR__ . '/LayoutView.php';

function renderSubjectList(array $subjects): void {
    ob_start(); ?>
    <h1>Tantárgyak</h1>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead><tr><th>ID</th><th>Tantárgy neve</th></tr></thead>
        <tbody>
        <?php foreach ($subjects as $s): ?>
            <tr>
                <td><?= $s['id'] ?></td>
                <td><?= htmlspecialchars($s['name']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php
    renderLayout('Tantárgyak', ob_get_clean());
}
