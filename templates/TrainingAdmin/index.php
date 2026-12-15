<?php $this->assign('title', 'Seguimiento'); ?>
<header class="workspace-heading"><div><h1>Seguimiento</h1><p>Asigna entrenadores y consulta la actividad de cada atleta.</p></div></header>
<?= $this->Form->create(null, ['type' => 'get', 'class' => 'workspace-inline', 'url' => ['action' => 'index']]) ?>
<?= $this->Form->control('q', ['label' => 'Nombre del atleta', 'type' => 'search', 'value' => $search]) ?>
<?= $this->Form->control('unassigned', ['label' => 'Sin entrenador', 'type' => 'checkbox', 'checked' => $unassigned]) ?>
<?= $this->Form->control('demo', ['label' => 'Incluir demostración', 'type' => 'checkbox', 'checked' => $includeDemo]) ?>
<?= $this->Form->button('Filtrar', ['class' => 'workspace-button']) ?><?= $this->Form->end() ?>
<?php if (count($athletes) === 0): ?><p class="workspace-note">No hay atletas con esos filtros.</p><?php else: ?>
<ul class="workspace-list"><?php foreach ($athletes as $row): ?><li class="workspace-list__row">
    <div><strong><?= h($row['firstName'] . ' ' . $row['lastName']) ?></strong>
        <span class="workspace-list__description"><?= $row['trainerFirst'] === null ? 'Sin entrenador' : 'Entrenador asignado · ' . h($row['trainerFirst'] . ' ' . $row['trainerLast']) ?><?= $row['isDemo'] ? ' · Datos de ejemplo' : '' ?>
            <?php if ($row['intakeGoal']): ?> · <?= h($row['intakeGoal']) ?><?php endif; ?>
            <?php if ($row['intakeGoal'] && $row['intakePending'] && $row['responsibleId'] !== null && (int)$row['intakeReviewer'] !== (int)$row['responsibleId']): ?> · Revisión inicial pendiente<?php endif; ?>
            <?php if ($row['trainerFirst'] === null && $row['pending']): ?> · <?= (int)$row['pending'] ?> solicitudes pendientes de asignación<?php endif; ?></span></div>
    <?= $this->Html->link($row['trainerFirst'] === null ? 'Asignar entrenador' : 'Ver ficha', ['action' => 'athlete', $row['id']], ['class' => 'workspace-link']) ?>
</li><?php endforeach; ?></ul>
<?php if ($this->Paginator->hasPage(2)): ?>
    <div class="table-footer"><span class="muted"><?= h($this->Paginator->counter('Página {{page}} de {{pages}}')) ?></span>
        <nav aria-label="Paginación de atletas"><ul class="pagination"><?= $this->Paginator->prev('Anterior') ?><?= $this->Paginator->numbers(['modulus' => 3]) ?><?= $this->Paginator->next('Siguiente') ?></ul></nav>
    </div>
<?php endif; ?>
<?php endif; ?>
