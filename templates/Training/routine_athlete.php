<?php
$this->assign('title', 'Nueva rutina');
$options = [];
foreach ($athletes as $athlete) {
    $options[$athlete['id']] = $athlete['firstName'] . ' ' . $athlete['lastName'] . ($athlete['isDemo'] ? ' · Demostración' : '');
}
?>
<header class="workspace-heading"><div><h1>Nueva rutina</h1></div></header>
<?php if (!$options): ?>
    <p class="workspace-note">Necesitas un atleta disponible para crearle una rutina.</p>
<?php else: ?>
    <?= $this->Form->create(null, ['type' => 'get', 'class' => 'workspace-inline']) ?>
    <?= $this->Form->control('athlete', ['label' => 'Atleta', 'options' => $options, 'empty' => 'Seleccionar atleta', 'required' => true]) ?>
    <?= $this->Form->button('Continuar', ['class' => 'workspace-button workspace-button--primary']) ?>
    <?= $this->Form->end() ?>
<?php endif; ?>
