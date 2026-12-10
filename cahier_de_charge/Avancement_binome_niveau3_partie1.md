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
| 2 | Vérification de l'adresse e-mail | Terminé | 2026-12-09 |
| 3 | Journal des actions sensibles | Terminé | 2026-12-09 |
| 4 | Historique des changements de statut des commandes | Terminé | 2026-12-09 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 2026-12-10 |
| 6 | Jalon de la partie 1 | Terminé | 2026-12-10 |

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

- Durée de validité du jeton et raison de ce choix : **30 minutes**, c'est assez long pour ouvrir le lien et changer le mot de passe, mais assez court pour éviter qu'un vieux lien reste dangereux.
- Jeton stocké en clair ou haché, avec la raison : **Haché** dans la base (`reset_token_hash`), comme un mot de passe. Si quelqu'un lit la base de données, il ne peut pas utiliser le lien.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : **Envoi simulé** dans le fichier `app/log/emails.log`, parce qu'on travaille en local sans serveur d'e-mails.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

1. S'il n'expire pas, quelqu'un qui ouvre une vieille boîte mail des mois plus tard peut encore changer le mot de passe.
2. S'il sert plusieurs fois, quelqu'un qui retrouve le lien dans l'historique du navigateur peut rechanger le mot de passe après coup.
3. En le bloquant après 30 minutes et dès la première utilisation, le lien ne peut plus être réutilisé par erreur ou par quelqu'un d'autre.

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

Avant de confirmer son e-mail, la personne ne peut pas se connecter. La page de connexion vérifie `email_verified_at` et bloque l'accès en demandant de valider l'e-mail. On peut renvoyer le lien depuis la page de connexion ou depuis le profil. Le lien expire après 30 minutes et ne sert qu'une fois. Comme ça, personne ne peut utiliser le site avec une fausse adresse e-mail.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 2026-12-07 | ETU004352 |
| Connexions échouées enregistrées | [x] | 2026-12-09 | ETU004352 |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-12-08 | ETU004352 |
| Changements de rôle enregistrés | [x] | 2026-12-08 | ETU004352 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 2026-12-09 | ETU004352 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 2026-12-09 | ETU004352 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-12-08 | ETU004352 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `LOGIN_SUCCESS` / `LOGIN_FAILED` | Voir qui s'est connecté et repérer si quelqu'un essaie de deviner un mot de passe (sans jamais écrire le mot de passe). |
| `REGISTER` / `EMAIL_VERIFIED` | Savoir quand un nouveau compte est créé et quand son e-mail est confirmé. |
| `PASSWORD_RESET_REQUEST` / `PASSWORD_RESET` / `PASSWORD_CHANGE` | Savoir quand un mot de passe a été changé ou réinitialisé. |
| `ROLE_CHANGE` | Savoir qui a changé le rôle d'un compte (par exemple passer quelqu'un administrateur). |
| `CUSTOMER_DELETE` / `TRASH_RESTORE` / `TRASH_FORCE_DELETE` | Garder une trace quand une donnée est mise à la corbeille, restaurée ou supprimée pour de bon. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 2026-12-09 | ETU004221 |
| Enregistrement automatique à chaque changement de statut | [x] | 2026-12-09 | ETU004221 |
| Affichage chronologique dans le détail d'une commande | [x] | 2026-12-09 | ETU004221 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 2026-12-09 | ETU004221 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| `en_attente` | `en_preparation`, `annulee` | Gestionnaire ou administrateur |
| `en_preparation` | `servie`, `annulee` | Gestionnaire ou administrateur |
| `servie` | `payee`, `annulee` | Gestionnaire ou administrateur |
| `payee` | Aucun | Aucun |
| `annulee` | Aucun | Aucun |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé : « Ce lien de réinitialisation a expiré. Veuillez faire une nouvelle demande. » |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé : « Ce lien de réinitialisation est invalide ou a déjà été utilisé. » |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Message identique pour `inconnu@gargote.mg` et `ravo@gargote.mg` |
| Plusieurs demandes rapprochées | Limite appliquée | Bloquée à la 4e demande en 15 min (« Trop de demandes de réinitialisation... ») |
| Accès au journal avec un compte non administrateur | Refus (403) | Refusé (page 403 « Accès refusé ») avec le compte `ravo@gargote.mg` |
| Changement de statut non autorisé par un utilisateur | Refus | Refusé (page 403 « Accès refusé ») quand le serveur `ravo@gargote.mg` essaie de changer le statut d'une commande |

