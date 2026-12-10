<?php foreach ($items as $assignmentId => $item): ?>
    <?php
    $before = is_array($entries[$assignmentId] ?? null) ? $entries[$assignmentId] : [];
    $seriesRows = is_array($before['sets'] ?? null) ? array_values($before['sets']) : array_fill(0, $item['sets'], []);
    $plannedWeight = \App\Service\PlanService::decimal($item['weight']);
    ?>
    <fieldset class="session-form__exercise" data-session-exercise>
        <legend><?= h($item['name']) ?></legend>
        <p class="session-form__target"><?= (int)$item['sets'] ?> series × <?= (int)$item['reps'] ?> reps · <?= h($plannedWeight) ?> kg</p>
        <label class="session-form__record"><input type="checkbox" name="entries[<?= (int)$assignmentId ?>][record]" value="1" data-record-exercise<?= ($before['record'] ?? '') === '1' ? ' checked' : '' ?>> Registrar este ejercicio</label>
        <div class="session-form__columns" aria-hidden="true"><span>Serie</span><span>Peso (kg)</span><span>Reps</span><span>Calentamiento</span></div>
        <div class="session-form__sets" data-set-list>
        <?php foreach ($seriesRows as $index => $series): ?>
            <?= $this->element('Training/set_row', ['assignmentId' => $assignmentId, 'index' => $index, 'series' => is_array($series) ? $series : [], 'plannedWeight' => $plannedWeight]) ?>
        <?php endforeach; ?>
        </div>
        <div class="session-form__controls">
            <button type="button" class="workspace-button" data-add-set>Agregar serie</button>
            <label class="session-form__rpe"><span>RPE del ejercicio</span><input type="number" min="1.1" max="9.9" step="0.1" inputmode="decimal" name="entries[<?= (int)$assignmentId ?>][rpe]" value="<?= h(is_scalar($before['rpe'] ?? null) ? $before['rpe'] : '') ?>"></label>
        </div>
        <template data-set-template><?= $this->element('Training/set_row', ['assignmentId' => $assignmentId, 'index' => '__index__', 'series' => [], 'plannedWeight' => $plannedWeight]) ?></template>
    </fieldset>
<?php endforeach; ?>
