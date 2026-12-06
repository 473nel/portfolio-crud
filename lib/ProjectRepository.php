<?php
declare(strict_types=1);

final class ProjectRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return array<int, array<string, mixed>> */
    public function all(string $query = ''): array
    {
        if ($query === '') {
            $sql = 'SELECT id, title, summary, url, created_at, updated_at
                    FROM projects ORDER BY created_at DESC, id DESC';
            return $this->pdo->query($sql)->fetchAll();
        }

        $sql = 'SELECT id, title, summary, url, created_at, updated_at
                FROM projects
                WHERE title LIKE :title_term OR summary LIKE :summary_term
                ORDER BY created_at DESC, id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':title_term'   => '%' . $query . '%',
            ':summary_term' => '%' . $query . '%',
        ]);

        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, summary, url, created_at, updated_at FROM projects WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO projects (title, summary, url) VALUES (:title, :summary, :url)'
        );
        $stmt->execute([
            ':title'   => $data['title'],
            ':summary' => $data['summary'],
            ':url'     => $data['url'] === '' ? null : $data['url'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE projects SET title = :title, summary = :summary, url = :url WHERE id = :id'
        );
        $stmt->execute([
            ':title'   => $data['title'],
            ':summary' => $data['summary'],
            ':url'     => $data['url'] === '' ? null : $data['url'],
            ':id'      => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM projects WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
    }

    /** @return list<string> */
    public function validate(array $input): array
    {
        $errors = [];

        if ($input['title'] === '') {
            $errors[] = 'Title is required.';
        } elseif (mb_strlen($input['title']) > 120) {
            $errors[] = 'Title must be 120 characters or fewer.';
        }

        if ($input['summary'] === '') {
            $errors[] = 'Summary is required.';
        } elseif (mb_strlen($input['summary']) > 400) {
            $errors[] = 'Summary must be 400 characters or fewer.';
        }

        if ($input['url'] !== '' && normalise_url($input['url']) === '') {
            $errors[] = 'Link must be a valid http or https address.';
        }

        return $errors;
    }
}
