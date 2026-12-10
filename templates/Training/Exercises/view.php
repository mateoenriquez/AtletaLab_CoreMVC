<?php $this->assign('title', $exercise['name']); ?>
<div class="workspace-breadcrumb"><?= $this->Html->link('Ejercicios', ['action' => 'exercises']) ?></div>
<header class="workspace-heading"><div><h1><?= h($exercise['name']) ?></h1><p><?= h($exercise['muscleGroup']) ?></p></div></header>
<section class="exercise-detail">
    <div class="exercise-detail__information">
        <h2>Ficha del movimiento</h2>
        <dl class="exercise-detail__facts">
            <?php if ($exercise['equipment']): ?><div><dt>Equipo</dt><dd><?= h($exercise['equipment']) ?></dd></div><?php endif; ?>
            <div><dt>Músculo principal</dt><dd><?= h($exercise['primary']) ?></dd></div>
            <?php if ($exercise['secondary']): ?><div><dt>También intervienen</dt><dd><?= h($exercise['secondary']) ?></dd></div><?php endif; ?>
        </dl>
        <?php if ($exercise['description']): ?><p><?= h($exercise['description']) ?></p><?php endif; ?>
    </div>
    <?php if ($exercise['image']): ?><div class="exercise-detail__image"><?= $this->element('Training/exercise_image', ['exercise' => $exercise, 'lazy' => 'eager']) ?></div><?php endif; ?>
</section>
<section class="workspace-section">
    <h2>Progreso por sesión</h2>
    <?php if ($coaching && !$athletes): ?><p class="workspace-note">El historial estará disponible cuando tengas atletas asignados.</p><?php else: ?>
        <?= $this->Form->create(null, ['type' => 'get', 'url' => ['action' => 'exercise', $exercise['id']], 'class' => 'workspace-inline']) ?>
        <?php if ($coaching): ?>
            <?php $options = []; foreach ($athletes as $athlete) { $options[$athlete['id']] = $athlete['firstName'] . ' ' . $athlete['lastName']; } ?>
            <?= $this->Form->control('athlete', ['label' => 'Atleta', 'options' => $options, 'value' => $athleteId]) ?>
        <?php endif; ?>
        <?= $this->Form->control('period', ['label' => 'Periodo', 'options' => $windows, 'value' => $window]) ?>
        <?= $this->Form->button('Ver periodo', ['class' => 'workspace-button']) ?><?= $this->Form->end() ?>
        <?php $points = array_values(array_filter($history, static fn(array $row): bool => $row['maxWeight'] !== null)); ?>
        <?php if ($points): ?>
            <div class="exercise-charts">
                <?= $this->element('Training/exercise_chart', ['points' => $points, 'metric' => 'maxWeight', 'title' => 'Carga máxima registrada', 'unit' => 'kg']) ?>
                <?= $this->element('Training/exercise_chart', ['points' => $points, 'metric' => 'volume', 'title' => 'Volumen de trabajo', 'unit' => 'kg·reps']) ?>
            </div>
        <?php elseif (!$history && !$legacy): ?>
            <p class="workspace-note">No hay registros de este ejercicio en el periodo seleccionado.</p>
        <?php elseif ($history): ?>
            <p class="workspace-note">Las series de trabajo con repeticiones aparecerán en los gráficos.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php if ($history): ?>
<section class="workspace-section">
    <h2>Sesiones registradas</h2>
    <?php foreach (array_reverse($history) as $row): ?>
        <details class="workspace-disclosure exercise-session">
            <summary><strong><?= h($row['date']->format('d/m/Y · H:i')) ?></strong> · <?= h($row['title']) ?></summary>
            <p><?= (int)$row['repetitions'] ?> repeticiones de trabajo · RPE <?= h(number_format($row['rpe'], 1, ',', '.')) ?></p>
            <?php if (!$row['sets']): ?><p>Sin series realizadas en esta sesión.</p><?php else: ?>
                <ol class="exercise-session__sets">
                <?php foreach ($row['sets'] as $set): ?>
                    <li><?= h(number_format($set['weight'] / 100, 2, ',', '.')) ?> kg × <?= (int)$set['reps'] ?> reps<?= $set['warmup'] ? ' · Calentamiento' : '' ?></li>
                <?php endforeach; ?>
                </ol>
            <?php endif; ?>
            <?= $this->Html->link('Abrir sesión', ['action' => 'session', $row['id']], ['class' => 'workspace-link']) ?>
        </details>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($legacy): ?>
<section class="workspace-section"><h2>Registros anteriores</h2><p class="workspace-note">Estos registros conservan el resumen original del ejercicio.</p>
    <?php $recordedWeights = [];
    foreach (array_reverse($legacy) as $row) {
        if ((int)$row['setsCompleted'] > 0 && (int)$row['repsAchieved'] > 0) {
            $recordedWeights[] = ['date' => \App\Service\TrainingCalendar::fromUtc($row['loggedAt']), 'weight' => (float)$row['weightUsed']];
        }
    }
    if ($recordedWeights): ?>
        <?= $this->element('Training/exercise_chart', ['points' => $recordedWeights, 'metric' => 'weight', 'title' => 'Carga registrada en el historial anterior', 'unit' => 'kg']) ?>
    <?php endif; ?>
    <ul class="workspace-list">
    <?php foreach ($legacy as $row): ?>
        <li class="workspace-list__row"><div><strong><?= h(\App\Service\TrainingCalendar::fromUtc($row['loggedAt'])->format('d/m/Y')) ?></strong><span class="workspace-list__description"><?= h($row['title']) ?></span></div><span><?= (int)$row['setsCompleted'] ?> series · <?= (int)$row['repsAchieved'] ?> reps registradas · <?= h($row['weightUsed']) ?> kg</span></li>
    <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
