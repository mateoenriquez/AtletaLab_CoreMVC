<?php
declare(strict_types=1);

$initial = mb_strtoupper(mb_substr(trim((string)$currentUser->firstName), 0, 1));
$photoVersion = $currentUser->get('avatarPhotoVersion');
?>
<span class="profile-avatar<?= empty($preview) ? '' : ' profile-avatar--preview' ?>" aria-hidden="true">
    <span class="profile-avatar__initial"><?= h($initial) ?></span>
    <?php if ($photoVersion !== null): ?>
        <img class="profile-avatar__image" src="<?= h($this->Url->build([
            'controller' => 'Account', 'action' => 'photo', '?' => ['v' => $photoVersion],
        ])) ?>" alt="" width="256" height="256">
    <?php endif; ?>
</span>
