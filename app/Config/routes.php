<?php
use App\Core\Router;
use App\Controllers\{HomeController, VideoController, AuthController, ProfileController, SearchController, FavoriteController, CommentController};
use App\ControllersAdmin\{DashboardController, UsersController, VideosController, CommentsController};
use App\ControllersApi\{ApiAuthController, ApiVideoController, ApiProgressController};

$router->get('/', [HomeController::class, 'index']);
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'registerForm']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/logout', [AuthController::class, 'logout']);

$router->get('/search', [SearchController::class, 'index']);
$router->get('/video/{slug}', [VideoController::class, 'show']);
$router->post('/video/{id}/favorite', [FavoriteController::class, 'add']);
$router->post('/video/{id}/unfavorite', [FavoriteController::class, 'remove']);
$router->post('/video/{id}/comments', [CommentController::class, 'create']);

$router->get('/profile', [ProfileController::class, 'index']);

// Admin
$router->get('/admin', [DashboardController::class, 'index']);
$router->get('/admin/users', [UsersController::class, 'index']);
$router->get('/admin/videos', [VideosController::class, 'index']);
$router->get('/admin/comments', [CommentsController::class, 'index']);

// API
$router->post('/api/v1/auth/login', [ApiAuthController::class, 'login']);
$router->post('/api/v1/auth/register', [ApiAuthController::class, 'register']);
$router->post('/api/v1/progress/heartbeat', [ApiProgressController::class, 'heartbeat']);
$router->get('/api/v1/videos', [ApiVideoController::class, 'list']);
