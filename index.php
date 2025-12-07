<?php
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

use App\Core\Router;
use App\Config\Config;

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/app/boot.php';

$router = new Router();

// ==================== ADMIN ====================

if (isset($_GET['admin']))
{
    $action = $_GET['action'] ?? '';

    require_once __DIR__.'/app/ControllersAdmin/VideosController.php';
    $vc = new \App\ControllersAdmin\VideosController();

    switch($action){

        case 'upload_video':
            $vc->upload_video(); exit;

        case 'edit_after_upload':
            $vc->edit_after_upload(); exit;

       case 'save':
    $vc->save(); exit;

        case 'edit':
            $vc->edit(); exit;

        case 'update_video':
            $vc->update_video(); exit;

        case 'delete':
            $vc->delete(); exit;
            
            
         // 🔥 добавляем новые действия
    case 'import_csv':
        $vc->import_csv(); exit;

    case 'import_csv_process':
        $vc->import_csv_process(); exit;
    }

    // если не попало — показываем админ-дашборд
    require_once __DIR__ . '/app/ControllersAdmin/DashboardController.php';
    (new \App\ControllersAdmin\DashboardController())->index();
    exit;
}


// ==================== FRONT ====================

require_once __DIR__ . '/app/Config/routes.php';
$router->dispatch();
