<?php
namespace App\Core;
class Controller {
  protected function render(string $view, array $data = []) {
    extract($data);
    include view_path('layouts/main.php');
  }
  protected function renderAdmin(string $view, array $data = []) {
    extract($data);
    include view_path('layouts/admin.php');
  }
  protected function json($data, int $code=200){
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
  }
}
