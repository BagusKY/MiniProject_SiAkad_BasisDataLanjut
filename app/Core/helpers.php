<?php
use SiAkad\Core\Auth;

function e(mixed $value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function app_config(?string $key = null): mixed {
    static $config = null;
    if ($config === null) $config = require dirname(__DIR__) . '/config/app.php';
    return $key === null ? $config : ($config[$key] ?? null);
}
function base_url(string $path = ''): string {
    $base = rtrim((string)app_config('base_url'), '/');
    if ($base === '') {
        $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base = rtrim($script === '/' ? '' : $script, '/');
    }
    return $base . '/' . ltrim($path, '/');
}
function route_url(string $page, array $params = []): string { return base_url('index.php?' . http_build_query(array_merge(['page' => $page], $params))); }
function redirect(string $page, array $params = []): never { header('Location: ' . route_url($page, $params)); exit; }
function flash(string $type, string $message): void { $_SESSION['_flash'][] = ['type' => $type, 'message' => $message]; }
function take_flashes(): array { $items = $_SESSION['_flash'] ?? []; unset($_SESSION['_flash']); return $items; }
function csrf_token(): string { if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void {
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419); exit('Permintaan kedaluwarsa. Muat ulang halaman lalu coba kembali.');
    }
}
function format_date(?string $date): string { if (!$date) return '–'; $time = strtotime($date); return $time ? date('d/m/Y', $time) : e($date); }
function grade_letter(?float $score): string {
    if ($score === null) return '–';
    if ($score >= 80) return 'A'; if ($score >= 70) return 'B'; if ($score >= 55) return 'C'; if ($score >= 40) return 'D'; return 'E';
}
function grade_status(?float $score): string { return $score === null ? 'Belum dinilai' : ($score >= 55 ? 'Lulus' : 'Tidak lulus'); }
function log_activity(string $action, string $module, string $description, ?array $before = null, ?array $after = null): void {
    try {
        $pdo = \SiAkad\Core\Database::connection();
        $user = Auth::user();
        $stmt = $pdo->prepare('INSERT INTO activity_logs (id_user, action, module, description, before_data, after_data) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$user['id_user'] ?? null, $action, $module, $description, $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null, $after ? json_encode($after, JSON_UNESCAPED_UNICODE) : null]);
    } catch (Throwable $e) { error_log('[SiAkad activity] ' . $e->getMessage()); }
}
function paginate(int $total, int $perPage = 10): array {
    $page = max(1, (int)($_GET['p'] ?? 1)); $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    return ['page' => $page, 'perPage' => $perPage, 'total' => $total, 'pages' => $pages, 'offset' => ($page - 1) * $perPage];
}
function render(string $view, array $data = []): void {
    extract($data, EXTR_SKIP);
    $viewFile = dirname(__DIR__) . '/Views/' . $view . '.php';
    if (!is_file($viewFile)) throw new RuntimeException('View tidak ditemukan: ' . $view);
    require dirname(__DIR__) . '/Views/layouts/app.php';
}
