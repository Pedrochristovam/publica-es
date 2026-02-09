<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/validation.php';

ensure_session();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawPath = $_SERVER['PATH_INFO'] ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = str_replace('/api.php', '', $rawPath ?? '/');
$segments = array_values(array_filter(explode('/', trim($path, '/'))));
$user = current_user();
$pdo = db();

// Basic routing
if (($segments[0] ?? '') === 'auth') {
    handle_auth($method, array_slice($segments, 1), $pdo);
}

if (($segments[0] ?? '') === 'posts') {
    handle_posts($method, array_slice($segments, 1), $pdo, $user);
}

json_response(['error' => 'Rota não encontrada'], 404);

// --- Auth handlers --------------------------------------------------------
function handle_auth(string $method, array $segments, PDO $pdo): void
{
    if ($method === 'POST' && ($segments[0] ?? '') === 'register') {
        $data = parse_json_body();
        $fullName = trim($data['full_name'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';

        if ($fullName === '' || $email === '' || $password === '') {
            json_response(['error' => 'Nome, email e senha são obrigatórios.'], 422);
        }

        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            json_response(['error' => 'Email já cadastrado.'], 409);
        }

        $hash = hash_password($password);
        $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)')
            ->execute([$fullName, $email, $hash, 'user']);

        $id = (int) $pdo->lastInsertId();
        login_user(['id' => $id, 'email' => $email, 'full_name' => $fullName, 'role' => 'user']);
        json_response(['message' => 'Usuário registrado', 'user' => current_user()]);
    }

    if ($method === 'POST' && ($segments[0] ?? '') === 'login') {
        $data = parse_json_body();
        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';

        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !verify_password($password, $user['password_hash'])) {
            json_response(['error' => 'Credenciais inválidas.'], 401);
        }

        login_user($user);
        json_response(['message' => 'Login realizado', 'user' => current_user()]);
    }

    if ($method === 'POST' && ($segments[0] ?? '') === 'logout') {
        logout_user();
        json_response(['message' => 'Logout realizado']);
    }

    if ($method === 'GET' && ($segments[0] ?? '') === 'me') {
        json_response(['user' => current_user()]);
    }

    json_response(['error' => 'Rota auth inválida'], 404);
}

// --- Posts handlers -------------------------------------------------------
function handle_posts(string $method, array $segments, PDO $pdo, ?array $user): void
{
    $isCollection = count($segments) === 0;
    $id = $isCollection ? null : (int) $segments[0];
    $second = $segments[1] ?? null;

    if ($method === 'GET' && $isCollection) {
        list_posts($pdo, $user);
    }

    if ($method === 'POST' && $isCollection) {
        require_auth_or_fail($user);
        create_post($pdo, $user);
    }

    if ($id && $method === 'PUT') {
        require_auth_or_fail($user);
        update_post($pdo, $user, $id);
    }

    if ($id && $method === 'DELETE') {
        require_auth_or_fail($user);
        delete_post($pdo, $user, $id);
    }

    if ($id && $method === 'POST' && $second === 'like') {
        require_auth_or_fail($user);
        toggle_like($pdo, $user, $id);
    }

    if ($id && $second === 'comments') {
        if ($method === 'GET') {
            list_comments($pdo, $id);
        } elseif ($method === 'POST') {
            require_auth_or_fail($user);
            create_comment($pdo, $user, $id);
        }
    }

    json_response(['error' => 'Rota posts inválida'], 404);
}

function require_auth_or_fail(?array $user): void
{
    if (!$user) {
        json_response(['error' => 'Autenticação necessária.'], 401);
    }
}

function map_post_row(PDO $pdo, array $row, ?array $user): array
{
    $likesStmt = $pdo->prepare(
        'SELECT u.email FROM post_likes pl JOIN users u ON u.id = pl.user_id WHERE pl.post_id = ?'
    );
    $likesStmt->execute([$row['id']]);
    $likes = $likesStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    $row['likes'] = $likes;
    $row['liked_by_me'] = $user ? in_array($user['email'], $likes, true) : false;
    $row['likes_count'] = count($likes);

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM comments WHERE post_id = ?');
    $countStmt->execute([$row['id']]);
    $row['comments_count'] = (int) $countStmt->fetchColumn();

    return $row;
}

function list_posts(PDO $pdo, ?array $user): void
{
    $search = trim($_GET['q'] ?? '');
    $category = $_GET['category'] ?? '';
    $tab = $_GET['tab'] ?? 'feed'; // feed | quick

    $where = [];
    $params = [];

    if ($search !== '') {
        $where[] = '(p.title LIKE ? OR p.description LIKE ?)';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }

    if ($category !== '' && strtolower($category) !== 'todos') {
        $where[] = 'p.category = ?';
        $params[] = $category;
    }

    if ($tab === 'quick') {
        $where[] = 'p.post_type = ?';
        $params[] = 'quick_solution';
    }

    $sql = 'SELECT p.* FROM posts p';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY CASE WHEN p.is_urgent = 1 THEN 0 ELSE 1 END, p.created_date DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $posts = array_map(fn ($row) => map_post_row($pdo, $row, $user), $rows);
    json_response(['data' => $posts]);
}

