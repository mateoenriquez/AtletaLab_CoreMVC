<?php
use App\Service\ProfilePhoto;

$this->assign('title', 'Mi cuenta');
?>
<header class="workspace-heading"><div><h1>Mi cuenta</h1><p>Personaliza tu foto de perfil y protege tu acceso.</p></div></header>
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
        <h2 id="avatar-title">Foto de perfil</h2>
        <div class="account-settings__photo">
            <?= $this->element('App/avatar', ['preview' => true]) ?>
            <div class="account-settings__photo-options">
                <?php if ($photoFormats): ?>
                    <?= $this->Form->create(null, ['type' => 'file', 'class' => 'account-settings__photo-form']) ?>
                    <?= $this->Form->hidden('intent', ['value' => 'uploadPhoto']) ?>
                    <?= $this->Form->control('profilePhoto', [
                        'type' => 'file', 'label' => 'Elegir imagen', 'accept' => implode(',', array_keys($photoFormats)),
                        'aria-describedby' => 'avatar-requirements', 'required' => true,
                    ]) ?>
                    <p class="account-settings__hint" id="avatar-requirements">
                        <?= h(implode(', ', $photoFormats)) ?> de hasta <?= ProfilePhoto::MAX_BYTES / 1048576 ?> MiB. Cada lado debe medir entre <?= ProfilePhoto::MIN_SIDE ?> y <?= ProfilePhoto::MAX_SIDE ?> px. La imagen se recorta al centro.
                    </p>
                    <?= $this->Form->button('Guardar foto', ['class' => 'workspace-button workspace-button--primary']) ?>
                    <?= $this->Form->end() ?>
                <?php else: ?>
                    <p class="account-settings__hint">Esta instalación requiere GD con soporte PNG para habilitar la carga de fotos.</p>
                <?php endif; ?>
                <?php if ($currentUser->get('avatarPhotoVersion') !== null): ?>
                    <?= $this->Form->create(null, ['class' => 'inline-form']) ?>
                    <?= $this->Form->hidden('intent', ['value' => 'removePhoto']) ?>
                    <?= $this->Form->button('Quitar foto', ['class' => 'workspace-button']) ?>
                    <?= $this->Form->end() ?>
                <?php else: ?>
                    <p class="account-settings__hint">Por defecto, se muestra la inicial de tu nombre.</p>
                <?php endif; ?>
            </div>
        </div>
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
