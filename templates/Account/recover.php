<?php $this->assign('title', 'Recuperar contraseña'); ?>
<h1>Recuperar contraseña</h1>
<?php if ($mailMode === 'disabled'): ?>
    <p class="auth-page__hint">La recuperación por correo no está disponible. Contacta con Administración para recuperar tu acceso.</p>
<?php else: ?>
    <p class="auth-page__hint">Un código de seis cifras permite verificar tu correo y establecer otra contraseña.</p>
    <?php if ($mailMode === 'local'): ?><?= $this->element('App/local_mail', ['purpose' => 'reset', 'mailAddress' => $email, 'mailSent' => (bool)$email]) ?><?php endif; ?>
    <?php if ($email): ?>
        <?= $this->Form->create(null, ['class' => 'auth-page__form']) ?>
        <?= $this->Form->hidden('intent', ['value' => 'confirm']) ?>
        <?= $this->element('App/password_fields', ['optional' => false]) ?>
        <?= $this->Form->button('Cambiar contraseña', ['class' => 'workspace-button workspace-button--primary']) ?>
        <?= $this->Form->end() ?>
        <details class="auth-page__reissue"><summary>Usar otro correo o pedir otro código</summary>
    <?php endif; ?>
    <?= $this->Form->create(null, ['class' => 'auth-page__form']) ?>
    <?= $this->Form->hidden('intent', ['value' => 'request']) ?>
    <?= $this->Form->control('email', ['type' => 'email', 'label' => 'Correo electrónico', 'autocomplete' => 'email', 'maxlength' => 200, 'required' => true, 'default' => $email]) ?>
    <?= $this->Form->button('Solicitar código', ['class' => 'workspace-button' . ($email ? '' : ' workspace-button--primary')]) ?>
    <?= $this->Form->end() ?>
    <?php if ($email): ?></details><?php endif; ?>
<?php endif; ?>
<p class="auth-page__switch"><?= $this->Html->link('Volver al inicio de sesión', ['controller' => 'Users', 'action' => 'login']) ?></p>
