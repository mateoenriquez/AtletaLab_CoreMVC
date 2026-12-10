<?php $this->assign('title', 'Revisa la solicitud'); ?>
<h1>Revisa la solicitud</h1>
<p><?= h($errorMessage) ?></p>
<?= $this->Html->link('Ir al inicio', ['action' => 'index'], ['class' => 'workspace-button workspace-button--primary']) ?>
