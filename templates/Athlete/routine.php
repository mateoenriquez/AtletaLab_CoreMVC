<?php
$this->assign('title', $routine['title']);
$active = $routine['retiredAt'] === null && $routine['closedAt'] === null && $routine['status'] !== 'Completada';
?>
<div class="workspace-breadcrumb"><?= $this->Html->link('Rutinas', ['action' => 'routines']) ?></div>
<header class="workspace-heading"><div><h1><?= h($routine['title']) ?></h1>
    <p><?= !$active ? 'Rutina en el historial' : h($routine['status']) ?><?= $personal ? ' · Rutina personal' : '' ?><?= $routine['isDemo'] ? ' · Demostración' : '' ?></p></div>
    <div class="heading-actions">
        <?php if ($active && $personal && ($plan['snapshot']['phase'] ?? '') !== 'deload'): ?><?= $this->Html->link('Editar rutina', ['action' => 'editRoutine', $routine['id']], ['class' => 'workspace-button']) ?><?php endif; ?>
        <?php if ($active && $items): ?>
            <?= $trainsToday
                ? $this->Html->link('Registrar sesión', ['action' => 'capture', $routine['id']], ['class' => 'workspace-button workspace-button--primary'])
                : $this->Html->link('Registrar otra fecha', ['action' => 'capture', $routine['id'], '?' => ['selectDate' => '1']], ['class' => 'workspace-button workspace-button--primary']) ?>
        <?php endif; ?>
    </div>
</header>
<?php if ($returnDue): ?><p class="workspace-note">Terminó tu descarga. Los pesos vigentes se actualizarán cuando se publique el retorno.</p><?php endif; ?>
<?php if ($active && $items && !$trainsToday): ?><p class="workspace-note">Hoy toca descanso en esta rutina.</p><?php endif; ?>
<?php if ($routine['description']): ?><p><?= h($routine['description']) ?></p><?php endif; ?>
<?= $this->element('Training/routine_exercises') ?>
<?php if (!$active && $plan && ($routine['retiredAt'] || $routine['closedAt'])): ?>
    <?= $this->Html->link('Solicitar registro de una sesión anterior', ['action' => 'capture', $routine['id']], ['class' => 'workspace-button']) ?>
<?php endif; ?>
<?php if ($sessions): ?>
<section class="workspace-section"><h2>Sesiones realizadas</h2><?= $this->element('Training/history', ['legacy' => [], 'corrections' => []]) ?></section>
<?php endif; ?>
