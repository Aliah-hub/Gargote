<?php

declare(strict_types=1);

use app\controllers\AuthController;
use app\controllers\DashboardController;
use app\middlewares\AuthMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router) use ($app): void {

	// Accueil : redirige selon l'état de connexion
	$router->get('/', [AuthController::class, 'home']);

	// Authentification (Visiteur)
	$router->get('/login', [AuthController::class, 'showLogin']);
	$router->post('/login', [AuthController::class, 'login']);
	$router->get('/register', [AuthController::class, 'showRegister']);
	$router->post('/register', [AuthController::class, 'register']);
	$router->post('/logout', [AuthController::class, 'logout']);

	// Espace connecté (protégé par AuthMiddleware)
	$router->group('', function (Router $router): void {
		$router->get('/dashboard', [DashboardController::class, 'index']);
	}, [AuthMiddleware::class]);

}, [SecurityHeadersMiddleware::class]);

