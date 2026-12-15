<?php

use app\controllers\AdminUserController;
use app\controllers\AuthController;
use app\controllers\CategoryController;
use app\controllers\CustomerController;
use app\controllers\DashboardController;
use app\controllers\JournalController;
use app\controllers\OrderController;
use app\controllers\ProductController;
use app\controllers\ProfileController;
use app\controllers\TrashController;
use app\middlewares\AuthMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router) use ($app) {

    $router->get('/', function () {
        if (is_logged_in()) {
            Flight::redirect(is_manager() ? '/admin/dashboard' : '/admin/orders');
        } else {
            Flight::redirect('/login');
        }
        exit;
    });

    // Authentification
    $router->get('/login', [AuthController::class, 'loginForm']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/register', [AuthController::class, 'registerForm']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->post('/logout', [AuthController::class, 'logout']);
    $router->get('/forgot-password', [AuthController::class, 'forgotForm']);
    $router->post('/forgot-password', [AuthController::class, 'forgot']);
    $router->get('/reset-password', [AuthController::class, 'resetForm']);
    $router->post('/reset-password', [AuthController::class, 'reset']);
    $router->get('/verify-email', [AuthController::class, 'verifyEmail']);

    // Pages d'erreur directes
    $router->get('/403', function () use ($app) {
        Flight::response()->status(403);
        page('errors/403');
    });
    $router->get('/404', function () use ($app) {
        Flight::response()->status(404);
        page('errors/404');
    });

    // Espace connecté
    $router->group('/admin', function (Router $router) use ($app) {

        $router->get('/dashboard', [DashboardController::class, 'index']);

        // Clients
        $router->get('/customers', [CustomerController::class, 'index']);
        $router->get('/customers/create', [CustomerController::class, 'create']);
        $router->post('/customers', [CustomerController::class, 'store']);
        $router->get('/customers/@id:[0-9]+', [CustomerController::class, 'show']);
        $router->get('/customers/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
        $router->post('/customers/@id:[0-9]+', [CustomerController::class, 'update']);
        $router->get('/customers/@id:[0-9]+/delete', [CustomerController::class, 'deleteConfirm']);
        $router->post('/customers/@id:[0-9]+/delete', [CustomerController::class, 'delete']);
        $router->post('/customers/@id:[0-9]+/restore', [CustomerController::class, 'restore']);
        $router->get('/customers/@id:[0-9]+/purge', [CustomerController::class, 'purgeConfirm']);
        $router->post('/customers/@id:[0-9]+/purge', [CustomerController::class, 'purge']);

        // Catégories
        $router->get('/categories', [CategoryController::class, 'index']);
        $router->post('/categories', [CategoryController::class, 'store']);
        $router->get('/categories/@id:[0-9]+/edit', [CategoryController::class, 'edit']);
        $router->post('/categories/@id:[0-9]+', [CategoryController::class, 'update']);
        $router->get('/categories/@id:[0-9]+/delete', [CategoryController::class, 'deleteConfirm']);
        $router->post('/categories/@id:[0-9]+/delete', [CategoryController::class, 'delete']);
        $router->post('/categories/@id:[0-9]+/restore', [CategoryController::class, 'restore']);
        $router->get('/categories/@id:[0-9]+/purge', [CategoryController::class, 'purgeConfirm']);
        $router->post('/categories/@id:[0-9]+/purge', [CategoryController::class, 'purge']);

        // Produits
        $router->get('/products', [ProductController::class, 'index']);
        $router->get('/products/create', [ProductController::class, 'create']);
        $router->post('/products', [ProductController::class, 'store']);
        $router->get('/products/@id:[0-9]+', [ProductController::class, 'show']);
        $router->get('/products/@id:[0-9]+/edit', [ProductController::class, 'edit']);
        $router->post('/products/@id:[0-9]+', [ProductController::class, 'update']);
        $router->get('/products/@id:[0-9]+/delete', [ProductController::class, 'deleteConfirm']);
        $router->post('/products/@id:[0-9]+/delete', [ProductController::class, 'delete']);
        $router->post('/products/@id:[0-9]+/restore', [ProductController::class, 'restore']);
        $router->get('/products/@id:[0-9]+/purge', [ProductController::class, 'purgeConfirm']);
        $router->post('/products/@id:[0-9]+/purge', [ProductController::class, 'purge']);

        // Commandes
        $router->get('/orders', [OrderController::class, 'index']);
        $router->get('/orders/create', [OrderController::class, 'create']);
        $router->post('/orders', [OrderController::class, 'store']);
        $router->get('/orders/@id:[0-9]+', [OrderController::class, 'show']);
        $router->get('/orders/@id:[0-9]+/edit', [OrderController::class, 'edit']);
        $router->post('/orders/@id:[0-9]+', [OrderController::class, 'update']);
        $router->post('/orders/@id:[0-9]+/status', [OrderController::class, 'status']);
        $router->get('/orders/@id:[0-9]+/cancel', [OrderController::class, 'cancelConfirm']);
        $router->post('/orders/@id:[0-9]+/cancel', [OrderController::class, 'cancel']);

        $router->get('/verification-email', [AuthController::class, 'verifyNotice']);
        $router->post('/verification-email/resend', [AuthController::class, 'resendVerification']);

        // Profil
        $router->get('/profile', [ProfileController::class, 'index']);
        $router->post('/profile', [ProfileController::class, 'update']);
        $router->post('/profile/password', [ProfileController::class, 'password']);
        $router->post('/profile/preferences', [ProfileController::class, 'preferences']);

        $router->get('/journal', [JournalController::class, 'index']);
        $router->get('/corbeille', [TrashController::class, 'index']);

        // Comptes (administrateur)
        $router->get('/users', [AdminUserController::class, 'index']);
        $router->get('/users/create', [AdminUserController::class, 'create']);
        $router->post('/users', [AdminUserController::class, 'store']);
        $router->post('/users/@id:[0-9]+/role', [AdminUserController::class, 'updateRole']);

    }, [AuthMiddleware::class]);

}, [SecurityHeadersMiddleware::class]);

// Routes REST séparées des pages HTML.
require __DIR__ . '/../api/routes.php';

// Page introuvable : les URL d'API reçoivent toujours une réponse JSON.
$app->map('notFound', function () {
    $path = parse_url(Flight::request()->url, PHP_URL_PATH) ?: '/';
    if (str_starts_with($path, '/api/v2')) {
        \app\api\Reponse::erreurV2('NOT_FOUND', 'Route API introuvable.', [], 404);
        return;
    }
    if (str_starts_with($path, '/api')) {
        \app\api\Reponse::erreur('Route API introuvable.', 404);
        return;
    }
    render_error_page(404, 'errors/404', [], false);
});

// Une mauvaise méthode sur une route API renvoie aussi du JSON (405).
$app->map('methodNotFound', function ($route) {
    $path = parse_url(Flight::request()->url, PHP_URL_PATH) ?: '/';
    if (str_starts_with($path, '/api')) {
        Flight::response()->header('Allow', implode(', ', $route->methods));
        if (str_starts_with($path, '/api/v2')) {
            \app\api\Reponse::erreurV2('METHOD_NOT_ALLOWED', 'Méthode HTTP non autorisée.', [], 405);
        } else {
            \app\api\Reponse::erreur('Méthode HTTP non autorisée.', 405);
        }
        return;
    }
    Flight::response()->header('Allow', implode(', ', $route->methods));
    Flight::halt(405, 'Method Not Allowed', false);
});

$app->map('error', function (Throwable $exception) {
    error_log('[Gargotte] ' . $exception->getMessage() . "\n" . $exception->getTraceAsString());
    $path = parse_url(Flight::request()->url, PHP_URL_PATH) ?: '/';
    if (str_starts_with($path, '/api/v2')) {
        \app\api\Reponse::erreurV2('INTERNAL_ERROR', 'Une erreur interne est survenue.', [], 500);
        return;
    }
    if (str_starts_with($path, '/api')) {
        \app\api\Reponse::erreur('Une erreur interne est survenue.', 500);
        return;
    }
    try {
        render_error_page(500, 'errors/500', [], false);
    } catch (Throwable $fallback) {
        Flight::halt(500, '<h1>Une erreur est survenue</h1><p>Réessayez plus tard.</p>', false);
    }
});
