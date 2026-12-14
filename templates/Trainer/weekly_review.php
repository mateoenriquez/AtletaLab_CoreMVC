<?php
$this->assign('title', 'Revisión semanal');
$name = $athlete['firstName'] . ' ' . $athlete['lastName'];
$values = array_column($days, 'volume');
$max = max(1, ...$values);
$sessionCount = array_sum(array_map(static fn(array $day): int => count($day['sessions']), $days));
$weekLink = static fn(string $date): array => ['action' => 'weeklyReview', $athlete['id'], '?' => ['week' => $date, 'routine' => $routine['id']]];
?>
<div class="workspace-breadcrumb"><?= $this->Html->link('Evaluaciones', ['action' => 'evaluations']) ?></div>
<header class="workspace-heading"><div><h1><?= h($name) ?></h1><p><?= h($athlete['archetype'] ?? 'Sin arquetipo') ?><?= $objective ? ' · ' . h($objective) : '' ?></p></div></header>
<?php if (!$routine): ?>
    <?php if ($athlete['archetypeId'] !== null): ?>
        <p class="workspace-note">Publica una rutina para empezar a revisar su entrenamiento.</p>
        <?= $this->Html->link('Crear rutina', ['action' => 'addRoutine', $athlete['id']], ['class' => 'workspace-button workspace-button--primary']) ?>
    <?php else: ?>
        <p class="workspace-note">Administración debe asignar un arquetipo antes de publicar el primer plan.</p>
    <?php endif; ?>
<?php else: ?>
<?= $this->element('Training/deload_return') ?>
<section class="weekly-review__filters" aria-label="Semana y rutina">
    <?= $this->Form->create(null, ['type' => 'get', 'url' => ['action' => 'weeklyReview', $athlete['id']], 'class' => 'workspace-inline']) ?>
    <?= $this->Form->control('routine', ['label' => 'Rutina', 'options' => array_column($routines, 'title', 'id'), 'value' => $routine['id']]) ?>
    <?= $this->Form->control('week', ['type' => 'date', 'label' => 'Lunes de una semana completa', 'value' => $weekKey, 'max' => $lastWeek->format('Y-m-d'), 'step' => 7, 'required' => true]) ?>
    <?= $this->Form->button('Consultar', ['class' => 'workspace-button']) ?>
    <?= $this->Form->end() ?>
    <div class="weekly-review__week-nav">
        <?= $this->Html->link('← Anterior', $weekLink($week->modify('-7 days')->format('Y-m-d')), ['class' => 'workspace-link']) ?>
        <strong><?= h($week->format('d/m') . ' – ' . $week->modify('+6 days')->format('d/m/Y')) ?></strong>
        <?php if ($week < $lastWeek): ?><?= $this->Html->link('Siguiente →', $weekLink($week->modify('+7 days')->format('Y-m-d')), ['class' => 'workspace-link']) ?><?php endif; ?>
    </div>
