<?php $this->assign('title', 'Solicitud de corrección'); ?>
<div class="workspace-breadcrumb"><?= $this->Html->link('Correcciones', ['action' => 'corrections']) ?></div>
<header class="workspace-heading"><div><h1>Solicitud de corrección</h1><p><?= h($athlete['firstName'] . ' ' . $athlete['lastName']) ?> · <?= h(\App\Service\TrainingCalendar::fromUtc($correction['trainedAt'])->format('d/m/Y H:i')) ?></p></div></header>
<p><strong><?= h(['edit' => 'Edición de sesión', 'void' => 'Anulación de sesión', 'late' => 'Registro de una sesión anterior'][$correction['kind']]) ?></strong> · <?= h(['pending' => 'Pendiente', 'applied' => 'Aplicada', 'rejected' => 'Rechazada', 'obsolete' => 'Obsoleta'][$correction['status']]) ?></p>
<p><?= h($correction['reason']) ?></p>
<section class="workspace-section workspace-section--split">
    <div><h2>Registro anterior</h2><?= $this->element('Training/session_table', ['entries' => $oldEntries, 'items' => $items]) ?></div>
    <div><h2>Registro solicitado</h2><?= $this->element('Training/session_table', ['entries' => $newEntries, 'items' => $items]) ?></div>
</section>
<?php if ($correction['status'] === 'pending'): ?>
    <?= $this->Form->create(null, ['class' => 'workspace-inline']) ?>
    <?= $this->Form->button('Aprobar corrección', ['name' => 'decision', 'value' => 'accept', 'class' => 'workspace-button workspace-button--primary']) ?>
    <?= $this->Form->button('Rechazar', ['name' => 'decision', 'value' => 'reject', 'class' => 'workspace-button workspace-button--danger']) ?>
    <?= $this->Form->end() ?>
<?php endif; ?>
