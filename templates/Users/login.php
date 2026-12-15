<?php $this->assign('title', 'Iniciar sesión'); ?>
<h1>Iniciar sesión</h1>
<p class="auth-page__hint">Entra con el correo de tu cuenta AtletaLab.</p>
<?= $this->Form->create(null, ['novalidate' => true, 'class' => 'auth-page__form']) ?>
    <?= $this->Form->control('email', ['label' => 'Correo electrónico', 'type' => 'email', 'autocomplete' => 'username', 'required' => true]) ?>
    <?= $this->Form->control('password', ['label' => 'Contraseña', 'type' => 'password', 'value' => '', 'autocomplete' => 'current-password', 'required' => true]) ?>
    <?= $this->Form->button('Iniciar sesión', ['class' => 'workspace-button workspace-button--primary']) ?>
<?= $this->Form->end() ?>
<p class="auth-page__switch"><?= $this->Html->link('Olvidé mi contraseña', ['controller' => 'Account', 'action' => 'recover']) ?></p>
<p class="auth-page__switch"><?= $this->Html->link('Registrarme como atleta', ['controller' => 'Registration', 'action' => 'index']) ?></p>
