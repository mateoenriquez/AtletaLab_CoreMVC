<?php $this->assign('title', 'Registro de atleta'); ?>
<h1>Registro de atleta</h1>
<?php if ($mailMode === 'disabled'): ?>
    <p class="auth-page__hint">El registro con verificación de correo está temporalmente indisponible.</p>
<?php else: ?>
    <?= $this->Form->create(null, ['class' => 'auth-page__form']) ?>
        <fieldset class="auth-page__fields">
            <legend>Evaluación inicial</legend>
            <?= $this->Form->control('experienceMonths', [
                'label' => 'Meses de entrenamiento de fuerza', 'type' => 'number', 'min' => 0, 'max' => 900,
                'step' => 1, 'required' => true, 'value' => $form['experienceMonths'] ?? '',
            ]) ?>
            <?= $this->Form->control('weeklySessions', [
                'label' => 'Sesiones semanales en el último mes', 'type' => 'number', 'min' => 0, 'max' => 14,
                'step' => 1, 'required' => true, 'value' => $form['weeklySessions'] ?? '',
            ]) ?>
            <?= $this->Form->control('objectiveId', [
                'label' => 'Objetivo principal', 'options' => $objectives, 'empty' => 'Selecciona tu objetivo',
                'required' => true, 'value' => $form['objectiveId'] ?? '',
            ]) ?>
        </fieldset>
        <fieldset class="auth-page__fields">
            <legend>Datos de la cuenta</legend>
            <?= $this->Form->control('firstName', ['label' => 'Nombre', 'maxlength' => 50, 'autocomplete' => 'given-name', 'required' => true, 'value' => $form['firstName'] ?? '']) ?>
            <?= $this->Form->control('lastName', ['label' => 'Apellido', 'maxlength' => 50, 'autocomplete' => 'family-name', 'required' => true, 'value' => $form['lastName'] ?? '']) ?>
            <?= $this->Form->control('birthDate', ['label' => 'Fecha de nacimiento', 'type' => 'date', 'autocomplete' => 'bday', 'required' => true, 'value' => $form['birthDate'] ?? '']) ?>
            <?= $this->Form->control('email', ['label' => 'Correo electrónico', 'type' => 'email', 'maxlength' => 200, 'autocomplete' => 'email', 'required' => true, 'value' => $form['email'] ?? '']) ?>
            <?= $this->Form->control('password', ['label' => 'Contraseña (mínimo 12 caracteres)', 'type' => 'password', 'minlength' => 12, 'maxlength' => 72, 'autocomplete' => 'new-password', 'required' => true, 'value' => '']) ?>
            <?= $this->Form->control('confirmPassword', ['label' => 'Confirmar contraseña', 'type' => 'password', 'minlength' => 12, 'maxlength' => 72, 'autocomplete' => 'new-password', 'required' => true, 'value' => '']) ?>
        </fieldset>
        <?= $this->Form->button('Enviar código de verificación', ['class' => 'workspace-button workspace-button--primary']) ?>
    <?= $this->Form->end() ?>
<?php endif; ?>
<p class="auth-page__switch"><?= $this->Html->link('Volver al inicio de sesión', ['controller' => 'Users', 'action' => 'login']) ?></p>
