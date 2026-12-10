    <?php
    $exerciseRoute = $this->getRequest()->getParam('controller') === 'Routines'
        ? ['controller' => 'Exercises', 'action' => 'view']
        : ['action' => 'exercise', '?' => isset($athlete) ? ['athlete' => $athlete['id']] : []];
    ?>
    <ol class="routine-detail__list">
        <?php foreach ($items as $item): ?>
        <li>
            <span class="routine-detail__image"><?= $this->element('Training/exercise_image', ['exercise' => $item, 'decorative' => true]) ?></span>
            <div>
                <?= $this->Html->link($item['name'], [...$exerciseRoute, $item['exerciseId']], ['class' => 'routine-detail__exercise']) ?>
                <span><?= (int)$item['sets'] ?> series × <?= (int)$item['reps'] ?> reps · <?= h(number_format($item['weight'] / 100, 2, ',', '.')) ?> kg</span>
            </div>
        </li>
        <?php endforeach; ?>
    </ol>