function create_post(PDO $pdo, array $user): void
{
    $data = parse_json_body();
    $errors = validate_post_input($data, false);
    if ($errors) {
        json_response(['errors' => $errors], 422);
    }

    $data = normalize_post_flags($data);

    $stmt = $pdo->prepare(
        'INSERT INTO posts (post_type, title, description, sector, process_status, image_url, link, category, assigned_professional, is_urgent, is_pinned, author_name, author_email, user_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $data['post_type'],
        $data['title'],
        $data['description'],
        $data['sector'] ?? null,
        $data['process_status'] ?? null,
        $data['image_url'] ?? null,
        $data['link'] ?? null,
        $data['category'],
        $data['assigned_professional'] ?? null,
        $data['is_urgent'],
        $data['is_pinned'],
        $user['full_name'],
        $user['email'],
        $user['id'],
    ]);

    $id = (int) $pdo->lastInsertId();
    $row = $pdo->query('SELECT * FROM posts WHERE id = ' . $id)->fetch();
    json_response(['message' => 'Post criado', 'data' => map_post_row($pdo, $row, $user)], 201);
}

function update_post(PDO $pdo, array $user, int $id): void
{
    $stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        json_response(['error' => 'Post não encontrado'], 404);
    }
    if (!user_can_delete_post($existing, $user)) {
        json_response(['error' => 'Sem permissão para editar'], 403);
    }

    $data = parse_json_body();
    $errors = validate_post_input($data, true);
    if ($errors) {
        json_response(['errors' => $errors], 422);
    }
    $data = normalize_post_flags($data);

    $stmt = $pdo->prepare(
        'UPDATE posts SET post_type=?, title=?, description=?, sector=?, process_status=?, image_url=?, link=?, category=?, assigned_professional=?, is_urgent=?, is_pinned=? WHERE id=?'
    );
    $stmt->execute([
        $data['post_type'],
        $data['title'],
        $data['description'],
        $data['sector'] ?? null,
        $data['process_status'] ?? null,
        $data['image_url'] ?? null,
        $data['link'] ?? null,
        $data['category'],
        $data['assigned_professional'] ?? null,
        $data['is_urgent'],
        $data['is_pinned'],
        $id,
    ]);

    $row = $pdo->query('SELECT * FROM posts WHERE id = ' . $id)->fetch();
    json_response(['message' => 'Post atualizado', 'data' => map_post_row($pdo, $row, $user)]);
}

function delete_post(PDO $pdo, array $user, int $id): void
{
    $stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        json_response(['error' => 'Post não encontrado'], 404);
    }
    if (!user_can_delete_post($existing, $user)) {
        json_response(['error' => 'Sem permissão para deletar'], 403);
    }

    $pdo->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
    json_response(['message' => 'Post deletado']);
}

function toggle_like(PDO $pdo, array $user, int $id): void
{
    $stmt = $pdo->prepare('SELECT id FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        json_response(['error' => 'Post não encontrado'], 404);
    }

    $check = $pdo->prepare('SELECT 1 FROM post_likes WHERE post_id = ? AND user_id = ?');
    $check->execute([$id, $user['id']]);
    if ($check->fetch()) {
        $pdo->prepare('DELETE FROM post_likes WHERE post_id = ? AND user_id = ?')->execute([$id, $user['id']]);
        $status = 'unliked';
    } else {
        $pdo->prepare('INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)')->execute([$id, $user['id']]);
        $status = 'liked';
    }

    $row = $pdo->query('SELECT * FROM posts WHERE id = ' . $id)->fetch();
    json_response(['message' => 'Like atualizado', 'status' => $status, 'data' => map_post_row($pdo, $row, $user)]);
}

// --- Comments -------------------------------------------------------------
function list_comments(PDO $pdo, int $postId): void
{
    $stmt = $pdo->prepare('SELECT * FROM comments WHERE post_id = ? ORDER BY created_date ASC');
    $stmt->execute([$postId]);
    json_response(['data' => $stmt->fetchAll()]);
}

function create_comment(PDO $pdo, array $user, int $postId): void
{
    $stmt = $pdo->prepare('SELECT id FROM posts WHERE id = ?');
    $stmt->execute([$postId]);
    if (!$stmt->fetch()) {
        json_response(['error' => 'Post não encontrado'], 404);
    }

    $data = parse_json_body();
    $errors = validate_comment_input($data);
    if ($errors) {
        json_response(['errors' => $errors], 422);
    }

    $pdo->prepare(
        'INSERT INTO comments (post_id, content, author_name, author_email, user_id) VALUES (?, ?, ?, ?, ?)'
    )->execute([
        $postId,
        $data['content'],
        $user['full_name'],
        $user['email'],
        $user['id'],
    ]);

    json_response(['message' => 'Comentário adicionado']);
}
