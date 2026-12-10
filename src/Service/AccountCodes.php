<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Driver\Mysql;
use Cake\Utility\Security;

final class AccountCodes
{
    public function __construct(private readonly TrainingStore $store)
    {
    }

    public function issue(int $userId, string $email, string $purpose): ?string
    {
        return $this->store->db->transactional(function () use ($userId, $email, $purpose): ?string {
            $user = $this->lockUser($userId);
            if (!$user || $user['email'] !== $email) {
                return null;
            }
            $now = time();
            $existing = $this->row($userId, $purpose);
            if ($existing && $now - (int)$existing['issuedAt'] < 60) {
                return null;
            }
            $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $selector = bin2hex(random_bytes(16));
            $expiresAt = $now + 600;
            $key = ['userId' => $userId, 'purpose' => $purpose];
            $fields = ['selector' => $selector, 'digest' => $this->digest($selector, $code), 'issuedAt' => $now, 'expiresAt' => $expiresAt, 'attempts' => 0];
            if ($existing) {
                $this->store->db->update('account_email_codes', $fields, $key);
            } else {
                $this->store->db->insert('account_email_codes', $fields + $key);
            }
            AccountMail::send($email, $purpose, $code, $expiresAt);

            return $selector;
        });
    }

    public function apply(int $userId, string $email, string $purpose, string $selector, string $code, array $fields): bool
    {
        return $this->store->db->transactional(function () use ($userId, $email, $purpose, $selector, $code, $fields): int {
            $user = $this->lockUser($userId);
            $row = $this->row($userId, $purpose);
            if (!$user || $user['email'] !== $email || !$row || !hash_equals($row['selector'], $selector)
                || (int)$row['expiresAt'] <= time() || (int)$row['attempts'] >= 5) {
                return 0;
            }
            $key = ['userId' => $userId, 'purpose' => $purpose];
            if (!hash_equals($row['digest'], $this->digest($selector, $code))) {
                $this->store->db->update('account_email_codes', ['attempts' => (int)$row['attempts'] + 1], $key);

                return 0;
            }
            if (isset($fields['password'])) {
                $fields['credentialVersion'] = (int)$user['credentialVersion'] + 1;
                $this->store->db->delete('account_email_codes', ['userId' => $userId]);
            } else {
                $this->store->db->delete('account_email_codes', $key);
            }
            $this->store->db->update('users', $fields, ['id' => $userId]);

            return 1;
        }) === 1;
    }

    private function lockUser(int $id): ?array
    {
        $lock = $this->store->db->getDriver() instanceof Mysql ? ' FOR UPDATE' : '';

        return $this->store->one('SELECT email, credentialVersion FROM users WHERE id = ?' . $lock, [$id]);
    }

    private function row(int $userId, string $purpose): ?array
    {
        return $this->store->one('SELECT * FROM account_email_codes WHERE userId = ? AND purpose = ?', [$userId, $purpose]);
    }

    private function digest(string $selector, string $code): string
    {
        return hash_hmac('sha256', $selector . ':' . $code, Security::getSalt());
    }
}
