<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Connection;

final class AccountPhotos
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function read(int $userId): ?string
    {
        $row = $this->db->execute(
            'SELECT content FROM account_avatar_photos WHERE userId = ?',
            [$userId],
        )->fetch('assoc');
        $data = $row['content'] ?? null;
        if (is_resource($data)) {
            $data = stream_get_contents($data);
        }

        return is_string($data) && $data !== '' ? $data : null;
    }

    public function replace(int $userId, ?string $png): void
    {
        $version = $png === null ? null : bin2hex(random_bytes(16));
        $this->db->transactional(function () use ($userId, $png, $version): void {
            // Las escrituras de la misma cuenta toman primero el bloqueo de su fila.
            $this->db->update('users', ['avatarPhotoVersion' => $version], ['id' => $userId]);
            $this->db->delete('account_avatar_photos', ['userId' => $userId]);
            if ($png !== null) {
                $this->db->insert('account_avatar_photos', ['userId' => $userId, 'content' => $png], ['content' => 'binary']);
            }
        });
    }
}
