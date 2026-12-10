<?php $this->assign('title', 'Rutinas'); ?>
<header class="workspace-heading"><div><h1>Rutinas</h1><p>Planes e historial de tus atletas asignados.</p></div>
    <?= $this->Html->link('Crear rutina', ['action' => 'selectRoutineAthlete'], ['class' => 'workspace-button workspace-button--primary']) ?>
</header>
<?= $this->Form->create(null, ['type' => 'get', 'class' => 'workspace-inline']) ?>
<?= $this->Form->control('q', ['label' => 'Rutina o atleta', 'type' => 'search', 'value' => $search]) ?>
<?= $this->Form->control('status', ['label' => 'Estado', 'options' => array_combine($statuses, $statuses), 'empty' => 'Todos', 'value' => $status]) ?>
<?= $this->Form->control('archetype', ['label' => 'Arquetipo', 'options' => $archetypes, 'empty' => 'Todos', 'value' => $archetypeId]) ?>
<?= $this->Form->button('Filtrar rutinas', ['class' => 'workspace-button']) ?><?= $this->Form->end() ?>
<?= $this->element('Training/routine_list') ?>
