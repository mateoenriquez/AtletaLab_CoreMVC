<?php $this->assign('title', 'Ejercicios'); ?>
<header class="workspace-heading"><div><h1>Ejercicios</h1><p>Busca un movimiento por nombre, grupo muscular o equipo.</p></div></header>
<?= $this->Form->create(null, ['type' => 'get', 'url' => ['action' => 'exercises'], 'class' => 'workspace-inline exercise-filters']) ?>
<?= $this->Form->control('q', ['type' => 'search', 'label' => 'Buscar', 'value' => $text, 'placeholder' => 'Por ejemplo, remo']) ?>
<?= $this->Form->control('group', ['label' => 'Grupo muscular', 'options' => array_combine($muscleGroups, $muscleGroups), 'empty' => 'Todos', 'value' => $group]) ?>
<?= $this->Form->control('equipment', ['label' => 'Equipo', 'options' => array_combine($equipmentOptions, $equipmentOptions), 'empty' => 'Todos', 'value' => $equipment]) ?>
<?= $this->Form->button('Filtrar', ['class' => 'workspace-button workspace-button--primary']) ?>
<?php if ($text || $group || $equipment): ?><?= $this->Html->link('Limpiar', ['action' => 'exercises'], ['class' => 'workspace-link']) ?><?php endif; ?>
<?= $this->Form->end() ?>
<?php if (!$exercises): ?><p class="workspace-note">No hay ejercicios con esos filtros.</p><?php else: ?>
<p class="exercise-library__count"><?= count($exercises) ?> <?= count($exercises) === 1 ? 'ejercicio' : 'ejercicios' ?></p>
<ul class="exercise-library">
<?php foreach ($exercises as $exercise): ?>
    <li><a class="exercise-library__item" href="<?= $this->Url->build(['action' => 'exercise', $exercise['id']]) ?>">
        <span class="exercise-library__media"><?= $this->element('Training/exercise_image', ['exercise' => $exercise, 'decorative' => true]) ?></span>
        <span class="exercise-library__text"><strong><?= h($exercise['name']) ?></strong><span><?= h($exercise['primary']) ?><?= $exercise['equipment'] ? ' · ' . h($exercise['equipment']) : '' ?></span></span>
        <span class="exercise-library__arrow" aria-hidden="true">›</span>
    </a></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