</section>
<?php
[$verdict, $reason] = match (true) {
    $approval && $published['result']['mode'] === 'deload' => ['Descarga aprobada', 'Se aprobaron siete días de descarga a partir de esta evaluación. Abre la evaluación para ver el ajuste guardado.'],
    !$plan => ['Sin plan publicado', 'La evaluación por series estará disponible tras publicar un plan para esta rutina.'],
    !$result['planId'] => ['Plan fuera de la semana', 'El plan aún no estaba vigente en el periodo consultado.'],
    !$sessionCount => ['Sin sesiones registradas', 'Selecciona una semana con registros para revisar el rendimiento de esta rutina.'],
    $result['mode'] === 'return' => ['Fin de descarga en la semana', 'Consulta el estado de la prescripción vigente en el plan.'],
    $result['mode'] === 'deload' => ['Considerar una descarga', 'La fatiga supera el umbral y las semanas previas muestran progreso. Puedes aprobar una descarga de siete días desde la evaluación.'],
    $result['deficient'] => ['Revisar o cambiar la rutina', 'El cumplimiento comparable está por debajo del mínimo del objetivo. Consulta los ejercicios y las alternativas históricas.'],
    $result['alert'] => ['Revisar la fatiga', 'La carga acumulada supera el umbral del arquetipo. Revisa las sesiones antes de ampliar las cargas.'],
    in_array('stagnant', array_column($result['items'], 'trend'), true) => ['Revisar el estancamiento', 'Hay ejercicios con intentos repetidos por debajo de la meta y esfuerzo alto.'],
    $result['per'] === null || $result['covered'] < $result['expected'] => ['Faltan registros comparables', 'El cumplimiento disponible es parcial. Revisa qué ejercicios tienen registros a la carga prevista.'],
    $result['mode'] === 'increase' => ['Considerar progresión', 'Hay ejercicios con intentos consecutivos que cumplen la meta y un esfuerzo que permite revisar la carga.'],
    default => ['Mantener el plan', 'Los registros no activan una propuesta de cambio. Revisa el detalle de cada ejercicio antes de decidir.'],
};
?>
<section class="weekly-review__summary">
    <div class="weekly-review__verdict"><h2><?= h($verdict) ?></h2><p><?= h($reason) ?></p></div>
    <?php if ($result['planId']): ?><?= $this->element('Training/weekly_load') ?><?php endif; ?>
    <?php if ($canPublish): ?>
        <?= $this->Html->link('Publicar plan', ['action' => 'editRoutine', $routine['id']], ['class' => 'workspace-button workspace-button--primary']) ?>
    <?php elseif ($published): ?>
        <?= $this->Html->link('Abrir evaluación guardada', ['action' => 'evaluation', $published['id']], ['class' => 'workspace-button workspace-button--primary']) ?>
    <?php elseif ($result['planId'] && $sessionCount): ?>
        <?= $this->Form->create(null, ['url' => ['action' => 'evaluate', $routine['id'], '_method' => 'POST']]) ?>
        <?= $this->Form->hidden('weekStart', ['value' => $weekKey]) ?>
        <?= $this->Form->button('Guardar evaluación y revisar propuestas', ['class' => 'workspace-button workspace-button--primary']) ?><?= $this->Form->end() ?>
    <?php endif; ?>
</section>
<?php if ($result['planId']): ?>
<section class="workspace-section"><h2>Volumen por día</h2><p class="weekly-review__hint">Abre una fecha para consultar las series que registró el atleta.</p>
    <?php foreach ($days as $day): ?>
    <details class="weekly-day">
        <summary>
            <span><strong><?= h($day['label']) ?></strong><small><?= h($day['date']->format('d/m')) ?></small></span>
            <meter min="0" max="<?= $max ?>" value="<?= $day['volume'] ?>" aria-label="<?= h('Volumen del ' . $day['label']) ?>"></meter>
            <span class="weekly-day__value"><?= $day['sessions'] ? h(number_format($day['volume'], 2, ',', '.')) . ' kg·reps' : 'Sin sesiones' ?>
                <?php if ($day['sessions']): ?><small><?= (int)$day['sets'] ?> series de trabajo</small><?php endif; ?>
            </span>
        </summary>
        <div class="weekly-day__sessions">
        <?php if (!$day['sessions']): ?><p>Sin sesiones registradas en esta fecha.</p><?php endif; ?>
        <?php foreach ($day['sessions'] as $session): ?>
            <section>
                <h3><?= h($session['title']) ?> · <?= h($session['date']->format('H:i')) ?></h3>
                <p><?= $session['own'] ? 'Rutina evaluada' : 'Otra rutina' ?> · <?= h(number_format($session['fatigue'], 2, ',', '.')) ?> puntos de fatiga</p>
                <ul class="weekly-day__entries">
                    <?php foreach ($session['entries'] as $entry): ?>
                        <li><strong><?= h($entry['name']) ?></strong><span>RPE <?= h(number_format($entry['rpe'], 1, ',', '.')) ?> · <?= h(number_format($entry['volume'], 2, ',', '.')) ?> kg·reps</span>
                        <span>Meta <?= (int)$entry['target'][0] ?> × <?= (int)$entry['target'][1] ?> con <?= h(number_format($entry['target'][2] / 100, 2, ',', '.')) ?> kg · <?= $entry['per'] === null ? 'Carga distinta de la meta' : h(number_format($entry['per'], 0, ',', '.')) . ' % de cumplimiento' ?></span>
                        <span><?php
                            $sets = array_map(static fn(array $set): string => number_format($set['weight'] / 100, 2, ',', '.') . ' kg × ' . $set['reps'] . ($set['warmup'] ? ' (cal.)' : ''), $entry['sets']);
                            echo $sets ? h(implode(' · ', $sets)) : 'Sin series completadas';
                        ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <?= $this->Html->link('Abrir sesión', ['action' => 'session', $session['id']], ['class' => 'workspace-link']) ?>
            </section>
        <?php endforeach; ?>
        </div>
    </details>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<?php endif; ?>
