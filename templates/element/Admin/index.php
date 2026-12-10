<?php $this->assign('title', $resource['title']); ?>
<div class="page-heading">
    <div><div class="eyebrow">ESPACIO DE ADMINISTRACIÓN</div><h1><?= h($resource['title']) ?></h1><p><?= h($resource['description']) ?></p></div>
    <?php if ($canEdit || isset($createUrl)): ?><?= $this->Html->link('Crear ' . $resource['singular'], $createUrl ?? ['action' => 'add'], ['class' => 'button button-primary']) ?><?php endif; ?>
</div>
<section class="card table-card">
    <div class="table-toolbar"><div><h2>Todos los registros</h2><span class="muted"><?= h($this->Paginator->counter('{{count}} registros en total')) ?></span></div>
        <?php if ($resource['search']): ?>
        <?= $this->Form->create(null, ['type' => 'get', 'novalidate' => true, 'class' => 'search-form', 'url' => ['action' => 'index']]) ?>
            <?php foreach ($fixedIndexFilters ?? [] as $field => $value): ?>
                <?php if (is_string($value)): ?><?= $this->Form->hidden($field, ['value' => $value]) ?><?php endif; ?>
            <?php endforeach; ?>
            <?= $this->Form->control('q', ['type' => 'search', 'label' => false, 'aria-label' => 'Buscar en ' . $resource['title'], 'placeholder' => 'Buscar…', 'value' => $search]) ?>
            <?php foreach ($indexFilters ?? [] as $field => $options): ?>
                <?= $this->Form->control($field, $options + ['empty' => 'Todos', 'value' => $this->request->getQuery($field)]) ?>
            <?php endforeach; ?>
            <?= $this->Form->button('Buscar', ['class' => 'button button-secondary']) ?>
            <?php if ($search !== ''): ?><?= $this->Html->link('Limpiar', ['action' => 'index'], ['class' => 'subtle-link']) ?><?php endif ?>
        <?= $this->Form->end() ?>
        <?php endif ?>
    </div>
    <div class="table-scroll"><table>
        <thead><tr><?php foreach ($resource['index'] as $field): ?><th scope="col"><?php if (in_array($field, $sortable, true) && empty($resource['fields'][$field]['relatedController'])): ?><?= $this->Paginator->sort($field, $this->Admin->label($field, $resource)) ?><?php else: ?><?= h($this->Admin->label($field, $resource)) ?><?php endif ?></th><?php endforeach ?><th scope="col" class="actions-column">Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($records as $record): ?>
            <tr><?php foreach ($resource['index'] as $field): ?><td>
                <?php if ($resourceController === 'Exercises' && $field === 'name'): ?>
                    <?php $exercise = \App\Service\ExerciseCatalog::decorate($record->toArray()); ?>
                    <span class="exercise-table__name">
                        <?php if ($exercise['image']): ?><?= $this->element('Training/exercise_image', ['exercise' => $exercise, 'decorative' => true, 'imageClass' => 'exercise-table__preview']) ?><?php endif; ?>
                        <?= $this->Html->link($record->name, ['action' => 'view', $record->id]) ?>
                    </span>
                <?php else: ?><?= $this->Admin->value($record, $field, $resource) ?><?php endif; ?>
            </td><?php endforeach ?>
                <td><div class="row-actions">
                    <?= $this->Html->link('Ver', ['action' => 'view', $record->id], ['class' => 'action-link']) ?>
                    <?php if ($canEdit): ?><?= $this->Html->link('Editar', ['action' => 'edit', $record->id], ['class' => 'action-link']) ?><?php endif; ?>
                    <?php if ($canDelete && $canEdit): ?>
                    <?= $this->Form->create(null, ['url' => ['action' => 'delete', $record->id, '_method' => 'POST'], 'novalidate' => true, 'class' => 'inline-form', 'data-confirm' => '¿Eliminar este registro? ' . ($resource['deleteWarning'] ?? 'Esta acción no se puede deshacer.')]) ?>
                        <?= $this->Form->button('Eliminar', ['class' => 'action-link danger']) ?>
                    <?= $this->Form->end() ?>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach ?>
        <?php if (count($records) === 0): ?><tr><td colspan="<?= count($resource['index']) + 1 ?>"><div class="empty-state"><strong>No hay registros para mostrar</strong><?php if ($search !== ''): ?><p>Prueba con otro término de búsqueda.</p><?php endif; ?><?php if ($canEdit || isset($createUrl)): ?><?= $this->Html->link('Crear ' . $resource['singular'], $createUrl ?? ['action' => 'add'], ['class' => 'button button-secondary']) ?><?php endif; ?></div></td></tr><?php endif ?>
        </tbody>
    </table></div>
    <div class="table-footer"><span class="muted"><?= h($this->Paginator->counter('Página {{page}} de {{pages}}')) ?></span>
        <nav aria-label="Paginación"><ul class="pagination"><?= $this->Paginator->prev('Anterior') ?><?= $this->Paginator->numbers(['modulus' => 3]) ?><?= $this->Paginator->next('Siguiente') ?></ul></nav>
    </div>
</section>
