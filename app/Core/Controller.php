<?php
namespace SiAkad\Core;
abstract class Controller
{
    protected function view(string $view, array $data = []): void { \render($view, $data); }
    protected function requireLogin(): void { Auth::requireLogin(); }
    protected function requireRole(array $roles): void { Auth::requireRole($roles); }
    protected function post(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); } \verify_csrf(); }
}
