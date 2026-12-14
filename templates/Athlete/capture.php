<?php $this->assign('title', 'Registrar sesión'); ?>
<div class="workspace-breadcrumb"><?= $this->Html->link($routine['title'], ['action' => 'routine', $routine['id']]) ?></div>
<header class="workspace-heading workspace-heading--athlete"><div><h1><?= $historicalOnly ? 'Solicitar una sesión anterior' : 'Registrar sesión' ?></h1></div></header>
<?php if ($chooseDate): ?><p class="workspace-note"><?= $historicalOnly
    ? 'Elige cuándo entrenaste. La fecha debe pertenecer a una semana terminada y ser anterior al cierre o retiro de la rutina.'
    : 'Elige el día y la hora en que entrenaste para abrir los ejercicios de esa fecha.' ?></p><?php endif; ?>
<details class="workout-date"<?= $chooseDate || $formError || $late ? ' open' : '' ?>>
<summary><?= $chooseDate ? 'Elegir fecha y hora' : 'Cambiar fecha u hora' ?></summary>
<?= $this->Form->create(null, ['type' => 'get', 'class' => 'workspace-inline', 'url' => ['action' => 'capture', $routine['id']]]) ?>
    <?= $this->Form->control('trainedAt', ['label' => 'Fecha y hora del entrenamiento', 'type' => 'text', 'value' => $trainedAt,
        'templateVars' => [], 'id' => 'session-date', 'required' => true, 'placeholder' => 'AAAA-MM-DDThh:mm:ss', 'data-local-datetime' => '']) ?>
    <?= $this->Form->button('Usar esta fecha', ['class' => 'workspace-button']) ?>
<?= $this->Form->end() ?>
</details>
<?php if ($formError): ?><p class="workspace-note"><?= h($formError) ?></p><?php endif; ?>
<?php if ($plan): ?>
    <?php if ($late): ?><p class="workspace-note workspace-note--alert"><?= $trainerAssigned
        ? 'La semana terminó. El entrenador debe aprobar este registro.'
        : 'La solicitud quedará pendiente hasta que Administración te asigne un entrenador.' ?></p><?php endif; ?>
    <p class="workspace-note">Anota el peso y las repeticiones que hiciste. Registra también el esfuerzo de cada ejercicio.</p>
    <?= $this->Form->create(null, ['class' => 'session-form', 'data-session-form' => '', 'novalidate' => true]) ?>
    <?= $this->Form->hidden('key', ['value' => $key]) ?>
    <?= $this->Form->hidden('trainedAt', ['value' => $trainedAt]) ?>
    <?= $this->element('Training/session_form_items', ['items' => $plan['snapshot']['items']]) ?>
    <?php if ($late): ?><?= $this->Form->control('reason', ['label' => 'Motivo del registro tardío', 'required' => true, 'maxlength' => 300]) ?><?php endif; ?>
    <div class="session-form__actions"><?= $this->Form->button($late ? 'Enviar solicitud' : 'Guardar entrenamiento', ['class' => 'workspace-button workspace-button--primary']) ?></div>
    <?= $this->Form->end() ?>
<?php endif; ?>
