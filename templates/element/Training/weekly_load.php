<?php
$loads = $result['load'];
$label = static fn(float $value): string => number_format($value, 2, ',', '.');
$totalSessions = $loads['routine']['sessions'] + $loads['other']['sessions'];
$signals = \App\Service\TrainingEngine::signals($result);
$coverage = $result['covered'] . ' de ' . $result['expected'];
?>
<div class="weekly-load">
    <div class="weekly-load__summary">
        <div><span>Cumplimiento de la rutina</span><strong><?= $result['per'] === null ? 'Sin datos' : h($label($result['per'])) . ' %' ?></strong><small><?= h($coverage) ?> ejercicios con registros comparables</small></div>
        <div><span>Fatiga total frente al umbral</span><strong><?= $result['ratio'] === null || !$totalSessions ? 'Sin datos' : h($label($result['ratio'] * 100)) . ' %' ?></strong>
            <?php if ($result['fatigueThreshold'] !== null && $totalSessions): ?><small><?= h($label($result['fatigue'])) ?> / <?= h($label($result['fatigueThreshold'])) ?> puntos</small><?php endif; ?>
        </div>
    </div>
    <?php if ($result['alert'] && $result['per'] !== null): ?>
        <p class="workspace-note workspace-note--alert"><?= $result['per'] >= 100 && $result['covered'] === $result['expected'] ? 'Se cumplió el plan. ' : '' ?>La fatiga total de la semana alcanzó el umbral. Revisa el aporte de cada rutina antes de subir la carga.</p>
    <?php endif; ?>
    <?php if ($signals): ?><ul class="weekly-load__signals" aria-label="Señales de la evaluación">
        <?php foreach ($signals as $signal): ?><li><?= h($signal) ?></li><?php endforeach; ?>
    </ul><?php endif; ?>
    <div class="workspace-table" tabindex="0" aria-label="Desglose de carga semanal"><table>
        <thead><tr><th>Origen</th><th>Sesiones</th><th>Volumen (kg·reps)</th><th>Fatiga (puntos)</th></tr></thead>
        <tbody><?php foreach (['routine' => 'Rutina seleccionada', 'other' => 'Otras rutinas del atleta'] as $key => $name): ?>
            <tr><th scope="row"><?= h($name) ?></th><td><?= (int)$loads[$key]['sessions'] ?></td><td><?= h($label($loads[$key]['tonnage'])) ?></td><td><?= h($label($loads[$key]['fatigue'])) ?></td></tr>
        <?php endforeach; ?></tbody>
        <tfoot><tr><th scope="row">Total semanal</th><td><?= (int)$totalSessions ?></td><td><?= h($label($result['tonnage'])) ?></td><td><?= h($label($result['fatigue'])) ?></td></tr></tfoot>
    </table></div>
</div>
