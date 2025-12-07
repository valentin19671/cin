<?php
namespace App\Core;

function view_path(string $path): string {
  return __DIR__ . '/../Views/' . ltrim($path, '/');
}
