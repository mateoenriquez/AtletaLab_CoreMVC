<?php $this->assign('title', 'Rutinas'); ?>
<header class="workspace-heading workspace-heading--athlete"><div><h1>Rutinas</h1><p>Consulta tus planes actuales y anteriores.</p></div>
    <?= $this->Html->link('Crear rutina', ['action' => 'addRoutine'], ['class' => 'workspace-button workspace-button--primary']) ?>
</header>
<?= $this->element('Training/routine_list') ?>
