<?php
$this->assign('title', $routine ? 'Editar rutina' : 'Nueva rutina');
$objectiveOptions = [];
foreach ($objectives as $objective) {
    $objectiveOptions[$objective['id']] = $objective['name'] . ' · ' . $objective['targetRepMin'] . '–' . $objective['targetRepMax'] . ' reps';
}
$exerciseOptions = [];
foreach ($exercises as $exercise) {
    $exerciseOptions[$exercise['id']] = \App\Service\ExerciseCatalog::decorate($exercise);
}
?>
<div class="workspace-breadcrumb"><?= $this->Html->link($backLabel, $back) ?></div>
<header class="workspace-heading"><div><h1><?= $routine ? 'Editar rutina' : 'Nueva rutina' ?></h1><p><?= h($athlete['firstName'] . ' ' . $athlete['lastName']) ?></p></div></header>
<?php if (!$athlete['archetypeId']): ?>
    <p class="workspace-note">Administración debe asignar un arquetipo a este atleta antes de publicar una rutina.</p>
    <?php return; ?>
<?php endif; ?>
<?php if ($trainer && !$routine && !$template && $objectiveOptions): ?>
<details class="workspace-disclosure"<?= $referenceObjective !== null ? ' open' : '' ?>>
    <summary>Consultar plantillas de referencia</summary>
    <?= $this->Form->create(null, ['type' => 'get', 'class' => 'workspace-inline']) ?>
    <?= $this->Form->control('objective', ['label' => 'Objetivo de la plantilla', 'options' => $objectiveOptions, 'value' => $referenceObjective]) ?>
    <?= $this->Form->button('Buscar plantillas', ['class' => 'workspace-button']) ?><?= $this->Form->end() ?>
    <?php if ($referenceObjective !== null): ?>
        <?php if ($references): ?><?= $this->element('Training/template_list', ['templates' => $references]) ?>
        <?php else: ?><p class="workspace-note">No hay plantillas para ese arquetipo y objetivo.</p><?php endif; ?>
    <?php endif; ?>
</details>
<?php endif; ?>
<?php if ($template): ?>
    <p class="workspace-note">Plantilla <?= h($template['title']) ?><?= $template['isDemo'] ? ' · Demostración' : '' ?>. Confirma los pesos para este atleta.
        <?php if ($recommendation): ?> IEH <?= h(number_format($recommendation['ieh'], 2, ',', '.')) ?> · <?= (int)$recommendation['perAthletes'] ?> atletas con PER comparable · <?= (int)$recommendation['outcomeAthletes'] ?> atletas con cierre.<?php endif; ?>
    </p>
    <?php if ($initial): ?><?= $this->Html->link('Preparar una estructura editable', ['action' => 'addRoutine', $athlete['id'], '?' => ['base' => '1', 'objective' => $template['objectiveId']]], ['class' => 'workspace-link']) ?><?php endif; ?>
<?php elseif ($starterTitle): ?>
    <p class="workspace-note"><?php if (!isset($references[0]['ieh'])): ?>Historial insuficiente para una recomendación. <?php endif; ?>Revisa la estructura base y prescribe el peso de cada ejercicio. El primer plan comparte su estructura por arquetipo y objetivo. Los cierres evaluables aportan evidencia para futuras recomendaciones.</p>
