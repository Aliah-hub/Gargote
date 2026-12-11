<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class PreferenceUtilisateur
{
	public function __construct(private PDO $baseDeDonnees)
	{
	}

	public function obtenir(int $identifiantUtilisateur): array
	{
		$requete = $this->baseDeDonnees->prepare(
			'SELECT langue, notifications_actives
			 FROM preferences_utilisateur
			 WHERE utilisateur_id = :utilisateur_id'
		);
		$requete->execute(['utilisateur_id' => $identifiantUtilisateur]);
		$preferences = $requete->fetch();

		return $preferences !== false
			? $preferences
			: ['langue' => 'fr', 'notifications_actives' => 1];
	}

	public function enregistrer(int $identifiantUtilisateur, string $langue, bool $notificationsActives): void
	{
		$requete = $this->baseDeDonnees->prepare(
			"INSERT INTO preferences_utilisateur (utilisateur_id, langue, notifications_actives)
			 VALUES (:utilisateur_id, :langue, :notifications_actives)
			 ON CONFLICT(utilisateur_id) DO UPDATE SET
			 langue = excluded.langue,
			 notifications_actives = excluded.notifications_actives,
			 modifie_le = datetime('now')"
		);
		$requete->execute([
			'utilisateur_id' => $identifiantUtilisateur,
			'langue' => $langue,
			'notifications_actives' => $notificationsActives ? 1 : 0,
		]);
	}
}
