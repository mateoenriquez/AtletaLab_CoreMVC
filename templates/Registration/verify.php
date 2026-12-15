<?php $this->assign('title', 'Verifica tu correo'); ?>
<h1>Verifica tu correo</h1>
<p class="auth-page__hint">Si el correo está disponible, recibirás un código de seis cifras en <strong><?= h($pending['email']) ?></strong>. Vence en diez minutos.</p>
<p class="auth-page__hint">Arquetipo sugerido <strong><?= h($pending['archetype']) ?></strong> · Objetivo <strong><?= h($pending['objective']) ?></strong>.</p>
<?php if ($mailMode === 'local'): ?>
    <?= $this->element('App/local_mail', ['purpose' => 'register', 'mailAddress' => $pending['email'], 'mailSent' => true]) ?>
<?php endif; ?>
<?= $this->Form->create(null, ['class' => 'auth-page__form']) ?>
    <?= $this->Form->hidden('intent', ['value' => 'verify']) ?>
    <?= $this->Form->control('code', [
        'label' => 'Código de verificación', 'inputmode' => 'numeric', 'autocomplete' => 'one-time-code',
        'pattern' => '[0-9]{6}', 'maxlength' => 6, 'required' => true, 'value' => '',
    ]) ?>
    <?= $this->Form->button('Verificar y crear cuenta', ['class' => 'workspace-button workspace-button--primary']) ?>
<?= $this->Form->end() ?>
<?php if ($mailMode !== 'disabled'): ?>
    <?= $this->Form->create(null, ['class' => 'auth-page__form']) ?>
        <?= $this->Form->hidden('intent', ['value' => 'resend']) ?>
        <?= $this->Form->button('Reenviar código', ['class' => 'workspace-button']) ?>
    <?= $this->Form->end() ?>
<?php endif; ?>
<p class="auth-page__switch"><?= $this->Html->link('Cambiar los datos del registro', ['action' => 'index']) ?></p>
<p class="auth-page__switch"><?= $this->Html->link('Volver al inicio de sesión', ['controller' => 'Users', 'action' => 'login']) ?></p>