<?php endif; ?>
<?= $this->Form->create(null, ['url' => $formUrl, 'class' => 'program-editor', 'data-plan-editor' => '', 'novalidate' => true]) ?>
    <?= $this->Form->hidden('planVersion', ['value' => $planVersion]) ?>
    <?php if ($template): ?><?= $this->Form->hidden('templateId', ['value' => $template['id']]) ?><?php endif; ?>
    <div class="program-editor__meta">
        <?= $this->Form->control('title', ['label' => 'Nombre del plan', 'default' => $routine['title'] ?? $draft['title'] ?? $template['title'] ?? $starterTitle, 'required' => true, 'maxlength' => 100]) ?>
        <?php if ($template): ?>
            <div class="input"><span>Objetivo</span><p><?= h($objectiveOptions[$template['objectiveId']]) ?></p></div>
            <?= $this->Form->hidden('objectiveId', ['value' => $template['objectiveId']]) ?>
        <?php else: ?>
            <?= $this->Form->control('objectiveId', ['label' => 'Objetivo', 'options' => $objectiveOptions, 'default' => $routine['objectiveId'] ?? $referenceObjective]) ?>
        <?php endif; ?>
    </div>
    <?= $this->Form->control('description', ['label' => 'Notas del plan', 'type' => 'textarea', 'rows' => 3, 'default' => $routine['description'] ?? $draft['description'] ?? null]) ?>
    <details class="workspace-disclosure"><summary>Nombres de los días del plan</summary>
        <div class="program-editor__days">
        <?php foreach (\App\Service\TrainingSchedule::DAYS as $day => $label): ?>
            <?= $this->Form->control('days.' . $day, ['label' => $label, 'maxlength' => 60, 'default' => $dayLabels[$day] ?? '', 'placeholder' => 'Opcional']) ?>
        <?php endforeach; ?>
        </div>
    </details>
    <?php if (!$template): ?><p class="program-editor__hint">Selecciona los ejercicios y ajusta series, repeticiones y peso. Si organizas la rutina por días, asigna un día a cada ejercicio.</p><?php endif; ?>
    <div class="program-editor__items" data-plan-items>
        <?php foreach ($items as $index => $item): ?>
            <?php if ($template && !isset($item['exerciseId'])) { continue; } ?>
            <?= $this->element('Training/plan_row', ['index' => $index, 'item' => $item, 'exercises' => $exerciseOptions, 'fixed' => $template !== null]) ?>
        <?php endforeach; ?>
    </div>
    <?php if (!$template): ?>
        <template data-plan-template><?= $this->element('Training/plan_row', ['index' => '__index__', 'item' => [], 'exercises' => $exerciseOptions]) ?></template>
        <button type="button" class="workspace-button" data-add-plan>Agregar ejercicio</button>
    <?php endif; ?>
    <?php if ($routine): ?><?= $this->Form->control('reason', ['label' => 'Motivo del cambio', 'required' => true, 'maxlength' => 300]) ?><?php endif; ?>
    <?php if ($trainer): ?>
        <?php if (!$template): ?>
            <details class="workspace-disclosure"><summary>Compartir estructura como plantilla</summary>
                <?= $this->Form->control('templateTitle', ['label' => 'Nombre público de la plantilla', 'maxlength' => 100, 'placeholder' => 'Ej. Torso y piernas · Hipertrofia']) ?>
                <p>Completa el nombre si quieres compartir los ejercicios, días, series y repeticiones con otros entrenadores. Cada entrenador fija los pesos de su atleta. Los cambios de estructura se guardan por versión.</p>
            </details>
        <?php endif; ?>
        <fieldset class="program-editor__automation"><legend>Aumentos de carga automáticos</legend>
            <?= $this->Form->control('maxAutoIncrease', ['type' => 'number', 'label' => 'Aumento máximo por ejercicio (%)', 'default' => $maxAutoIncrease, 'min' => 0, 'max' => 100, 'step' => '0.01']) ?>
            <p>Déjalo vacío o en 0 para decidir cada aumento. Si lo autorizas, se aplica solo cuando la semana tiene datos completos, se cumple el objetivo y la fatiga está bajo el umbral.</p>
        </fieldset>
    <?php endif; ?>
    <div class="program-editor__actions">
        <?php if ($template): ?><?= $this->Form->button('Guardar borrador', ['name' => 'intent', 'value' => 'draft', 'class' => 'workspace-button']) ?><?php endif; ?>
        <?= $this->Form->button($routine ? 'Guardar cambios' : 'Publicar plan', ['class' => 'workspace-button workspace-button--primary']) ?>
    </div>
<?= $this->Form->end() ?>
