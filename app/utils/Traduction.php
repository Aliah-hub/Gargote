<?php

declare(strict_types=1);

namespace app\utils;

class Traduction
{
	private const TEXTES_MALGACHES = [
		'Accueil' => 'Fandraisana',
		'Produits' => 'Vokatra',
		'Commandes' => 'Kaomandy',
		'Catégories' => 'Sokajy',
		'Corbeille' => 'Harona',
		'Clients' => 'Mpanjifa',
		'Profil' => 'Mombamomba',
		'Comptes' => 'Kaonty',
		'Journal' => 'Tantara',
		'Déconnexion' => 'Hivoaka',
		'Menu principal' => 'Lisitry ny fizarana',
		'Mon profil — Gargote' => 'Mombamomba ahy — Gargote',
		"Fil d'Ariane" => 'Lalana',
		'Mon profil' => 'Mombamomba ahy',
		'Informations personnelles' => 'Mombamomba manokana',
		'Nom complet' => 'Anarana feno',
		'Adresse e-mail' => 'Adiresy mailaka',
		"Mot de passe actuel (obligatoire seulement si vous changez d'e-mail)" => 'Teny miafina ankehitriny (ilaina raha manova adiresy mailaka ihany)',
		'Mettre à jour le profil' => 'Havaozy ny mombamomba',
		'Renvoyer le lien de vérification' => 'Avereno alefa ny rohy fanamarinana',
		'Changer mon mot de passe' => 'Hanova ny tenimiafiko',
		'Pour votre sécurité, vous devez saisir votre mot de passe actuel.' => 'Noho ny fiarovana, ampidiro ny tenimiafinao ankehitriny.',
		'Mot de passe actuel *' => 'Teny miafina ankehitriny *',
		'Nouveau mot de passe (8 caractères minimum) *' => 'Teny miafina vaovao (litera 8 farafahakeliny) *',
		'Confirmer le nouveau mot de passe *' => 'Hamarino ny tenimiafina vaovao *',
		'Changer le mot de passe' => 'Hanova ny tenimiafina',
		'Préférences' => 'Safidy manokana',
		'Langue' => 'Fiteny',
		'Français' => 'Frantsay',
		'Malagasy' => 'Malagasy',
		'Notifications' => 'Fampandrenesana',
		'Afficher les alertes de stock et de commandes sur le tableau de bord.' => 'Asehoy eo amin’ny takelaka ny fampandrenesana momba ny tahiry sy ny kaomandy.',
		'Activer les notifications' => 'Alefaso ny fampandrenesana',
		'Enregistrer les préférences' => 'Tehirizo ny safidy',
		'Préférences enregistrées.' => 'Voatahiry ny safidy.',
		'Session expirée. Veuillez réessayer.' => 'Tapitra ny fotoam-pifandraisana. Andramo indray.',
		'Veuillez choisir une langue et un état de notification valides.' => 'Misafidiana fiteny sy toe-pampandrenesana marina.',
		'Stock bas' => 'Tahiry ambany',
		"Voir les produits concernés" => 'Jereo ireo vokatra voakasika',
		"Aucun produit n'a un stock bas (seuil : 5 unités)." => 'Tsy misy vokatra ambany tahiry (tokonam-baravarana: 5 isa).',
		'produit(s) ont un stock inférieur ou égal à 5 unités.' => 'vokatra manana tahiry latsaky na mitovy amin’ny 5 isa.',
		'Commandes en retard' => 'Kaomandy tara',
		'Voir les commandes concernées' => 'Jereo ireo kaomandy voakasika',
		'Aucune commande non terminée depuis au moins 30 minutes.' => 'Tsy misy kaomandy mbola tsy vita hatramin’ny 30 minitra farafahakeliny.',
		'commande(s) non terminée(s) depuis au moins 30 minutes.' => 'kaomandy mbola tsy vita hatramin’ny 30 minitra farafahakeliny.',
	];

	public static function codeLangue(): string
	{
		return ($_SESSION['langue'] ?? 'fr') === 'mg' ? 'mg' : 'fr';
	}

	public static function traduire(string $texte): string
	{
		if (self::codeLangue() !== 'mg') {
			return $texte;
		}

		return self::TEXTES_MALGACHES[$texte] ?? $texte;
	}
}
