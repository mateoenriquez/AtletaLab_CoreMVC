<?php
$role = $currentUser->role->code;
$roleName = ['ADMIN' => 'Administrador', 'TRAINER' => 'Entrenador', 'ATHLETE' => 'Atleta'][$role];
$home = ['ADMIN' => 'Dashboard', 'TRAINER' => 'Trainer', 'ATHLETE' => 'Athlete'][$role];
$controller = $this->getRequest()->getParam('controller');
$action = $this->getRequest()->getParam('action');
$admin = $role === 'ADMIN';
$athlete = $role === 'ATHLETE';
$configuration = ['Users' => 'Usuarios', 'Archetypes' => 'Arquetipos', 'Objectives' => 'Objetivos'];
$navigation = match ($role) {
    'ADMIN' => [['Dashboard', 'index', 'Resumen', '▤'], ['TrainingAdmin', 'index', 'Seguimiento', '◎'], ['Routines', 'index', 'Rutinas', '▦'], ['Exercises', 'index', 'Ejercicios', '↗']],
    'TRAINER' => [['Trainer', 'index', 'Bandeja', '◎'], ['Trainer', 'routines', 'Rutinas', '▦'], ['Trainer', 'exercises', 'Ejercicios', '↗'], ['Trainer', 'evaluations', 'Evaluaciones', '▤'], ['Trainer', 'corrections', 'Correcciones', '✓'], ['Trainer', 'demo', 'Demostración', '▷']],
    'ATHLETE' => [['Athlete', 'index', 'Entrenar', '↗'], ['Athlete', 'routines', 'Rutinas', '▦'], ['Athlete', 'exercises', 'Ejercicios', '◎'], ['Athlete', 'history', 'Historial', '▤']],
};
$section = match ($action) {
    'routine', 'addRoutine', 'editRoutine', 'selectRoutineAthlete' => 'routines',
    'evaluation', 'weeklyReview' => 'evaluations', 'correction' => 'corrections',
    'exercise' => 'exercises',
    'session', 'correct' => $athlete ? 'history' : 'index',
    'capture', 'athlete' => 'index', default => $action,
};
$fullName = trim($currentUser->firstName . ' ' . $currentUser->lastName);
$initial = $currentUser->avatarInitial ?: mb_strtoupper(mb_substr($currentUser->firstName, 0, 1));
?>
<!doctype html>
<html lang="es">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($this->fetch('title') ?: $roleName) ?> · AtletaLab</title>
    <?= $this->Html->meta('icon', 'img/mark.svg', ['type' => 'image/svg+xml']) ?>
    <?= $this->Html->css('atletalab') ?>
    <?= $this->Html->script('shell', ['defer' => true]) ?>
    <?php if ($admin): ?><?= $this->Html->script('admin', ['defer' => true]) ?><?php endif; ?>
    <?php if (!$admin || in_array($action, ['addRoutine', 'editRoutine'], true)): ?><?= $this->Html->script('training', ['defer' => true]) ?><?php endif; ?>
</head>
<body class="app-shell app-shell--<?= h(strtolower($role)) ?>" data-app-shell>
<a href="#main" class="skip-link">Saltar al contenido</a>
<aside class="app-shell__sidebar" id="app-menu" aria-label="Menú" data-sidebar>
    <a class="app-shell__brand" href="<?= $this->Url->build(['controller' => $home, 'action' => 'index']) ?>" aria-label="AtletaLab, inicio">
        <?= $this->Html->image('mark.svg', ['alt' => '', 'width' => 35, 'height' => 35]) ?>
        <span>Atleta<span>Lab</span></span>
    </a>
    <button class="app-shell__drawer-close" type="button" data-sidebar-dismiss aria-label="Cerrar menú principal">×</button>
    <nav class="app-shell__nav" aria-label="Navegación principal">
        <?php foreach ($navigation as [$target, $method, $label, $mark]): ?>
            <?php $adminEditor = $controller === 'TrainingAdmin' && $section === 'routines'; ?>
            <?php $active = $admin ? (!$adminEditor && $controller === $target) || ($target === 'Routines' && ($adminEditor || $controller === 'RoutineExercises')) : ($controller === $target && $section === $method); ?>
            <a class="app-shell__link<?= $active ? ' app-shell__link--active' : '' ?>" href="<?= $this->Url->build(['controller' => $target, 'action' => $method]) ?>" aria-label="<?= h($label) ?>" title="<?= h($label) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                <span class="app-shell__icon" aria-hidden="true"><?= h($mark) ?></span><span class="app-shell__label"><?= h($label) ?></span>
            </a>
        <?php endforeach; ?>
        <?php if ($admin): ?>
            <details class="app-shell__settings" data-sidebar-settings<?= isset($configuration[$controller]) ? ' open' : '' ?>>
                <summary class="app-shell__link" title="Configuración" aria-label="Configuración"><span class="app-shell__icon" aria-hidden="true">⚙</span><span class="app-shell__label">Configuración</span></summary>
                <div class="app-shell__settings-links">
                    <?php foreach ($configuration as $target => $label): ?>
                        <?= $this->Html->link($label, ['controller' => $target, 'action' => 'index'], ['class' => $controller === $target ? 'app-shell__link app-shell__link--active' : 'app-shell__link', 'aria-current' => $controller === $target ? 'page' : null]) ?>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endif; ?>
    </nav>
</aside>
<button class="app-shell__overlay" type="button" data-sidebar-close aria-label="Cerrar menú" hidden></button>
<div class="app-shell__body">
    <header class="app-shell__topbar">
        <div class="app-shell__start">
            <button class="app-shell__toggle" type="button" data-sidebar-toggle aria-controls="app-menu" aria-label="Menú principal" aria-expanded="true" title="Menú principal">☰</button>
            <span class="app-shell__location"><?= h($this->fetch('title') ?: 'AtletaLab') ?></span>
        </div>
        <div class="app-shell__account">
            <a class="app-shell__profile" href="<?= $this->Url->build(['controller' => 'Account', 'action' => 'index']) ?>" title="Mi cuenta" aria-label="Mi cuenta, <?= h($fullName) ?>">
                <span class="app-shell__avatar" aria-hidden="true"><?= h($initial) ?></span>
                <span class="app-shell__identity"><?= h($fullName) ?><small><?= h($roleName) ?></small></span>
            </a>
            <?= $this->Form->create(null, ['url' => ['controller' => 'Users', 'action' => 'logout', '_method' => 'POST'], 'class' => 'inline-form', 'novalidate' => true]) ?>
            <?= $this->Form->button('Salir', ['class' => 'app-shell__logout']) ?>
            <?= $this->Form->end() ?>
        </div>
    </header>
    <main id="main" class="app-shell__main<?= $admin ? ' app-shell__main--admin' : '' ?>">
        <?= $this->Flash->render() ?>
        <?= $this->fetch('content') ?>
    </main>
</div>
</body>
</html>
