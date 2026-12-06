<?php
declare(strict_types=1);

final class MessageRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        return $this->pdo->query(
            'SELECT id, name, email, body, is_read, created_at
             FROM messages ORDER BY created_at DESC, id DESC'
        )->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, email, body, is_read, created_at FROM messages WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO messages (name, email, body) VALUES (:name, :email, :body)'
        );
        $stmt->execute([
            ':name'  => $data['name'],
            ':email' => $data['email'],
            ':body'  => $data['body'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function markRead(int $id, bool $read): bool
    {
        $stmt = $this->pdo->prepare('UPDATE messages SET is_read = :read WHERE id = :id');
        $stmt->execute([':read' => $read ? 1 : 0, ':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM messages WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function unreadCount(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
    }

    /** @return list<string> */
    public function validate(array $input): array
    {
        $errors = [];

        if ($input['name'] === '') {
            $errors[] = 'Name is required.';
        } elseif (mb_strlen($input['name']) > 80) {
            $errors[] = 'Name must be 80 characters or fewer.';
        }

        if (!is_valid_email($input['email'])) {
            $errors[] = 'A valid email address is required.';
        }

        if ($input['body'] === '') {
            $errors[] = 'Message is required.';
        } elseif (mb_strlen($input['body']) < 10) {
            $errors[] = 'Message must be at least 10 characters.';
        } elseif (mb_strlen($input['body']) > 1000) {
            $errors[] = 'Message must be 1000 characters or fewer.';
        }

        return $errors;
    }
}
