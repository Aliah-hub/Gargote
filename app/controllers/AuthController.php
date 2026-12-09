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
			(new AuditLog($this->app->db()))->log(
				null,
				'LOGIN_FAILED',
				'user',
				null,
				'Tentative échouée (format e-mail invalide ou mot de passe vide)',
				$_SERVER['REMOTE_ADDR'] ?? null
			);
			Flash::setOld(['email' => $email]);
			Flash::set('error', 'Email ou mot de passe incorrect.');
			$this->app->redirect('/login');
			return;
		}

		$userModel = new User($this->app->db());
		$user = $userModel->findByEmail($email);

		if ($user === null || (int) $user['is_active'] !== 1 || !password_verify($password, $user['password_hash'])) {
			$failedUserId = $user !== null ? (int) $user['id'] : null;
			$reason = $user === null
				? 'Compte inexistant : ' . $email
				: ((int) $user['is_active'] !== 1
					? 'Compte désactivé : ' . $email
					: 'Mot de passe incorrect : ' . $email);
			(new AuditLog($this->app->db()))->log(
				$failedUserId,
				'LOGIN_FAILED',
				'user',
				$failedUserId,
				$reason,
				$_SERVER['REMOTE_ADDR'] ?? null
			);
			Flash::setOld(['email' => $email]);
			Flash::set('error', 'Email ou mot de passe incorrect.');
			$this->app->redirect('/login');
			return;
		}

		if ($user['email_verified_at'] === null) {
			(new AuditLog($this->app->db()))->log(
				(int) $user['id'],
				'LOGIN_FAILED',
				'user',
				(int) $user['id'],
				'E-mail non vérifié : ' . $email,
				$_SERVER['REMOTE_ADDR'] ?? null
			);
			Flash::setOld(['email' => $email]);
			Flash::set('error', 'Votre adresse e-mail doit être vérifiée avant de pouvoir accéder à Gargote.');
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
		$this->sendEmailVerification($newUserId, $email, null);
		(new AuditLog($this->app->db()))->log(
			$newUserId,
			'USER_REGISTER',
			'user',
			$newUserId,
			'Inscription compte : ' . $email,
			$_SERVER['REMOTE_ADDR'] ?? null
		);
		Flash::clearOld();
		Flash::set('success', 'Compte créé. Vérifiez votre adresse e-mail avec le lien envoyé (simulé dans app/log/emails.log) avant de vous connecter.');
		$this->app->redirect('/login');
	}

	public function verifyEmail(): void
	{
		$plainToken = (string) ($this->app->request()->query['token'] ?? '');
		if ($plainToken === '' || strlen($plainToken) !== 64 || !ctype_xdigit($plainToken)) {
			Flash::set('error', 'Ce lien de vérification est invalide.');
			$this->app->redirect('/login');
			return;
		}

		$userModel = new User($this->app->db());
		$user = $userModel->findByEmailVerificationTokenHash(hash('sha256', $plainToken));
		if ($user === null) {
			Flash::set('error', 'Ce lien de vérification est invalide ou a déjà été utilisé.');
			$this->app->redirect('/login');
			return;
		}

		if (strtotime((string) $user['email_verification_expires_at']) < time()) {
			Flash::set('error', 'Ce lien de vérification a expiré. Demandez un nouveau lien.');
			$this->app->redirect('/login');
			return;
		}

		$userModel->verifyEmail((int) $user['id']);
		(new AuditLog($this->app->db()))->log(
			(int) $user['id'],
			'EMAIL_VERIFIED',
			'user',
			(int) $user['id'],
			'Adresse e-mail vérifiée',
			$_SERVER['REMOTE_ADDR'] ?? null
		);
		Flash::set('success', 'Votre adresse e-mail a été vérifiée. Vous pouvez maintenant vous connecter.');
		$this->app->redirect('/login');
	}

	public function resendVerification(): void
	{
		if (!Csrf::verify($this->app->request()->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Veuillez réessayer.');
			$this->app->redirect('/login');
			return;
		}

		$email = strtolower(Validator::clean($this->app->request()->data['email'] ?? ''));
		$userModel = new User($this->app->db());
		$user = $userModel->findByEmail($email);

		if ($user !== null && $user['email_verified_at'] === null) {
			$this->sendEmailVerification((int) $user['id'], $email, null);
		}

		Flash::set('success', 'Si cette adresse correspond à un compte non vérifié, un nouveau lien a été envoyé.');
		$this->app->redirect('/login');
	}

	private function sendEmailVerification(int $userId, string $email, ?string $pendingEmail): void
	{
		$plainToken = bin2hex(random_bytes(32));
		$tokenHash = hash('sha256', $plainToken);
		$expiresAt = date('Y-m-d H:i:s', time() + 1800);
		(new User($this->app->db()))->storeEmailVerificationToken($userId, $tokenHash, $expiresAt, $pendingEmail);

		$logDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'log';
		if (!is_dir($logDir)) {
			mkdir($logDir, 0775, true);
		}
		$verifyUrl = '/verify-email?token=' . urlencode($plainToken);
		$logLine = sprintf(
			"[%s] TO: %s | EXPIRES: %s | VERIFY_LINK: %s%s",
			date('Y-m-d H:i:s'),
			$pendingEmail ?? $email,
			$expiresAt,
			$verifyUrl,
			PHP_EOL
		);
		file_put_contents($logDir . DIRECTORY_SEPARATOR . 'emails.log', $logLine, FILE_APPEND);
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

	public function showForgotPassword(): void
	{
		if (!empty($_SESSION['user_id'])) {
			$this->app->redirect('/dashboard');
			return;
		}

		$this->app->render('auth/forgot-password', [
			'title' => 'Mot de passe oublié — Gargote',
			'csrfToken' => Csrf::token(),
			'error' => Flash::get('error'),
			'success' => Flash::get('success'),
			'oldEmail' => Flash::old('email'),
		]);
		Flash::clearOld();
	}

	public function forgotPassword(): void
	{
		$request = $this->app->request();
		if (!Csrf::verify($request->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Veuillez réessayer.');
			$this->app->redirect('/forgot-password');
			return;
		}

		$email = strtolower(Validator::clean($request->data['email'] ?? ''));
		if (!Validator::email($email)) {
			Flash::setOld(['email' => $email]);
			Flash::set('error', 'Veuillez saisir une adresse e-mail valide.');
			$this->app->redirect('/forgot-password');
			return;
		}

		$ipAddress = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
		$userModel = new User($this->app->db());
		$since = date('Y-m-d H:i:s', time() - 900);

		if ($userModel->countRecentResetRequests($email, $ipAddress, $since) >= 3) {
			Flash::setOld(['email' => $email]);
			Flash::set('error', 'Trop de demandes de réinitialisation. Patientez 15 minutes avant de réessayer.');
			$this->app->redirect('/forgot-password');
			return;
		}

		$userModel->recordResetRequest($email, $ipAddress);
		$user = $userModel->findByEmail($email);

		if ($user !== null && (int) $user['is_active'] === 1) {
			$plainToken = bin2hex(random_bytes(32));
			$tokenHash = hash('sha256', $plainToken);
			$expiresAt = date('Y-m-d H:i:s', time() + 1800);

			$userModel->storeResetToken((int) $user['id'], $tokenHash, $expiresAt);

			$logDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'log';
			if (!is_dir($logDir)) {
				mkdir($logDir, 0775, true);
			}
			$resetUrl = '/reset-password?token=' . urlencode($plainToken);
			$logLine = sprintf(
				"[%s] TO: %s | EXPIRES: %s | RESET_LINK: %s%s",
				date('Y-m-d H:i:s'),
				$email,
				$expiresAt,
				$resetUrl,
				PHP_EOL
			);
			file_put_contents($logDir . DIRECTORY_SEPARATOR . 'emails.log', $logLine, FILE_APPEND);

			(new AuditLog($this->app->db()))->log(
				(int) $user['id'],
				'PASSWORD_RESET_REQUEST',
				'user',
				(int) $user['id'],
				'Demande de réinitialisation de mot de passe',
				$ipAddress
			);
		}

		Flash::clearOld();
		Flash::set(
			'success',
			'Si cette adresse e-mail correspond à un compte actif, un lien de réinitialisation a été envoyé (simulé dans app/log/emails.log).'
		);
		$this->app->redirect('/forgot-password');
	}

	public function showResetPassword(): void
	{
		$plainToken = (string) ($this->app->request()->query['token'] ?? '');
		$tokenState = $this->validateResetToken($plainToken);

		$this->app->render('auth/reset-password', [
			'title' => 'Nouveau mot de passe — Gargote',
			'csrfToken' => Csrf::token(),
			'token' => $plainToken,
			'tokenValid' => $tokenState['valid'],
			'tokenError' => $tokenState['error'],
			'error' => Flash::get('error'),
		]);
	}

	public function resetPassword(): void
	{
		$request = $this->app->request();
		$plainToken = (string) ($request->data['token'] ?? '');

		if (!Csrf::verify($request->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Veuillez réessayer.');
			$this->app->redirect('/reset-password?token=' . urlencode($plainToken));
			return;
		}

		$tokenState = $this->validateResetToken($plainToken);
		if (!$tokenState['valid'] || $tokenState['user'] === null) {
			Flash::set('error', $tokenState['error'] ?? 'Lien invalide.');
			$this->app->redirect('/reset-password?token=' . urlencode($plainToken));
			return;
		}

		$password = (string) ($request->data['password'] ?? '');
		$passwordConfirm = (string) ($request->data['password_confirm'] ?? '');

		if (!Validator::minLength($password, 8)) {
			Flash::set('error', 'Le mot de passe doit contenir au moins 8 caractères.');
			$this->app->redirect('/reset-password?token=' . urlencode($plainToken));
			return;
		}

		if ($password !== $passwordConfirm) {
			Flash::set('error', 'Les deux mots de passe ne correspondent pas.');
			$this->app->redirect('/reset-password?token=' . urlencode($plainToken));
			return;
		}

		$user = $tokenState['user'];
		$userModel = new User($this->app->db());
		$userModel->completePasswordReset((int) $user['id'], $password);

		(new AuditLog($this->app->db()))->log(
			(int) $user['id'],
			'PASSWORD_RESET_SUCCESS',
			'user',
			(int) $user['id'],
			'Mot de passe réinitialisé via jeton',
			$_SERVER['REMOTE_ADDR'] ?? null
		);

		Flash::set('success', 'Votre mot de passe a été réinitialisé. Vous pouvez maintenant vous connecter.');
		$this->app->redirect('/login');
	}

	private function validateResetToken(string $plainToken): array
	{
		if ($plainToken === '' || strlen($plainToken) !== 64 || !ctype_xdigit($plainToken)) {
			return [
				'valid' => false,
				'user' => null,
				'error' => 'Ce lien de réinitialisation est invalide ou a déjà été utilisé.',
			];
		}

		$tokenHash = hash('sha256', $plainToken);
		$user = (new User($this->app->db()))->findByResetTokenHash($tokenHash);

		if ($user === null || (int) $user['is_active'] !== 1) {
			return [
				'valid' => false,
				'user' => null,
				'error' => 'Ce lien de réinitialisation est invalide ou a déjà été utilisé.',
			];
		}

		$expiresAt = strtotime((string) ($user['reset_expires_at'] ?? ''));
		if ($expiresAt === false || $expiresAt < time()) {
			return [
				'valid' => false,
				'user' => null,
				'error' => 'Ce lien de réinitialisation a expiré. Veuillez faire une nouvelle demande.',
			];
		}

		return [
			'valid' => true,
			'user' => $user,
			'error' => null,
		];
	}
}

