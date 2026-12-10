<?php
$sections = [];
foreach ($routines as $row) {
    $active = !$row['retiredAt'] && !$row['closedAt'] && $row['status'] !== 'Completada';
    $section = $active ? 'En curso' : 'Historial';
    $sections[$section][$row['objective'] ?? 'Sin objetivo'][] = $row;
}
?>
<?php if (!$routines): ?><p class="workspace-note">No hay rutinas con esos filtros.</p><?php endif; ?>
<?php foreach (['En curso', 'Historial'] as $section): ?>
    <?php if (!isset($sections[$section])) { continue; } ?>
    <details class="routine-shelf"<?= $section === 'En curso' || !isset($sections['En curso']) ? ' open' : '' ?>>
        <summary><strong><?= h($section) ?></strong> <span><?= array_sum(array_map('count', $sections[$section])) ?></span></summary>
        <?php foreach ($sections[$section] as $objective => $rows): ?>
            <h3><?= h($objective) ?></h3>
            <ul class="routine-shelf__cards">
            <?php foreach ($rows as $row): ?>
                <?php
                $status = $row['retiredAt'] ? 'Retirada' : ($row['closedAt'] && $row['status'] !== 'Completada' ? 'Cerrada' : $row['status']);
                $exercises = $row['exerciseList'] ?? [];
                $names = array_column($exercises, 'name');
                ?>
                <li><a class="routine-shelf__card" href="<?= $this->Url->build(['action' => 'routine', $row['id']]) ?>">
                    <span class="routine-shelf__heading"><strong><?= h($row['title']) ?></strong><?= $this->Admin->status($status) ?></span>
                    <?php if (isset($row['firstName'])): ?><span class="routine-shelf__athlete"><?= h($row['firstName'] . ' ' . $row['lastName']) ?></span><?php endif; ?>
                    <span class="routine-shelf__exercises"><?= $names ? h(implode(' · ', array_slice($names, 0, 3))) : 'Sin ejercicios asignados' ?><?= count($names) > 3 ? ' · +' . (count($names) - 3) : '' ?></span>
                </a></li>
            <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    </details>
<?php endforeach; ?>
