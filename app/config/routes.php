<?php

declare(strict_types=1);

use app\controllers\AdminController;
use app\controllers\AuthController;
use app\controllers\CustomerController;
use app\controllers\DashboardController;
use app\controllers\ProfileController;
use app\middlewares\AuthMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router): void {

	$router->get('/', [AuthController::class, 'home']);

	$router->get('/login', [AuthController::class, 'showLogin']);
	$router->post('/login', [AuthController::class, 'login']);
	$router->get('/register', [AuthController::class, 'showRegister']);
	$router->post('/register', [AuthController::class, 'register']);
	$router->post('/logout', [AuthController::class, 'logout']);

	$router->group('', function (Router $router): void {
		$router->get('/dashboard', [DashboardController::class, 'index']);

		$router->get('/clients', [CustomerController::class, 'index']);
		$router->get('/clients/create', [CustomerController::class, 'showCreate']);
		$router->post('/clients/create', [CustomerController::class, 'store']);
		$router->get('/clients/@id', [CustomerController::class, 'show']);
		$router->get('/clients/@id/edit', [CustomerController::class, 'showEdit']);
		$router->post('/clients/@id/edit', [CustomerController::class, 'update']);
		$router->post('/clients/@id/delete', [CustomerController::class, 'delete']);

		$router->get('/profile', [ProfileController::class, 'index']);
		$router->post('/profile', [ProfileController::class, 'updateProfile']);
		$router->post('/profile/password', [ProfileController::class, 'updatePassword']);

		$router->get('/admin/users', [AdminController::class, 'users']);
		$router->post('/admin/users/@id/role', [AdminController::class, 'updateUserRole']);
		$router->get('/admin/logs', [AdminController::class, 'logs']);
	}, [AuthMiddleware::class]);

}, [SecurityHeadersMiddleware::class]);
