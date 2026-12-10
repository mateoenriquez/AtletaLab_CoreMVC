<?php $this->assign('title', 'Evaluaciones'); ?>
<header class="workspace-heading"><div><h1>Evaluaciones</h1><p>Consulta la rutina actual y el rendimiento semanal de tus atletas.</p></div></header>
<?php if (!$athletes): ?><p class="workspace-note">Todavía no tienes atletas asignados.</p><?php else: ?>
<div class="weekly-roster">
    <?php foreach ($athletes as $row): ?>
        <article class="weekly-roster__row">
            <div><h2><?= h($row['firstName'] . ' ' . $row['lastName']) ?></h2><p><?= $row['archetype'] ? 'Arquetipo · ' . h($row['archetype']) : 'Sin arquetipo' ?></p></div>
            <div class="weekly-roster__routine"><strong><?= h($row['title'] ?? 'Sin rutina activa') ?></strong><span><?= $row['objective'] ? 'Objetivo · ' . h($row['objective']) : 'Objetivo por asignar' ?></span></div>
            <div><?= $this->Admin->status($row['status'] ?? 'Sin plan') ?></div>
            <?= $this->Html->link('Detalles', ['action' => 'weeklyReview', $row['id']], ['class' => 'workspace-button', 'target' => '_blank', 'rel' => 'noopener', 'aria-label' => 'Detalles de ' . $row['firstName'] . ' ' . $row['lastName'] . ' (abre en otra pestaña)']) ?>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($evaluations): ?>
<details class="workspace-disclosure weekly-roster__history">
    <summary>Evaluaciones guardadas (<?= count($evaluations) ?>)</summary>
    <?= $this->element('Training/evaluation_list') ?>
</details>
<?php endif; ?>
