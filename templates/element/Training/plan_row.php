<?php
$prefix = 'items[' . $index . ']';
$field = static fn(string $key): string => is_scalar($item[$key] ?? null) ? (string)$item[$key] : '';
$fixed = $fixed ?? false;
$selected = $exercises[$field('exerciseId')] ?? [];
?>
<fieldset class="program-editor__row" data-plan-row>
    <legend class="program-editor__legend">Ejercicio del plan</legend>
    <input type="hidden" name="<?= h($prefix) ?>[id]" value="<?= h($field('id') ?: '0') ?>">
    <label class="program-editor__exercise"><span>Ejercicio</span>
        <?php if ($fixed): ?><span class="program-editor__name"><?= h($selected['name'] ?? 'Ejercicio de plantilla') ?></span>
            <input type="hidden" name="<?= h($prefix) ?>[exerciseId]" value="<?= h($field('exerciseId')) ?>">
        <?php else: ?><select name="<?= h($prefix) ?>[exerciseId]" data-plan-exercise><option value="">Seleccionar</option>
            <?php foreach ($exercises as $exerciseId => $exercise): ?>
            <option value="<?= (int)$exerciseId ?>" data-image="<?= $exercise['image'] ? h($this->Url->image($exercise['image'])) : '' ?>"<?= (string)$exerciseId === $field('exerciseId') ? ' selected' : '' ?>><?= h($exercise['name'] . ' · ' . $exercise['muscleGroup']) ?></option>
            <?php endforeach; ?></select>
        <?php endif; ?>
        <img class="program-editor__preview" data-plan-preview width="76" height="60" alt=""<?= empty($selected['image']) ? ' hidden' : ' src="' . h($this->Url->image($selected['image'])) . '"' ?>>
    </label>
    <?php if ($fixed): ?>
        <?php if ($field('day') !== ''): ?><div><span>Día</span><p><?= h(\App\Service\TrainingSchedule::DAYS[(int)$field('day')] ?? '') ?></p><input type="hidden" name="<?= h($prefix) ?>[day]" value="<?= h($field('day')) ?>"></div><?php endif; ?>
    <?php else: ?>
        <label><span>Día</span><select name="<?= h($prefix) ?>[day]"><option value="">Sin día fijo</option>
        <?php foreach (\App\Service\TrainingSchedule::DAYS as $day => $label): ?><option value="<?= $day ?>"<?= (string)$day === $field('day') ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
        </select></label>
    <?php endif; ?>
    <label><span>Series</span><input type="number" min="1" max="50" name="<?= h($prefix) ?>[sets]" value="<?= h($field('sets')) ?>"<?= $fixed ? ' readonly' : '' ?>></label>
    <label><span>Reps por serie</span><input type="number" min="1" max="50" name="<?= h($prefix) ?>[reps]" value="<?= h($field('reps')) ?>"<?= $fixed ? ' readonly' : '' ?>></label>
    <label><span>Peso (kg)</span><input type="number" step="0.01" min="0" max="9999.99" inputmode="decimal" name="<?= h($prefix) ?>[weight]" value="<?= h($field('weight')) ?>"></label>
    <?php if (!$fixed): ?><label class="program-editor__remove"><input type="checkbox" name="<?= h($prefix) ?>[remove]" value="1"<?= $field('remove') === '1' ? ' checked' : '' ?>> Retirar del plan</label><?php endif; ?>
</fieldset>
