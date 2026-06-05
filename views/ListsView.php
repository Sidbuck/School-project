<?php
require_once __DIR__ . '/LayoutView.php';

function renderListsIndex(array $years): void {
    ob_start(); ?>
    <h1>Szuresi opciok</h1>
    <form method="GET" action="index.php">
        <input type="hidden" name="page" value="szures">
        <input type="hidden" name="action" value="students">
        <p>
            <label for="year">Tanev:</label><br>
            <select name="year" id="year" onchange="this.form.submit()">
                <option value="">-- Valasszon tanaevet --</option>
                <?php foreach ($years as $y): ?>
                    <option value="<?= htmlspecialchars($y['nev']) ?>">
                        <?= htmlspecialchars($y['nev']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
    </form>
    <?php
    renderLayout('Szuresi opciok', ob_get_clean(), 'szures');
}

function renderListsStudents(
    array $years, array $classes, array $students,
    string $year, int $classId,
    ?float $classAvg, array $classSubjAvgs, array $studentAvgs,
    ?array $selectedYear, ?array $selectedClass
): void {
    ob_start(); ?>
    <h1>Szuresi opciok</h1>

    <form method="GET" action="index.php">
        <input type="hidden" name="page" value="szures">
        <input type="hidden" name="action" value="students">
        <p>
            <label>Tanev:</label><br>
            <select name="year" onchange="this.form.submit()">
                <option value="">-- Tanev --</option>
                <?php foreach ($years as $y): ?>
                    <option value="<?= htmlspecialchars($y['nev']) ?>" <?= $year === $y['nev'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($y['nev']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <?php if ($classes): ?>
        <p>
            <label>Osztaly:</label><br>
            <select name="class_id" onchange="this.form.submit()">
                <option value="">-- Osztaly --</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $classId == $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['grade'] . $c['letter']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <?php endif; ?>
    </form>

    <?php if ($classId && $selectedClass): ?>
    <hr>
    <h2><?= htmlspecialchars($year) ?> - <?= htmlspecialchars($selectedClass['grade'] . $selectedClass['letter']) ?> osztaly</h2>
    <p>Diakok szama: <?= count($students) ?></p>
    <p>Osztaly atlag: <strong><?= $classAvg !== null ? number_format($classAvg, 2) : '-' ?></strong></p>

    <?php if ($classSubjAvgs): ?>
    <h3>Tantargyankenti atlag</h3>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr><th>Tantargy</th><th>Atlag</th><th>Jegyek szama</th></tr>
        </thead>
        <tbody>
        <?php foreach ($classSubjAvgs as $sa): ?>
            <tr>
                <td><?= htmlspecialchars($sa['subject']) ?></td>
                <td><?= number_format((float)$sa['avg'], 2) ?></td>
                <td><?= $sa['cnt'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <h3>Diakok</h3>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr><th>#</th><th>Nev</th><th>Atlag</th><th>Reszletek</th></tr>
        </thead>
        <tbody>
        <?php $i = 1; foreach ($students as $s): ?>
            <tr>
                <td><?= $i++ ?></td>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <td><?= isset($studentAvgs[$s['id']]) ? number_format($studentAvgs[$s['id']], 2) : '-' ?></td>
                <td><a href="index.php?page=szures&action=student_detail&student_id=<?= $s['id'] ?>">Reszletek</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php elseif ($year): ?>
        <p>Valasszon osztalyt.</p>
    <?php endif; ?>
    <?php
    renderLayout('Szuresi opciok', ob_get_clean(), 'szures');
}

function renderListsStudentDetail(array $student, ?float $avg, array $subjAvgs, array $gradeDetails): void {
    if (!$student) {
        ob_start(); ?>
        <p>A diak nem talalhato.</p>
        <p><a href="index.php?page=szures">Vissza</a></p>
        <?php renderLayout('Nem talalhato', ob_get_clean(), 'szures'); return;
    }

    $bySubject = [];
    foreach ($gradeDetails as $g) $bySubject[$g['subject']][] = $g['value'];

    ob_start(); ?>
    <h1><?= htmlspecialchars($student['name']) ?></h1>
    <p>
        Osztaly: <?= htmlspecialchars($student['class_name'] ?? '-') ?><br>
        Tanev: <?= htmlspecialchars($student['year'] ?? '-') ?><br>
        Tanulmanyi atlag: <strong><?= $avg !== null ? number_format($avg, 2) : '-' ?></strong>
    </p>
    <h2>Tantargyankenti teljesitmeny</h2>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr><th>Tantargy</th><th>Jegyek</th><th>Atlag</th></tr>
        </thead>
        <tbody>
        <?php foreach ($subjAvgs as $sa): ?>
            <?php $jegyek = $bySubject[$sa['subject']] ?? []; ?>
            <tr>
                <td><?= htmlspecialchars($sa['subject']) ?></td>
                <td><?= implode(', ', $jegyek) ?></td>
                <td><?= number_format((float)$sa['avg'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p><a href="javascript:history.back()">Vissza</a></p>
    <?php
    renderLayout(htmlspecialchars($student['name']), ob_get_clean(), 'szures');
}
