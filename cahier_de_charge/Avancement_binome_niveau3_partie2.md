# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Aliah-hub |
| ETU 1 (numéro étudiant du membre 1) | ETU004352 |
| Membre 2 (nom, prénom) | sharone-tech |
| ETU 2 (numéro étudiant du membre 2) | ETU004221 |
| Contexte choisi (gargote, papeterie, autre) | Gargote |
| Nom du projet | Gargote |
| Adresse du dépôt Git | https://github.com/Aliah-hub/Gargote.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`
---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :**
Aucun problème n’a été signalé dans la partie 1. Il faut garder `PRAGMA foreign_keys = ON;` pour vérifier et modifier la structure de la base SQLite.
---

## Vue d'ensemble

| # | Étape | Responsable (ETU) | Statut | Date de fin |
|---|---|---|---|---|
| 1 | Corbeille et restauration | ETU004352 | Terminé | 2026-12-11 |
| 2 | Alertes du tableau de bord | ETU004221 | Terminé | 2026-12-11 |
| 3 | Préférences de l'utilisateur | ETU004352 | À faire | … |
| 4 | Gestion de la perte de connexion | ETU004221 | À faire | … |
| 5 | Contrôle qualité final | ETU004352 | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | ETU004221 | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Attribué à / réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 2026-12-11 | ETU004352 |
| Restauration d'un élément | [x] | 2026-12-11 | ETU004352 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 2026-12-11 | ETU004352 |
| Restauration et suppression définitive écrites dans le journal | [x] | 2026-12-11 | ETU004352 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 2026-12-11 | ETU004352 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Quand on restaure un élément, seuls ses propres éléments sont restaurés. Les données liées ne sont pas restaurées automatiquement.
Par exemple, il faut d'abord restaurer une catégorie avant de restaurer un produit. Restaurer une catégorie ne restaure pas ses produits. De même, restaurer une commande ne restaure pas son client.
Les lignes et l'historique restent toujours liés à la commande.
Cette règle évite de réactiver des données sans le vouloir et permet de respecter les liens entre les données de la base.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non, la corbeille ne se vide pas toute seule. Seul un administrateur peut supprimer définitivement un élément après avoir vérifié. Cela évite de perdre des données par erreur.
---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Attribué à / réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 2026-12-11 | ETU004221 |
| Alerte de commandes en retard | [x] | 2026-12-11 | ETU004221 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 2026-12-11 | ETU004221 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 2026-12-11 | ETU004221 |
| Calcul des alertes réalisé côté base de données | [x] | 2026-12-11 | ETU004221 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : 5 unités ou moins, le même seuil pour tous les produits non supprimés rattachés à une catégorie active.
- Critère d'une commande en retard : commande non supprimée, au statut `en_attente`, `en_preparation` ou `servie`, créée depuis au moins 30 minutes. Les commandes payées ou annulées sont exclues.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT p.id, p.name, p.stock_quantity
FROM products AS p
JOIN categories AS c ON c.id = p.category_id
WHERE p.deleted_at IS NULL
  AND c.deleted_at IS NULL
  AND p.stock_quantity <= 5
ORDER BY p.stock_quantity ASC, p.name;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Attribué à / réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | … | ETU004352 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | … | ETU004352 |
| Activation et désactivation des notifications | [ ] | … | ETU004352 |
| Préférences enregistrées côté serveur | [ ] | … | ETU004352 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | … | ETU004352 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Attribué à / réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | … | ETU004221 |
| Saisie du formulaire conservée après l'échec | [ ] | … | ETU004221 |
| Bouton pour réessayer | [ ] | … | ETU004221 |
| Détection de l'état en ligne ou hors ligne | [ ] | … | ETU004221 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | … | ETU004221 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

…

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

…

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git — ETU004352
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences) — ETU004352
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur — ETU004352
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur — ETU004352
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README` — ETU004352
- [ ] (Optionnel) Tests automatisés sur les parcours critiques — ETU004352

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible — ETU004221
- [ ] `README` à jour (installation, lancement, comptes de démonstration) — ETU004221
- [ ] `schema.sql` et `seed.sql` à jour — ETU004221
- [ ] Note de recherche complète, sources incluses — ETU004221

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu — ETU004221
- [ ] Vérifier une adresse e-mail à l'inscription — ETU004221
- [ ] Changer le statut d'une commande et consulter son historique — ETU004221
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer — ETU004221
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée — ETU004221
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion — ETU004221
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes — ETU004221
- [ ] Simuler une perte de connexion pendant un envoi de formulaire — ETU004221

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 1 (Corbeille et restauration) | Claude | Aide à corriger les erreurs de l'implémentation et à expliquer la suppression logique/définitive, les transactions et les clés étrangères. | Tests d'intégration isolés avec SQLite à partir de `gargote.sql` : rôles, restauration, dépendances, suppressions et journalisation. | Restauration et suppression définitive rendues atomiques avec leur journalisation ; règle de restauration des données liées documentée et vérifiée. |
| Étape 2 (Alertes du tableau de bord) | Copilot | Ajouter les alertes de stock bas et de commandes en retard avec leurs listes filtrées. | Vérification syntaxique PHP et tests SQLite en mémoire sur le seuil de stock, le délai et les filtres correspondants. | Calculs faits côté base de données ; seuil de 5 unités et délai de 30 minutes communs aux alertes et aux filtres. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Aucune réponse de Claude n'a été identifiée comme fausse pendant cette étape. Les propositions ont été confrontées au schéma SQLite et aux tests de restauration et de suppression définitive.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

La suppression logique garde la ligne dans la base et la marque avec `deleted_at`, ce qui permet de la retrouver dans la corbeille. La suppression définitive retire la ligne ; les clés étrangères peuvent l'empêcher si d'autres données en dépendent. Restaurer un élément ne restaure donc pas automatiquement ses données liées.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | — | Étape 2 (alertes de stock bas et commandes en retard, filtres liés, définitions documentées). | Aucune tâche restante pour l'étape 2. | Aucun pour l'étape 2. |
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU004352 — Aliah-hub) | **Étape 1 — Corbeille et restauration** : finaliser et vérifier l'écran, la restauration, la suppression définitive réservée à l'administrateur, leur journalisation et la règle pour les données liées. La base (routes, écran et opérations) est déjà amorcée dans le projet. **Étape 3 — Préférences de l'utilisateur** : ajouter le stockage côté serveur et au schéma SQLite, le choix de langue, les notifications et vérifier la persistance après reconnexion. **Étape 5 — Contrôle qualité final** : vérifier les secrets et les droits des routes, recréer la base, relire les parcours sur téléphone et ordinateur, consigner les fonctions non terminées et lancer les tests critiques si possible. |
| Membre 2 (ETU004221 — sharone-tech) | **Étape 2 — Alertes du tableau de bord** : définir les seuils et critères avec le binôme, réaliser les requêtes SQL pour le stock bas et les commandes en retard, puis afficher les alertes et leurs liens filtrés. **Étape 4 — Gestion de la perte de connexion** : détecter l'état en ligne/hors ligne, afficher le message, conserver la saisie, permettre le nouvel essai et vérifier l'absence de doublons. **Étape 6 — Jalon final et démonstration** : rendre le dépôt et les documents à jour, compléter la note de recherche, et conduire la démonstration des parcours. |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
