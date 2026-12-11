<?php

declare(strict_types=1);

use app\controllers\AdminController;
use app\controllers\AuthController;
use app\controllers\CatalogController;
use app\controllers\CustomerController;
use app\controllers\DashboardController;
use app\controllers\OrderController;
use app\controllers\ProfileController;
use app\controllers\TrashController;
use app\middlewares\AuthMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

$router->group('', function (Router $router): void {

	$router->get('/', [AuthController::class, 'home']);

	$router->get('/login', [AuthController::class, 'showLogin']);
	$router->post('/login', [AuthController::class, 'login']);
	$router->get('/register', [AuthController::class, 'showRegister']);
	$router->post('/register', [AuthController::class, 'register']);
	$router->get('/verify-email', [AuthController::class, 'verifyEmail']);
	$router->post('/verify-email/resend', [AuthController::class, 'resendVerification']);
	$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
	$router->post('/forgot-password', [AuthController::class, 'forgotPassword']);
	$router->get('/reset-password', [AuthController::class, 'showResetPassword']);
	$router->post('/reset-password', [AuthController::class, 'resetPassword']);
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
		$router->post('/profile/preferences', [ProfileController::class, 'enregistrerPreferences']);
		$router->post('/profile/password', [ProfileController::class, 'updatePassword']);
		$router->post('/profile/email/resend', [ProfileController::class, 'resendEmailVerification']);

		$router->get('/admin/users', [AdminController::class, 'users']);
		$router->post('/admin/users/@id/role', [AdminController::class, 'updateUserRole']);
		$router->get('/admin/journal', [AdminController::class, 'logs']);
		$router->get('/admin/logs', [AdminController::class, 'logs']);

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
		$router->get('/admin/journal', [AdminController::class, 'logs']);
		$router->get('/admin/logs', [AdminController::class, 'logs']);

		$router->get('/categories', [CatalogController::class, 'categories']);
		$router->get('/categories/new', [CatalogController::class, 'categoryForm']);
		$router->post('/categories/new', [CatalogController::class, 'saveCategory']);
		$router->post('/categories', [CatalogController::class, 'saveCategory']);
		$router->get('/categories/@id/edit', [CatalogController::class, 'categoryForm']);
		$router->post('/categories/@id/edit', [CatalogController::class, 'saveCategory']);
		$router->post('/categories/@id', [CatalogController::class, 'saveCategory']);
		$router->post('/categories/@id/delete', [CatalogController::class, 'deleteCategory']);

		$router->get('/products', [CatalogController::class, 'products']);
		$router->get('/products/new', [CatalogController::class, 'productForm']);
		$router->post('/products/new', [CatalogController::class, 'saveProduct']);
		$router->post('/products', [CatalogController::class, 'saveProduct']);
		$router->get('/products/@id', [CatalogController::class, 'showProduct']);
		$router->get('/products/@id/edit', [CatalogController::class, 'productForm']);
		$router->post('/products/@id/edit', [CatalogController::class, 'saveProduct']);
		$router->post('/products/@id', [CatalogController::class, 'saveProduct']);
		$router->post('/products/@id/delete', [CatalogController::class, 'deleteProduct']);

		$router->get('/orders', [OrderController::class, 'index']);
		$router->get('/orders/new', [OrderController::class, 'form']);
		$router->post('/orders/new', [OrderController::class, 'save']);
		$router->post('/orders', [OrderController::class, 'save']);
		$router->get('/orders/@id', [OrderController::class, 'show']);
		$router->get('/orders/@id/edit', [OrderController::class, 'form']);
		$router->post('/orders/@id/edit', [OrderController::class, 'save']);
		$router->post('/orders/@id', [OrderController::class, 'save']);
		$router->post('/orders/@id/status', [OrderController::class, 'updateStatus']);
		$router->post('/orders/@id/cancel', [OrderController::class, 'cancel']);
		$router->post('/orders/@id/delete', [OrderController::class, 'delete']);

		$router->get('/trash', [TrashController::class, 'index']);
		$router->post('/trash/@type/@id/restore', [TrashController::class, 'restore']);
		$router->post('/trash/@type/@id/force-delete', [TrashController::class, 'forceDelete']);
	}, [AuthMiddleware::class]);

}, [SecurityHeadersMiddleware::class]);
