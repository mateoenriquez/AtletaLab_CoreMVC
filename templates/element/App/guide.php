<?php
declare(strict_types=1);

$file = ['ADMIN' => 'admin', 'TRAINER' => 'trainer', 'ATHLETE' => 'athlete'][$role];
$catalog = require CONFIG . 'guides' . DS . $file . '.php';
$walkthrough = $catalog['pages'][$guideRoute] ?? null;
if ($guideRoute === 'Account.index') {
    $walkthrough = [
        'title' => 'Mi cuenta',
        'steps' => [
            ['title' => 'Comprueba tu correo de acceso', 'text' => 'Aquí puedes consultar tus datos y elegir un nombre de usuario. Para actualizar nombre o apellido, contacta con Administración.', 'target' => '#identity-title'],
            ['title' => 'Cambia tu foto de perfil', 'text' => 'Elige una imagen que cumpla los formatos y tamaños indicados y pulsa Guardar foto. Usa Quitar foto para volver a la inicial de tu nombre.', 'target' => '[aria-labelledby="avatar-title"]'],
            ['title' => 'Cambia tu contraseña', 'text' => 'Si la verificación está disponible, solicita un código al correo de acceso y confírmalo con la nueva contraseña.', 'target' => '#credentials-title'],
        ],
    ];
}
$tour = [];
foreach ($guideNavigation as $key => [$controller, $action, $label]) {
    $tour[] = [
        'title' => $label,
        'text' => $catalog['tour'][$key],
        'nav' => $key,
        'url' => $this->Url->build(compact('controller', 'action')),
    ];
}
$payload = [
    'key' => hash('sha256', $this->Url->build('/') . ':' . $role . ':' . $currentUser->id),
    'route' => $guideRoute,
    'startWelcome' => $startWelcome,
    'welcome' => $catalog['welcome'],
    'tour' => $tour,
    'walkthrough' => $walkthrough,
];
?>
<svg class="app-guide-shade" data-guide-shade aria-hidden="true" focusable="false" hidden>
    <path fill-rule="evenodd"></path>
</svg>
<dialog class="app-guide" id="app-guide" data-app-guide
    data-guide-config="<?= h(json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>"
    aria-labelledby="app-guide-title" aria-describedby="app-guide-description">
    <header class="app-guide__header">
        <p class="app-guide__kind" data-guide-kind hidden></p>
        <button type="button" class="app-guide__close" data-guide-close aria-label="Cerrar guía" title="Cerrar guía">×</button>
    </header>
    <h2 id="app-guide-title" class="app-guide__title" tabindex="-1" data-guide-title>Guías de AtletaLab</h2>
    <p id="app-guide-description" class="app-guide__description" data-guide-description></p>
    <div class="app-guide__choices" data-guide-choices>
        <button type="button" class="app-guide__choice" data-guide-start="welcome">Bienvenida</button>
        <button type="button" class="app-guide__choice" data-guide-start="tour">Recorrido por el panel</button>
        <?php if ($walkthrough !== null): ?>
            <button type="button" class="app-guide__choice" data-guide-start="walkthrough">Guía de esta sección · <?= h($walkthrough['title']) ?></button>
        <?php endif; ?>
    </div>
    <a class="app-guide__link" data-guide-link hidden></a>
    <div class="app-guide__controls" data-guide-controls hidden>
        <div class="app-guide__progress">
            <progress data-guide-progress max="1" value="1" aria-label="Progreso de la guía"></progress>
            <span data-guide-count aria-live="polite"></span>
        </div>
        <footer class="app-guide__actions">
            <button type="button" class="app-guide__skip" data-guide-skip>Omitir</button>
            <button type="button" class="workspace-button" data-guide-back>Atrás</button>
            <button type="button" class="workspace-button workspace-button--primary" data-guide-next>Siguiente</button>
        </footer>
    </div>
</dialog>
