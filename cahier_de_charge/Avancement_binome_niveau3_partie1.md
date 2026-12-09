# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Aliah-hub |
| ETU 1 (numéro étudiant du membre 1) | ETU004352 |
| Membre 2 (user git) | sharone-tech |
| ETU 2 (numéro étudiant du membre 2) | ETU004221 |
| Contexte choisi (gargote, papeterie, autre) | Gargote |
| Nom du projet | Gargote |
| Adresse du dépôt Git | https://github.com/Aliah-hub/Gargote.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Aucun point bloquant ; veiller à garder `PRAGMA foreign_keys = ON;` lors des migrations Niveau 3.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 2026-12-09 |
| 2 | Vérification de l'adresse e-mail | À faire | … |
| 3 | Journal des actions sensibles | En cours | … |
| 4 | Historique des changements de statut des commandes | À faire | … |
| 5 | Tests de sécurité de la partie 1 | À faire | … |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-09 | ETU004352 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-09 | ETU004352 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 2026-12-09 | ETU004352 |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-09 | ETU004352 |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-09 | ETU004352 |
| Message identique que le compte existe ou non | [x] | 2026-12-09 | ETU004352 |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-12-09 | ETU004352 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : **30 minutes** (`+1800 s`), assez long pour ouvrir le lien, mais assez court pour limiter le risque si quelqu'un lit l'e-mail plus tard.
- Jeton stocké en clair ou haché, avec la raison : **Haché en SHA-256** (`users.reset_token_hash`), comme un mot de passe, pour qu'une fuite de la base SQLite ne permette pas d'utiliser les jetons.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : **Envoi simulé** dans `app/log/emails.log` (adapté au développement local sans serveur SMTP).

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

1. Si un jeton n'expire pas, un vieux lien oublié dans une boîte mail reste une porte d'entrée ouverte des mois plus tard.
2. S'il n'est pas à usage unique, quelqu'un qui retrouve le lien dans l'historique du navigateur pourrait rechanger le mot de passe après coup.
3. En le supprimant dès la première utilisation et en le limitant à 30 minutes, on réduit fortement la fenêtre d'attaque.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 2026-12-09 | ETU004221 |
| Lien de vérification envoyé à l'inscription | [x] | 2026-12-09 | ETU004221 |
| Renvoi possible du lien | [x] | 2026-12-09 | ETU004221 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 2026-12-09 | ETU004221 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 2026-12-09 | ETU004221 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 2026-12-09 | ETU004221 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Avant vérification, l'utilisateur ne peut pas ouvrir une session : la connexion vérifie `email_verified_at` et refuse l'accès avec un message demandant de confirmer l'adresse. Il peut renvoyer le lien depuis la page de connexion ou depuis son profil. Le jeton est aléatoire, haché en SHA-256, expire après 30 minutes et est à usage unique. Cette règle empêche un compte créé avec une adresse erronée ou non contrôlée d'accéder aux fonctions métier.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 2026-12-07 | ETU004352 |
| Connexions échouées enregistrées | [ ] | … | ETU004352 |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-12-08 | ETU004352 |
| Changements de rôle enregistrés | [x] | 2026-12-08 | ETU004352 |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | … | ETU004352 |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | … | ETU004352 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-12-08 | ETU004352 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| … | … |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | … | ETU004221 |
| Enregistrement automatique à chaque changement de statut | [ ] | … | ETU004221 |
| Affichage chronologique dans le détail d'une commande | [ ] | … | ETU004221 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [ ] | … | ETU004221 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| … | … | … |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé : « Ce lien de réinitialisation a expiré. Veuillez faire une nouvelle demande. » |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé : « Ce lien de réinitialisation est invalide ou a déjà été utilisé. » |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Message identique pour `inconnu@gargote.mg` et `ravo@gargote.mg` |
| Plusieurs demandes rapprochées | Limite appliquée | Bloquée à la 4e demande en 15 min (« Trop de demandes de réinitialisation... ») |
| Accès au journal avec un compte non administrateur | Refus (403) | … |
| Changement de statut non autorisé par un utilisateur | Refus | … |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible *(ETU004221)*
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails) *(ETU004352)*
- [ ] `schema.sql` et `seed.sql` à jour *(ETU004352)*
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration *(ETU004221)*

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 1 (Mot de passe oublié) | Claude | Idée de conception pour le jeton haché SHA-256, la limite de 3 demandes / 15 min et la correction du test de rate limit | Tests `curl` (jeton expiré, réutilisé, adresse inconnue, 4e demande bloquée) | Adaptation de la table `password_reset_requests` et du fuseau `Indian/Antananarivo` |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Lors du premier test en ligne de commande sur la limite de demandes (`curl -L -X POST`), la redirection `303` renvoyait un deuxième `POST` au lieu d'un `GET`, ce qui faussait la vérification ; repéré en vérifiant le compteur en base SQLite puis corrigé en suivant le flux PRG normal.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU004352 — `Aliah-hub`) | **Étape 1 (Mot de passe oublié)** : pages `/forgot-password` et `/reset-password`, jeton aléatoire haché avec expiration + usage unique, envoi simulé (log), message neutre et limite de demandes. **Étape 3 (Journal des actions sensibles)** : enregistrer les connexions échouées, ajouter la route `/admin/journal` et les filtres par utilisateur et date. **Étape 5 & 6** : tests sécurité (jetons, limite, 403 journal), mise à jour `README` et `gargote.sql`. |
| Membre 2 (ETU004221 — `sharone-tech`) | **Étape 2 (Vérification e-mail)** : colonne `email_verified_at` (et `pending_email`), lien envoyé à l'inscription + renvoi, accès limité avant vérification, vérification de la nouvelle adresse au profil avant remplacement. **Étape 4 (Historique statuts commandes)** : table `order_status_history`, enregistrement auto à chaque changement, affichage chronologique dans `orders/show.php` et contrôle strict des transitions. **Étape 5 & 6** : tests transitions/vérification e-mail, dépôt Git propre et démo. |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** …

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …
