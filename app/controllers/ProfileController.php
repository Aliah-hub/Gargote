<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLog;
use app\models\User;
use app\utils\Csrf;
use app\utils\Flash;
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

		$this->app->render('profile/index', [
			'title' => 'Mon profil — Gargote',
			'activeMenu' => 'profile',
			'userName' => $_SESSION['user_name'] ?? $user['full_name'],
			'userRole' => $_SESSION['user_role'] ?? $user['role'],
			'user' => $user,
			'oldFullName' => Flash::old('full_name', (string) $user['full_name']),
			'oldEmail' => Flash::old('email', (string) $user['email']),
			'csrfToken' => Csrf::token(),
			'success' => Flash::get('success'),
			'error' => Flash::get('error'),
		]);
		Flash::clearOld();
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

		$userModel->updateProfile($userId, $fullName, $email);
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
		Flash::set('success', 'Votre profil a été mis à jour.');
		$this->app->redirect('/profile');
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

