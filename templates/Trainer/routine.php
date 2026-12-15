<?php
$this->assign('title', $routine['title']);
$active = $routine['retiredAt'] === null && $routine['closedAt'] === null && $routine['status'] !== 'Completada';
$previousVersions = array_slice($versions, 1);
?>
<div class="workspace-breadcrumb"><?= $this->Html->link($athlete['firstName'] . ' ' . $athlete['lastName'], ['action' => 'athlete', $athlete['id']]) ?></div>
<header class="workspace-heading"><div><h1><?= h($routine['title']) ?></h1><p><?= $active ? h($routine['status']) : 'Fuera de entrenamiento' ?><?= $routine['isDemo'] ? ' · Demostración' : '' ?></p></div>
    <?php if ($active && ($plan['snapshot']['phase'] ?? '') !== 'deload'): ?>
        <?= $this->Html->link($plan ? 'Editar plan' : 'Publicar plan', ['action' => 'editRoutine', $routine['id']], ['class' => 'workspace-button workspace-button--primary']) ?>
    <?php endif; ?></header>
<?php if (!empty($routine['description'])): ?><p><?= h($routine['description']) ?></p><?php endif; ?>
<?php if ($routine['retiredAt']): ?><p class="workspace-note">Retirada · <?= h($routine['retireReason']) ?></p><?php endif; ?>
<?php if ($closeEvidence): ?>
    <section class="workspace-section">
        <h2>Evidencia para futuras recomendaciones</h2>
        <p><?= h($closeEvidence['title']) ?> · <?= $closeEvidence['closedRuns'] ? 'Resultado de cierre incorporado.' : 'Cierre conservado en la ficha.' ?>
            <?= $closeEvidence['perRuns'] ? 'La evaluación final aporta un PER comparable.' : 'Esta ejecución carece de un PER compatible para el índice.' ?></p>
        <?php if ($routine['finalEvaluationId']): ?><?= $this->Html->link('Ver evaluación final', ['action' => 'evaluation', $routine['finalEvaluationId']]) ?><?php endif; ?>
    </section>
<?php endif; ?>
<?= $this->element('Training/deload_return') ?>
<?php if ($autoProgression): ?>
    <p class="workspace-note">Límite de aumento automático autorizado <?= h(\App\Service\PlanService::decimal($plan['snapshot']['autoProgression']['maxBasisPoints'])) ?> % por ejercicio.</p>
<?php endif; ?>
<section class="workspace-section">
    <?php if ($plan): ?>
        <p class="workspace-note">Versión vigente <?= (int)$plan['versionNo'] ?> · <?= h($plan['reason']) ?> · <?= h(\App\Service\TrainingCalendar::fromUtc($plan['effectiveAt'])->format('d/m/Y H:i')) ?></p>
    <?php endif; ?>
    <?= $this->element('Training/routine_exercises') ?>
    <?php if (!$plan): ?>
        <p class="workspace-note">Publica el plan para registrar sesiones con detalle por serie. El historial anterior se conserva.</p>
    <?php endif; ?>
</section>
<section class="workspace-section"><h2>Evaluación semanal</h2>
    <?php if ($plan): ?>
        <?= $this->Html->link('Consultar revisión semanal', ['action' => 'weeklyReview', $athlete['id'], '?' => ['routine' => $routine['id']]], ['class' => 'workspace-link']) ?>
        <?= $this->Form->create(null, ['url' => ['action' => 'evaluate', $routine['id'], '_method' => 'POST'], 'class' => 'workspace-inline']) ?>
        <?= $this->Form->control('weekStart', ['type' => 'date', 'label' => 'Lunes de una semana terminada', 'value' => $week, 'max' => $week, 'step' => '7', 'required' => true]) ?>
        <?= $this->Form->button('Evaluar semana', ['class' => 'workspace-button workspace-button--primary']) ?><?= $this->Form->end() ?>
    <?php endif; ?>
    <?= $this->element('Training/evaluation_list') ?>
</section>
<section class="workspace-section"><h2>Sesiones registradas</h2>
    <?= $this->element('Training/session_range') ?>
    <?= $this->element('Training/history', ['legacy' => [], 'corrections' => []]) ?>
</section>
<?php if ($previousVersions): ?>
<section class="workspace-section routine-versions"><h2>Versiones anteriores del plan</h2><?php foreach ($previousVersions as $version): ?>
    <details class="workspace-disclosure"><summary>Versión <?= (int)$version['versionNo'] ?> · <?= h($version['reason']) ?> <small><?= h(\App\Service\TrainingCalendar::fromUtc($version['effectiveAt'])->format('d/m/Y H:i')) ?></small></summary>
        <?= $this->element('Training/prescriptions', ['items' => $version['snapshot']['items']]) ?></details>
<?php endforeach; ?></section>
<?php endif; ?>
<?php if ($routine['retiredAt'] === null): ?>
<section class="workspace-section<?= $active ? ' workspace-section--split' : '' ?>"><?php if ($active): ?><div><h2>Cerrar ejecución</h2>
    <?= $this->Form->create(null, ['url' => ['action' => 'close', $routine['id'], '_method' => 'POST']]) ?>
    <?= $this->Form->control('reason', ['options' => ['completed' => 'Objetivo completado', 'fatigue' => 'Abandono por fatiga', 'other' => 'Otro motivo'], 'label' => 'Resultado']) ?>
    <?= $this->Form->button('Cerrar ejecución', ['class' => 'workspace-button']) ?><?= $this->Form->end() ?></div><?php endif; ?>
    <div><h2>Retirar rutina</h2><?= $this->Form->create(null, ['url' => ['action' => 'retire', $routine['id'], '_method' => 'POST']]) ?>
    <?= $this->Form->control('reason', ['label' => 'Motivo de retiro', 'required' => true, 'maxlength' => 300, 'id' => 'retire-reason']) ?>
    <?= $this->Form->button('Retirar del listado activo', ['class' => 'workspace-button workspace-button--danger']) ?><?= $this->Form->end() ?></div>
</section>
<?php endif; ?>
