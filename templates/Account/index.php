<?php $this->assign('title', 'Mi cuenta'); ?>
<header class="workspace-heading"><div><h1>Mi cuenta</h1><p>Personaliza tu avatar y protege tu acceso.</p></div></header>
<div class="account-settings">
    <section class="account-settings__section" aria-labelledby="identity-title">
        <h2 id="identity-title">Datos de la cuenta</h2>
        <dl class="account-settings__details">
            <div><dt>Nombre</dt><dd><?= h($currentUser->firstName) ?></dd></div>
            <div><dt>Apellido</dt><dd><?= h($currentUser->lastName) ?></dd></div>
            <div><dt>Correo de acceso</dt><dd><?= h($currentUser->email) ?></dd></div>
        </dl>
        <p class="workspace-note">Administración gestiona tu nombre y apellido.</p>
        <?= $this->Form->create(null, ['class' => 'workspace-inline']) ?>
        <?= $this->Form->hidden('intent', ['value' => 'username']) ?>
        <?= $this->Form->control('username', ['label' => 'Nombre de usuario', 'maxlength' => 30, 'minlength' => 3, 'default' => $currentUser->username, 'autocomplete' => 'off', 'required' => true]) ?>
        <?= $this->Form->button('Guardar usuario', ['class' => 'workspace-button']) ?>
        <?= $this->Form->end() ?>
    </section>
    <section class="account-settings__section" aria-labelledby="avatar-title">
        <h2 id="avatar-title">Avatar</h2>
        <?= $this->Form->create(null, ['class' => 'workspace-inline']) ?>
        <?= $this->Form->hidden('intent', ['value' => 'avatar']) ?>
        <?= $this->Form->control('avatarInitial', ['label' => 'Iniciales personalizadas', 'maxlength' => 2, 'value' => $currentUser->avatarInitial, 'placeholder' => mb_strtoupper(mb_substr($currentUser->firstName, 0, 1))]) ?>
        <?= $this->Form->button('Guardar avatar', ['class' => 'workspace-button']) ?>
        <?= $this->Form->end() ?>
        <p class="account-settings__hint">Deja el campo vacío para usar la inicial de tu nombre.</p>
    </section>
    <section class="account-settings__section account-settings__section--access" aria-labelledby="credentials-title">
        <h2 id="credentials-title">Cambiar contraseña</h2>
        <?php if ($mailMode === 'disabled'): ?>
            <p class="workspace-note">La verificación por correo no está disponible en esta instalación.</p>
        <?php else: ?>
            <p>Solicita un código para cambiar tu contraseña.</p>
            <?php if ($mailMode === 'local'): ?><?= $this->element('App/local_mail', ['purpose' => 'change', 'mailAddress' => $currentUser->email, 'mailSent' => $sent]) ?><?php endif; ?>
            <?= $this->Form->create() ?>
            <?= $this->Form->hidden('intent', ['value' => 'request']) ?>
            <?= $this->Form->button($sent ? 'Pedir otro código' : 'Solicitar código', ['class' => 'workspace-button']) ?>
            <?= $this->Form->end() ?>
            <?php if ($sent): ?>
                <?= $this->Form->create(null, ['class' => 'account-settings__form']) ?>
                <?= $this->Form->hidden('intent', ['value' => 'confirm']) ?>
                <?= $this->element('App/password_fields', ['optional' => false]) ?>
                <?= $this->Form->button('Guardar contraseña', ['class' => 'workspace-button workspace-button--primary']) ?>
                <?= $this->Form->end() ?>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>
