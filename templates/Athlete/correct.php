<?php $this->assign('title', 'Corregir sesión'); ?>
<div class="workspace-breadcrumb"><?= $this->Html->link('Volver a la sesión', ['action' => 'session', $session['id']]) ?></div>
<header class="workspace-heading workspace-heading--athlete"><div><h1>Corregir sesión</h1><p><?= h($session['title']) ?></p></div></header>
<p class="workspace-note"><?= !$late ? 'Se conservará el registro anterior en el historial.'
    : ($trainerAssigned ? 'La semana ya terminó. Los cambios se envían a tu entrenador.'
        : 'La solicitud quedará pendiente hasta que Administración te asigne un entrenador.') ?></p>
<?= $this->Form->create(null, ['class' => 'session-form', 'data-session-form' => '', 'novalidate' => true]) ?>
    <?= $this->Form->hidden('revisionId', ['value' => $session['revisionId']]) ?>
    <?= $this->Form->hidden('key', ['value' => $key]) ?>
    <?= $this->element('Training/session_form_items') ?>
    <?= $this->Form->control('reason', ['label' => 'Motivo de corrección o anulación', 'required' => true, 'maxlength' => 300]) ?>
    <div class="session-form__actions">
        <?= $this->Form->button($late ? 'Solicitar corrección' : 'Guardar corrección', ['name' => 'kind', 'value' => 'edit', 'class' => 'workspace-button workspace-button--primary']) ?>
        <?= $this->Form->button($late ? 'Solicitar anulación' : 'Anular registro', ['name' => 'kind', 'value' => 'void', 'class' => 'workspace-button workspace-button--danger', 'data-confirm-action' => '¿Confirmas la anulación de esta sesión?']) ?>
    </div>
<?= $this->Form->end() ?>
