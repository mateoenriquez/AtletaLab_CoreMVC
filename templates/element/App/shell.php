<?php
$role = $currentUser->role->code;
$roleName = ['ADMIN' => 'Administrador', 'TRAINER' => 'Entrenador', 'ATHLETE' => 'Atleta'][$role];
$home = ['ADMIN' => 'Dashboard', 'TRAINER' => 'Trainer', 'ATHLETE' => 'Athlete'][$role];
$controller = $this->getRequest()->getParam('controller');
$action = $this->getRequest()->getParam('action');
$admin = $role === 'ADMIN';
$configuration = [
    'users' => ['Users', 'index', 'Usuarios'],
    'archetypes' => ['Archetypes', 'index', 'Arquetipos'],
    'objectives' => ['Objectives', 'index', 'Objetivos'],
];
$navigation = match ($role) {
    'ADMIN' => [
        'overview' => ['Dashboard', 'index', 'Resumen', '▤'],
        'tracking' => ['TrainingAdmin', 'index', 'Seguimiento', '◎'],
        'routines' => ['Routines', 'index', 'Rutinas', '▦'],
        'exercises' => ['Exercises', 'index', 'Ejercicios', '↗'],
    ],
    'TRAINER' => [
        'inbox' => ['Trainer', 'index', 'Bandeja', '◎'],
        'routines' => ['Trainer', 'routines', 'Rutinas', '▦'],
        'exercises' => ['Trainer', 'exercises', 'Ejercicios', '↗'],
        'evaluations' => ['Trainer', 'evaluations', 'Evaluaciones', '▤'],
        'corrections' => ['Trainer', 'corrections', 'Correcciones', '✓'],
        'demo' => ['Trainer', 'demo', 'Demostración', '▷'],
    ],
    'ATHLETE' => [
        'training' => ['Athlete', 'index', 'Entrenar', '↗'],
        'routines' => ['Athlete', 'routines', 'Rutinas', '▦'],
        'exercises' => ['Athlete', 'exercises', 'Ejercicios', '◎'],
        'history' => ['Athlete', 'history', 'Historial', '▤'],
    ],
};
$section = match ($controller) {
    'Dashboard' => 'overview',
    'TrainingAdmin' => in_array($action, ['addRoutine', 'editRoutine'], true) ? 'routines' : 'tracking',
    'WorkoutLogs' => 'tracking',
    'Routines', 'RoutineExercises' => 'routines',
    'Exercises' => 'exercises',
    'Users' => 'users',
    'Archetypes' => 'archetypes',
    'Objectives' => 'objectives',
    'Account' => 'account',
    'Trainer' => match ($action) {
        'routines', 'routine', 'selectRoutineAthlete', 'addRoutine', 'editRoutine', 'session' => 'routines',
        'exercises', 'exercise' => 'exercises',
        'evaluations', 'evaluation', 'weeklyReview' => 'evaluations',
        'corrections', 'correction' => 'corrections',
        'demo' => 'demo',
        default => 'inbox',
    },
    'Athlete' => match ($action) {
        'routines', 'routine', 'addRoutine', 'editRoutine' => 'routines',
        'exercises', 'exercise' => 'exercises',
        'history', 'session', 'correct' => 'history',
        default => 'training',
    },
    default => '',
};
$guideNavigation = $navigation + ($admin ? $configuration : []) + ['account' => ['Account', 'index', 'Mi cuenta']];
$profileUrl = ['controller' => 'Account', 'action' => 'index'];
$fullName = trim($currentUser->firstName . ' ' . $currentUser->lastName);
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
    <?= $this->Html->script('guide', ['defer' => true]) ?>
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
        <?php foreach ($navigation as $key => [$target, $method, $label, $mark]): ?>
            <?php $active = $section === $key; ?>
            <a class="app-shell__link<?= $active ? ' app-shell__link--active' : '' ?>" href="<?= $this->Url->build(['controller' => $target, 'action' => $method]) ?>" aria-label="<?= h($label) ?>" title="<?= h($label) ?>" data-guide-nav="<?= h($key) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                <span class="app-shell__icon" aria-hidden="true"><?= h($mark) ?></span><span class="app-shell__label"><?= h($label) ?></span>
            </a>
        <?php endforeach; ?>
        <?php if ($admin): ?>
            <details class="app-shell__settings" data-sidebar-settings<?= isset($configuration[$section]) ? ' open' : '' ?>>
                <summary class="app-shell__link" title="Configuración" aria-label="Configuración"><span class="app-shell__icon" aria-hidden="true">⚙</span><span class="app-shell__label">Configuración</span></summary>
                <div class="app-shell__settings-links">
                    <?php foreach ($configuration as $key => [$target, $method, $label]): ?>
                        <?= $this->Html->link($label, ['controller' => $target, 'action' => $method], [
                            'class' => $section === $key ? 'app-shell__link app-shell__link--active' : 'app-shell__link',
                            'aria-current' => $section === $key ? 'page' : null,
                            'data-guide-nav' => $key,
                        ]) ?>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endif; ?>
    </nav>
</aside>
<button class="app-shell__overlay" type="button" data-sidebar-close aria-label="Cerrar menú" tabindex="-1" hidden></button>
<div class="app-shell__body">
    <header class="app-shell__topbar">
        <div class="app-shell__start">
            <button class="app-shell__toggle" type="button" data-sidebar-toggle aria-controls="app-menu" aria-label="Menú principal" aria-expanded="true" title="Menú principal">☰</button>
            <span class="app-shell__location"><?= h($this->fetch('title') ?: 'AtletaLab') ?></span>
        </div>
        <div class="app-shell__account">
            <button class="app-shell__help" type="button" data-guide-open aria-haspopup="dialog" aria-controls="app-guide" hidden>Guía</button>
            <a class="app-shell__profile" href="<?= $this->Url->build($profileUrl) ?>" title="Mi cuenta" aria-label="Mi cuenta, <?= h($fullName) ?>" data-guide-nav="account"<?= $section === 'account' ? ' aria-current="page"' : '' ?>>
                <?= $this->element('App/avatar') ?>
                <span class="app-shell__identity"><?= h($fullName) ?><small><?= h($roleName) ?></small></span>
            </a>
            <?= $this->Form->create(null, ['url' => ['controller' => 'Users', 'action' => 'logout', '_method' => 'POST'], 'class' => 'inline-form', 'novalidate' => true]) ?>
            <?= $this->Form->button('Salir', ['class' => 'app-shell__logout']) ?>
            <?= $this->Form->end() ?>
        </div>
    </header>
    <main id="main" tabindex="-1" class="app-shell__main<?= $admin ? ' app-shell__main--admin' : '' ?>">
        <?= $this->Flash->render() ?>
        <?= $this->fetch('content') ?>
    </main>
</div>
<?= $this->element('App/guide', [
    'role' => $role,
    'guideNavigation' => $guideNavigation,
    'guideRoute' => $controller . '.' . $action,
    'startWelcome' => $controller === $home && $action === 'index',
]) ?>
</body>
</html>
