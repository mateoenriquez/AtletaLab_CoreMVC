<?php $this->assign('title', 'Rutinas'); ?>
<header class="workspace-heading workspace-heading--athlete"><div><h1>Rutinas</h1><p>Consulta tus planes actuales y anteriores.</p></div>
    <?php if ($currentUser->archetypeId !== null): ?>
        <?= $this->Html->link('Crear rutina', ['action' => 'addRoutine'], ['class' => 'workspace-button workspace-button--primary']) ?>
    <?php endif; ?>
</header>
<?php if ($currentUser->archetypeId === null): ?><p class="workspace-note">Administración debe asignarte un arquetipo para que puedas publicar una rutina.</p><?php endif; ?>
<?= $this->element('Training/routine_list') ?>
