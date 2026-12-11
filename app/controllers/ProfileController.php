<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLog;
use app\models\PreferenceUtilisateur;
use app\models\User;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\Traduction;
use app\utils\Validator;
use flight\Engine;

class ProfileController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function index(): void
	{
		$userId = (int) ($_SESSION['user_id'] ?? 0);
		$userModel = new User($this->app->db());
		$user = $userModel->findById($userId);

		if ($user === null) {
			$this->app->redirect('/login');
			return;
		}

		$preferences = (new PreferenceUtilisateur($this->app->db()))->obtenir($userId);
		$this->app->render('profile/index', [
			'title' => 'Mon profil — Gargote',
			'activeMenu' => 'profile',
			'userName' => $_SESSION['user_name'] ?? $user['full_name'],
			'userRole' => $_SESSION['user_role'] ?? $user['role'],
			'user' => $user,
			'preferences' => $preferences,
			'oldFullName' => Flash::old('full_name', (string) $user['full_name']),
			'oldEmail' => Flash::old('email', (string) $user['email']),
			'csrfToken' => Csrf::token(),
			'success' => Flash::get('success'),
			'error' => Flash::get('error'),
		]);
		Flash::clearOld();
	}

	public function enregistrerPreferences(): void
	{
		$request = $this->app->request();
		if (!Csrf::verify($request->data['csrf_token'] ?? null)) {
			Flash::set('error', Traduction::traduire('Session expirée. Veuillez réessayer.'));
			$this->app->redirect('/profile');
			return;
		}

		$identifiantUtilisateur = (int) ($_SESSION['user_id'] ?? 0);
		$utilisateur = (new User($this->app->db()))->findById($identifiantUtilisateur);
		if ($utilisateur === null) {
			$this->app->redirect('/login');
			return;
		}

		$langue = $request->data['langue'] ?? null;
		$notificationsActives = $request->data['notifications_actives'] ?? '0';
		if (
			!is_string($langue)
			|| !in_array($langue, ['fr', 'mg'], true)
			|| !is_string($notificationsActives)
			|| !in_array($notificationsActives, ['0', '1'], true)
		) {
			Flash::set('error', Traduction::traduire('Veuillez choisir une langue et un état de notification valides.'));
			$this->app->redirect('/profile');
			return;
		}

		(new PreferenceUtilisateur($this->app->db()))->enregistrer(
			$identifiantUtilisateur,
			$langue,
			$notificationsActives === '1'
		);
		$_SESSION['langue'] = $langue;
		Flash::set('success', Traduction::traduire('Préférences enregistrées.'));
		$this->app->redirect('/profile');
	}

	public function updateProfile(): void
	{
		$request = $this->app->request();
		if (!Csrf::verify($request->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Veuillez réessayer.');
			$this->app->redirect('/profile');
			return;
		}

		$userId = (int) ($_SESSION['user_id'] ?? 0);
		$userModel = new User($this->app->db());
		$currentUser = $userModel->findById($userId);
		if ($currentUser === null) {
			$this->app->redirect('/login');
			return;
		}

		$fullName = Validator::clean($request->data['full_name'] ?? '');
		$email = strtolower(Validator::clean($request->data['email'] ?? ''));
		$currentPassword = (string) ($request->data['current_password_email'] ?? '');

		Flash::setOld([
			'full_name' => $fullName,
			'email' => $email,
		]);

		if (!Validator::minLength($fullName, 2)) {
			Flash::set('error', 'Le nom complet doit contenir au moins 2 caractères.');
			$this->app->redirect('/profile');
			return;
		}

		if (!Validator::email($email)) {
			Flash::set('error', 'Veuillez saisir une adresse e-mail valide.');
			$this->app->redirect('/profile');
			return;
		}

		if ($userModel->emailExistsForOther($email, $userId)) {
			Flash::set('error', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
			$this->app->redirect('/profile');
			return;
		}

		if ($email !== strtolower((string) $currentUser['email'])) {
			if ($currentPassword === '' || !$userModel->verifyPasswordById($userId, $currentPassword)) {
				Flash::set('error', 'Pour changer votre e-mail, vous devez saisir votre mot de passe actuel.');
				$this->app->redirect('/profile');
				return;
			}
		}

		$emailChanged = $email !== strtolower((string) $currentUser['email']);
		$userModel->updateFullName($userId, $fullName);

		if ($emailChanged) {
			$userModel->requestPendingEmail($userId, $email);
			$this->sendEmailVerification($userId, (string) $currentUser['email'], $email);
		}
		$_SESSION['user_name'] = $fullName;

		(new AuditLog($this->app->db()))->log(
			$userId,
			'PROFILE_UPDATE',
			'user',
			$userId,
			'Mise à jour du profil (' . $email . ')',
			$_SERVER['REMOTE_ADDR'] ?? null
		);

		Flash::clearOld();
		Flash::set(
			'success',
			$emailChanged
				? 'Votre nom a été mis à jour. Votre nouvelle adresse est conservée en attente de vérification.'
				: 'Votre profil a été mis à jour.'
		);
		$this->app->redirect('/profile');
	}

	public function resendEmailVerification(): void
	{
		$request = $this->app->request();
		if (!Csrf::verify($request->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Veuillez réessayer.');
			$this->app->redirect('/profile');
			return;
		}

		$userId = (int) ($_SESSION['user_id'] ?? 0);
		$userModel = new User($this->app->db());
		$user = $userModel->findById($userId);
		if ($user === null) {
			$this->app->redirect('/login');
			return;
		}

		$pendingEmail = $user['pending_email'] !== null ? (string) $user['pending_email'] : null;
		$this->sendEmailVerification($userId, (string) $user['email'], $pendingEmail);
		Flash::set('success', 'Un nouveau lien de vérification a été envoyé.');
		$this->app->redirect('/profile');
	}

	private function sendEmailVerification(int $userId, string $email, ?string $pendingEmail): void
	{
		$plainToken = bin2hex(random_bytes(32));
		$userModel = new User($this->app->db());
		$userModel->storeEmailVerificationToken(
			$userId,
			hash('sha256', $plainToken),
			date('Y-m-d H:i:s', time() + 1800),
			$pendingEmail
		);

		$logDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'log';
		if (!is_dir($logDir)) {
			mkdir($logDir, 0775, true);
		}
		$verifyUrl = '/verify-email?token=' . urlencode($plainToken);
		$logLine = sprintf(
			"[%s] TO: %s | EXPIRES: %s | VERIFY_LINK: %s%s",
			date('Y-m-d H:i:s'),
			$pendingEmail ?? $email,
			date('Y-m-d H:i:s', time() + 1800),
			$verifyUrl,
			PHP_EOL
		);
		file_put_contents($logDir . DIRECTORY_SEPARATOR . 'emails.log', $logLine, FILE_APPEND);
	}

	public function updatePassword(): void
	{
		$request = $this->app->request();
		if (!Csrf::verify($request->data['csrf_token'] ?? null)) {
			Flash::set('error', 'Session expirée. Veuillez réessayer.');
			$this->app->redirect('/profile');
			return;
		}

		$userId = (int) ($_SESSION['user_id'] ?? 0);
		$currentPassword = (string) ($request->data['current_password'] ?? '');
		$newPassword = (string) ($request->data['new_password'] ?? '');
		$confirmPassword = (string) ($request->data['confirm_password'] ?? '');

		$userModel = new User($this->app->db());
		if ($currentPassword === '' || !$userModel->verifyPasswordById($userId, $currentPassword)) {
			Flash::set('error', 'Le mot de passe actuel est incorrect.');
			$this->app->redirect('/profile');
			return;
		}

		if (!Validator::minLength($newPassword, 8)) {
			Flash::set('error', 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
			$this->app->redirect('/profile');
			return;
		}

		if ($newPassword !== $confirmPassword) {
			Flash::set('error', 'La confirmation du nouveau mot de passe ne correspond pas.');
			$this->app->redirect('/profile');
			return;
		}

		$userModel->updatePassword($userId, $newPassword);
		(new AuditLog($this->app->db()))->log(
			$userId,
			'PASSWORD_CHANGE',
			'user',
			$userId,
			'Changement de mot de passe réussi',
			$_SERVER['REMOTE_ADDR'] ?? null
		);

		Flash::set('success', 'Votre mot de passe a été modifié avec succès.');
		$this->app->redirect('/profile');
	}
}

