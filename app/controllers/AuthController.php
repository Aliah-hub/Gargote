<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLog;
use app\models\User;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\Validator;
use flight\Engine;

class AuthController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function home(): void
	{
		if (!empty($_SESSION['user_id'])) {
			$this->app->redirect('/dashboard');
			return;
		}

		$this->app->redirect('/login');
	}

	public function showLogin(): void
	{
		if (!empty($_SESSION['user_id'])) {
			$this->app->redirect('/dashboard');
			return;
		}

		$this->app->render('auth/login', [
			'title' => 'Connexion — Gargote',
			'csrfToken' => Csrf::token(),
			'error' => Flash::get('error'),
			'success' => Flash::get('success'),
			'oldEmail' => Flash::old('email'),
		]);
		Flash::clearOld();
	}

	public function login(): void
	{
		$request = $this->app->request();
		$token = $request->data['csrf_token'] ?? null;

		if (!Csrf::verify($token)) {
			Flash::set('error', 'Session expirée. Veuillez réessayer.');
			$this->app->redirect('/login');
			return;
		}

		$email = strtolower(Validator::clean($request->data['email'] ?? ''));
		$password = (string) ($request->data['password'] ?? '');

		if (!Validator::email($email) || $password === '') {
			Flash::setOld(['email' => $email]);
			Flash::set('error', 'Email ou mot de passe incorrect.');
			$this->app->redirect('/login');
			return;
		}

		$userModel = new User($this->app->db());
		$user = $userModel->findByEmail($email);

		if ($user === null || (int) $user['is_active'] !== 1 || !password_verify($password, $user['password_hash'])) {
			Flash::setOld(['email' => $email]);
			Flash::set('error', 'Email ou mot de passe incorrect.');
			$this->app->redirect('/login');
			return;
		}

		session_regenerate_id(true);
		$_SESSION['user_id'] = (int) $user['id'];
		$_SESSION['user_name'] = $user['full_name'];
		$_SESSION['user_role'] = $user['role'];

		(new AuditLog($this->app->db()))->log(
			(int) $user['id'],
			'LOGIN_SUCCESS',
			'user',
			(int) $user['id'],
			'Connexion réussie',
			$_SERVER['REMOTE_ADDR'] ?? null
		);

		Flash::set('success', 'Bienvenue, ' . $user['full_name'] . ' !');
		$this->app->redirect('/dashboard');
	}

	public function showRegister(): void
	{
		if (!empty($_SESSION['user_id'])) {
			$this->app->redirect('/dashboard');
			return;
		}

		$this->app->render('auth/register', [
			'title' => 'Inscription — Gargote',
			'csrfToken' => Csrf::token(),
			'error' => Flash::get('error'),
			'oldFullName' => Flash::old('full_name'),
			'oldEmail' => Flash::old('email'),
		]);
		Flash::clearOld();
	}

	public function register(): void
	{
		$request = $this->app->request();
		$token = $request->data['csrf_token'] ?? null;

		if (!Csrf::verify($token)) {
			Flash::set('error', 'Session expirée. Veuillez réessayer.');
			$this->app->redirect('/register');
			return;
		}

		$fullName = Validator::clean($request->data['full_name'] ?? '');
		$email = strtolower(Validator::clean($request->data['email'] ?? ''));
		$password = (string) ($request->data['password'] ?? '');
		$passwordConfirm = (string) ($request->data['password_confirm'] ?? '');

		Flash::setOld([
			'full_name' => $fullName,
			'email' => $email,
		]);

		if (!Validator::minLength($fullName, 2)) {
			Flash::set('error', 'Le nom complet doit contenir au moins 2 caractères.');
			$this->app->redirect('/register');
			return;
		}

		if (!Validator::email($email)) {
			Flash::set('error', 'Veuillez saisir une adresse e-mail valide.');
			$this->app->redirect('/register');
			return;
		}

		if (!Validator::minLength($password, 8)) {
			Flash::set('error', 'Le mot de passe doit contenir au moins 8 caractères.');
			$this->app->redirect('/register');
			return;
		}

		if ($password !== $passwordConfirm) {
			Flash::set('error', 'Les deux mots de passe ne correspondent pas.');
			$this->app->redirect('/register');
			return;
		}

		$userModel = new User($this->app->db());
		if ($userModel->emailExists($email)) {
			Flash::set('error', 'Cette adresse e-mail est déjà utilisée.');
			$this->app->redirect('/register');
			return;
		}

		$newUserId = $userModel->create($fullName, $email, $password);
		(new AuditLog($this->app->db()))->log(
			$newUserId,
			'USER_REGISTER',
			'user',
			$newUserId,
			'Inscription compte : ' . $email,
			$_SERVER['REMOTE_ADDR'] ?? null
		);
		Flash::clearOld();
		Flash::set('success', 'Compte créé avec succès ! Vous pouvez maintenant vous connecter.');
		$this->app->redirect('/login');
	}

	public function logout(): void
	{
		$request = $this->app->request();
		$token = $request->data['csrf_token'] ?? null;

		if (!Csrf::verify($token)) {
			$this->app->redirect('/dashboard');
			return;
		}

		$userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
		(new AuditLog($this->app->db()))->log(
			$userId,
			'LOGOUT',
			'user',
			$userId,
			'Déconnexion',
			$_SERVER['REMOTE_ADDR'] ?? null
		);

		$_SESSION = [];
		if (ini_get('session.use_cookies')) {
			$params = session_get_cookie_params();
			setcookie(
				session_name(),
				'',
				time() - 42000,
				$params['path'],
				$params['domain'],
				$params['secure'],
				$params['httponly']
			);
		}
		session_destroy();

		session_start();
		Flash::set('success', 'Vous êtes déconnecté.');
		$this->app->redirect('/login');
	}
}

