<?php $this->assign('title', 'Correcciones'); ?>
<header class="workspace-heading"><div><h1>Correcciones</h1><p>Solicitudes y cambios de registro de tus atletas.</p></div></header>
<?php if ($corrections === []): ?><p class="workspace-note">Todavía no hay solicitudes.</p><?php else: ?>
    <ul class="workspace-list">
    <?php foreach ($corrections as $row): ?>
        <li class="workspace-list__row"><div><strong><?= h($row['firstName'] . ' ' . $row['lastName']) ?></strong>
            <span class="workspace-list__description"><?= h($row['title']) ?> · <?= h(\App\Service\TrainingCalendar::fromUtc($row['trainedAt'])->format('d/m/Y')) ?></span>
            <span class="workspace-list__description"><?= h(['pending' => 'Pendiente', 'applied' => 'Aplicada', 'rejected' => 'Rechazada', 'obsolete' => 'Obsoleta'][$row['status']]) ?></span></div>
            <?= $this->Html->link('Ver solicitud', ['action' => 'correction', $row['id']], ['class' => 'workspace-link']) ?></li>
    <?php endforeach; ?></ul>
<?php endif; ?>