**Autres tests réalisés :** Vérification de la base SQLite (`PRAGMA foreign_key_check`, aucune erreur) et contrôle que seuls les gestionnaires ou administrateurs peuvent changer le statut d'une commande.

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible *(ETU004221)*
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails) *(ETU004352)*
- [x] `schema.sql` et `seed.sql` à jour (`gargote.sql`) *(ETU004352)*
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration *(ETU004221)*

**Adresse du dernier commit : `7e3ef4b` (`https://github.com/Aliah-hub/Gargote/commit/7e3ef4b`)**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 1 (Mot de passe oublié) | Claude | Idée pour cacher le jeton dans la base et limiter à 3 demandes en 15 minutes | Tests sur le site (lien expiré, lien déjà utilisé, e-mail inconnu, 4e demande bloquée) | Ajout de la table `password_reset_requests` et réglage de l'heure locale |
| Étape 3 (Journal des actions) | Claude | Idée pour filtrer le journal (par action, utilisateur et date) et noter les connexions ratées | Tests sur `/admin/journal` (refus 403 pour un serveur, affichage et filtres pour l'admin) | Ajout du choix « Système (non connecté) » dans le filtre utilisateur |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Pendant le test pour limiter les demandes de mot de passe, la commande de test envoyait deux fois le formulaire au lieu d'afficher la page suivante. On l'a vu en regardant le nombre de lignes ajoutées dans la base de données, puis on a corrigé le test pour suivre la redirection normale.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-09 | 3h | Étape 1 (mot de passe oublié), Étape 2 (vérification e-mail), Étape 3 (journal des actions), Étape 4 (historique des statuts). | Tests de sécurité (Étape 5) et vérification finale (Étape 6). | Conflits Git réglés en arrêtant de suivre le fichier `.db`. |
| 2026-12-10 | 2h | Tests de sécurité (Étape 5), mise à jour de `README.md`, vérification de `gargote.sql`, fin du jalon (Étape 6) et bilan final. | Rien, la partie 1 du niveau 3 est terminée. | Conflit sur le fichier d'avancement corrigé. |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU004352 — `Aliah-hub`) | **Étape 1 (Mot de passe oublié)** : pages `/forgot-password` et `/reset-password`, lien secret valable 30 minutes une seule fois, envoi dans le fichier log, même message si l'e-mail existe ou non, et limite de 3 demandes en 15 min. **Étape 3 (Journal des actions)** : enregistrer les connexions ratées, page `/admin/journal` pour l'admin et filtres (action, utilisateur, date). **Étape 5 & 6** : tests de sécurité, mise à jour de `README.md` et `gargote.sql`. |
| Membre 2 (ETU004221 — `sharone-tech`) | **Étape 2 (Vérification e-mail)** : colonne `email_verified_at` et `pending_email`, lien envoyé à l'inscription + renvoi, connexion bloquée avant vérification, confirmation du nouvel e-mail dans le profil avant de remplacer l'ancien. **Étape 4 (Historique des commandes)** : table `order_status_history`, ajout automatique à chaque changement, affichage dans le détail de la commande et contrôle des statuts autorisés. **Étape 5 & 6** : dépôt Git propre, démo et bilan. |

---

## Bilan de la partie 1

**Points réussis :** Tout ce qui était demandé pour la partie 1 fonctionne bien : mot de passe oublié avec lien secret limité dans le temps, vérification de l'adresse e-mail avant de se connecter, journal des actions réservé à l'administrateur avec filtres, et historique complet des changements de statut des commandes.

**Difficultés principales :** Au début, le fichier de la base `.db` causait des conflits sur Git entre nos deux ordinateurs. On a réglé le problème en retirant le `.db` de Git pour ne garder que `gargote.sql`. Il a aussi fallu corriger un petit conflit dans le fichier d'avancement.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Un lien secret (pour le mot de passe ou l'e-mail) ne doit jamais être gardé tel quel dans la base de données, il doit expirer vite (30 minutes) et ne marcher qu'une seule fois. Comme ça, même si quelqu'un vole la base ou retrouve un vieux mail, il ne peut rien faire.

**Points à reprendre avec l'enseignant :** Demander si notre journal des actions (`AuditLog`) et nos règles de changement de statut des commandes sont complets pour passer à la suite.
