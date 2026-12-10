<?php
$this->assign('title', 'Resumen');
$scope = $includeDemo ? [] : ['demo' => '0'];
?>
<header class="workspace-heading"><div><h1>Resumen</h1><p>Asignaciones pendientes y actividad de entrenamiento.</p></div>
    <?= $this->Html->link('Ir a seguimiento', ['controller' => 'TrainingAdmin', 'action' => 'index', '?' => $scope], ['class' => 'workspace-button workspace-button--primary']) ?>
</header>
<nav class="dashboard-scope" aria-label="Datos del resumen">
    <?= $this->Html->link('Todos los datos', ['action' => 'index'], ['class' => 'workspace-button', 'aria-current' => $includeDemo ? 'true' : null]) ?>
    <?= $this->Html->link('Solo datos reales', ['action' => 'index', '?' => ['demo' => '0']], ['class' => 'workspace-button', 'aria-current' => !$includeDemo ? 'true' : null]) ?>
    <span><?= $includeDemo ? 'Incluye registros de demostración.' : 'Mostrando actividad real.' ?></span>
</nav>
<section class="stat-grid" aria-label="Indicadores del sistema">
    <?php foreach ([
        ['unassigned', 'Atletas sin entrenador', 'Revisar asignaciones', ['controller' => 'TrainingAdmin', 'action' => 'index', '?' => ['unassigned' => '1'] + $scope]],
        ['active', 'Rutinas en curso', 'Consultar planes', ['controller' => 'Routines', 'action' => 'index', '?' => ['scope' => 'open'] + $scope]],
        ['sessions', 'Sesiones registradas', 'Ver actividad por atleta', ['controller' => 'TrainingAdmin', 'action' => 'index', '?' => $scope]],
    ] as [$key, $label, $hint, $url]): ?>
        <a class="card stat-card" href="<?= $this->Url->build($url) ?>"><div class="stat-top"><span><?= h($label) ?></span></div><strong class="stat-value"><?= (int)$stats[$key] ?></strong><span class="stat-caption"><?= h($hint) ?></span></a>
    <?php endforeach; ?>
</section>
<div class="app-overview">
    <section class="card activity-card">
        <div class="card-heading"><div><h2>Sesiones recientes</h2><p>Actividad confirmada de atletas.</p></div></div>
        <div class="activity-list">
            <?php foreach ($recentSessions as $session): ?>
                <a class="activity-item" href="<?= $this->Url->build(['controller' => 'TrainingAdmin', 'action' => 'session', $session['id']]) ?>">
                    <span class="activity-content"><strong><?= h($session['firstName'] . ' ' . $session['lastName']) ?></strong><small><?= h($session['title']) ?> · <?= h(\App\Service\TrainingCalendar::fromUtc($session['trainedAt'])->format('d/m/Y H:i')) ?><?= $session['isDemo'] ? ' · Demostración' : '' ?></small></span>
                </a>
            <?php endforeach; ?>
            <?php if (!$recentSessions): ?><p class="workspace-note">Las primeras sesiones por series aparecerán aquí. Puedes consultar los registros anteriores en la ficha del atleta.</p><?php endif; ?>
        </div>
    </section>
    <section class="card activity-card">
        <div class="card-heading"><div><h2>Rutinas en curso recientes</h2></div></div>
        <div class="activity-list">
            <?php foreach ($recentRoutines as $routine): ?>
                <a class="activity-item" href="<?= $this->Url->build(['controller' => 'Routines', 'action' => 'view', $routine->id]) ?>">
                    <span class="activity-content"><strong><?= h($routine->title) ?></strong><small><?= h($routine->athlete->firstName . ' ' . $routine->athlete->lastName) ?><?= $routine->isDemo ? ' · Demostración' : '' ?></small></span>
                    <?= $this->Admin->status($routine->status) ?>
                </a>
            <?php endforeach; ?>
            <?php if (!count($recentRoutines)): ?><p class="workspace-note">Todavía no hay rutinas en curso con este filtro.</p><?php endif; ?>
        </div>
    </section>
</div>
