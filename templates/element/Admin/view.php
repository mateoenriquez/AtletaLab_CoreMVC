<?php $this->assign('title', 'Detalle de ' . $resource['singular']); ?>
<div class="breadcrumb"><?= $this->Html->link($resource['title'], ['action' => 'index']) ?><span>/</span>Detalle</div>
<div class="page-heading"><div><h1><?= h($record->get('title') ?? $record->get('name') ?? $record->get('displayName') ?? ucfirst($resource['singular'])) ?></h1><p><?= h($resource['description']) ?></p></div><?php if ($canEdit || isset($editUrl)): ?><div class="heading-actions"><?= $this->Html->link('Editar ' . $resource['singular'], $editUrl ?? ['action' => 'edit', $record->id], ['class' => 'button button-primary']) ?></div><?php endif; ?></div>
<section class="card detail-card"><h2>Información de <?= h($resource['singular']) ?></h2><dl class="detail-grid">
    <?php foreach ($resource['fields'] as $field => $meta): ?>
        <?php if ($field === 'password' || !empty($meta['transient'])) { continue; } ?>
        <div class="detail-item<?= ($meta['type'] ?? '') === 'textarea' ? ' full-width' : '' ?>"><dt><?= h($meta['label']) ?></dt><dd><?= $this->Admin->value($record, $field, $resource) ?></dd></div>
    <?php endforeach ?>
    <?php foreach (['createdAt', 'updatedAt', 'loggedAt'] as $field): ?>
        <?php if ($record->has($field)): ?><div class="detail-item"><dt><?= h($this->Admin->label($field, $resource)) ?></dt><dd><?= $this->Admin->value($record, $field, $resource) ?></dd></div><?php endif ?>
    <?php endforeach ?>
</dl></section>
<?php if ($resourceController === 'Exercises'): ?>
    <?php $exercise = \App\Service\ExerciseCatalog::decorate($record->toArray()); ?>
    <?php if ($exercise['image']): ?><section class="workspace-section"><h2>Imagen de referencia</h2>
        <div class="exercise-detail__image exercise-detail__image--standalone"><?= $this->element('Training/exercise_image', ['exercise' => $exercise]) ?></div>
    </section><?php endif; ?>
<?php endif; ?>
<?php if ($resourceController === 'Routines' && $items): ?><?= $this->element('Training/routine_exercises') ?><?php endif; ?>
<?php if ($resourceController === 'Routines'): ?><div class="related-shortcut card"><div><h2>Asignaciones de la rutina</h2><p>Consulta las prescripciones y las asignaciones que ya se retiraron.</p></div><?= $this->Html->link('Ver asignaciones', ['controller' => 'RoutineExercises', 'action' => 'index', '?' => ['routineId' => $record->id]], ['class' => 'button button-secondary']) ?></div><?php endif ?>
<?php if ($resourceController === 'Users' && $record->role?->code === 'ATHLETE'): ?><div class="related-shortcut card"><?= $this->Html->link('Asignar entrenador o consultar historial', ['controller' => 'TrainingAdmin', 'action' => 'athlete', $record->id], ['class' => 'button button-secondary']) ?></div><?php endif; ?>
<?php if ($resourceController === 'WorkoutLogs' && $record->routine_exercise?->routine?->athleteId): ?><div class="related-shortcut card"><?= $this->Html->link('Seguimiento del atleta', ['controller' => 'TrainingAdmin', 'action' => 'athlete', $record->routine_exercise->routine->athleteId], ['class' => 'button button-secondary']) ?></div><?php endif; ?>
<?php if ($record->get('retiredAt')): ?><p class="workspace-note">Registro retirado. El historial se conserva.</p><?php endif; ?>
<?php if ($canDelete && !$record->get('retiredAt')): ?>
<?php $actionLabel = $canEdit ? 'Eliminar' : 'Retirar'; ?>
<section class="danger-zone"><div><h2><?= h($actionLabel . ' ' . $resource['singular']) ?></h2><p><?= h($canEdit ? ($resource['deleteWarning'] ?? 'La eliminación está sujeta a las relaciones existentes.') : 'El registro sale del plan activo y conserva el historial asociado.') ?></p></div>
    <?= $this->Form->create(null, ['url' => ['action' => 'delete', $record->id, '_method' => 'POST'], 'novalidate' => true, 'data-confirm' => '¿Confirmas ' . mb_strtolower($actionLabel) . ' este registro?']) ?>
    <?php if (!$canEdit): ?><?= $this->Form->control('reason', ['label' => 'Motivo', 'maxlength' => 300, 'required' => true]) ?><?php endif; ?>
    <?= $this->Form->button($actionLabel . ' registro', ['class' => 'button button-danger']) ?><?= $this->Form->end() ?>
</section>
<?php endif; ?>
