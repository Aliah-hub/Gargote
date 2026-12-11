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
| 3 | Préférences de l'utilisateur | ETU004352 | Terminé | 2026-12-11 |
| 4 | Gestion de la perte de connexion | ETU004221 | Terminé | 2026-12-11 |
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
| Table des préférences (par exemple `preferences_utilisateur`) ajoutée au schéma | [x] | 2026-12-11 | ETU004352 |
| Choix de la langue (français et malgache pour les libellés principaux) | [x] | 2026-12-11 | ETU004352 |
| Activation et désactivation des notifications du tableau de bord | [x] | 2026-12-11 | ETU004352 |
| Préférences enregistrées côté serveur | [x] | 2026-12-11 | ETU004352 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 2026-12-11 | ETU004352 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Les textes en français et en malgache sont regroupés dans `app/utils/Traduction.php`. Cela évite de répéter les traductions dans plusieurs fichiers.
Chaque utilisateur peut enregistrer ses préférences dans `preferences_utilisateur`.
Les notifications permettent d'afficher ou de cacher les alertes concernant les stocks et les commandes sur le tableau de bord.
---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Attribué à / réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 2026-12-11 | ETU004221 |
| Saisie du formulaire conservée après l'échec | [x] | 2026-12-11 | ETU004221 |
| Bouton pour réessayer | [x] | 2026-12-11 | ETU004221 |
| Détection de l'état en ligne ou hors ligne | [x] | 2026-12-11 | ETU004221 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 2026-12-11 | ETU004221 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Le formulaire de création de commande est essayé avec le réseau désactivé dans les outils du navigateur.
Le message hors ligne apparaît, les champs restent remplis et le nouvel essai peut être lancé après reconnexion.
La clé unique d'envoi permet de retrouver la commande si le premier envoi avait déjà été enregistré.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si le serveur enregistre une commande mais que la réponse se perd, l'utilisateur peut penser que l'envoi a échoué.
Le formulaire réessaie avec la même clé, enregistrée une seule fois grâce à un index unique dans la base.
Le serveur renvoie alors la commande déjà créée au lieu d'en créer une deuxième.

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

Claude a été utilisé pour comprendre les notions et corriger les erreurs. 

| Étape | Outil utilisé | Aide demandée | Vérification effectuée | Résultat |
|---|---|---|---|---|
| Étape 1 (Corbeille et restauration) | Claude | Comprendre les erreurs, les suppressions et la restauration. | Tests SQLite sur les suppressions, la restauration et le journal. | Erreurs corrigées et règles de suppression comprises. |
| Étape 2 (Alertes du tableau de bord) | Claude | Comprendre les alertes et vérifier leurs seuils et filtres. | Tests PHP et SQLite sur les seuils et les filtres. | Aucune incohérence trouvée. |
| Étape 3 (Préférences de l'utilisateur) | Claude | Comprendre les préférences, la langue et les alertes, et corriger les erreurs. | Tests PHP et SQLite sur l'enregistrement des préférences et des alertes. | Erreurs corrigées et fonctionnement vérifié. |
| Étape 4 (Perte de connexion) | Copilot | Ajouter un retour hors ligne, conserver le formulaire et empêcher les doublons lors d'un nouvel essai. | Vérification syntaxique PHP et test SQLite d'un nouvel envoi avec la même clé. | Le formulaire reste rempli en cas de panne réseau ; la même clé retrouve une seule commande. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Aucune réponse de Claude n'a été identifiée comme fausse. Les explications ont été vérifiées avec le schéma SQLite et les tests.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

La suppression logique marque une ligne avec `deleted_at` et permet de la restaurer. La suppression définitive retire la ligne. Les données liées ne sont pas restaurées automatiquement.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | — | Étape 2 (alertes de stock bas et commandes en retard, filtres liés, définitions documentées). | Aucune tâche restante pour l'étape 2. | Aucun pour l'étape 2. |
| 2026-12-11 | — | Étape 3 (préférences persistées, langue française/malgache et activation des alertes du tableau de bord). | Étapes 4 à 6. | Aucun pour l'étape 3. |
| 2026-12-11 | — | Étape 4 (retour hors ligne, saisie conservée, nouvel essai et clé anti-doublon pour les commandes). | Aucune tâche restante pour l'étape 4. | Aucun pour l'étape 4. |
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU004352 — Aliah-hub) | **Étape 1 — Corbeille et restauration** : finaliser et vérifier l'écran, la restauration, la suppression définitive réservée à l'administrateur, leur journalisation et la règle pour les données liées. La base (routes, écran et opérations) est déjà amorcée dans le projet. **Étape 3 — Préférences de l'utilisateur (terminée)** : stockage côté serveur dans `preferences_utilisateur`, choix de langue français/malgache et activation/désactivation des alertes du tableau de bord, avec persistance après reconnexion. **Étape 5 — Contrôle qualité final** : vérifier les secrets et les droits des routes, recréer la base, relire les parcours sur téléphone et ordinateur, consigner les fonctions non terminées et lancer les tests critiques si possible. |
| Membre 2 (ETU004221 — sharone-tech) | **Étape 2 — Alertes du tableau de bord** : définir les seuils et critères avec le binôme, réaliser les requêtes SQL pour le stock bas et les commandes en retard, puis afficher les alertes et leurs liens filtrés. **Étape 4 — Gestion de la perte de connexion** : détecter l'état en ligne/hors ligne, afficher le message, conserver la saisie, permettre le nouvel essai et vérifier l'absence de doublons. **Étape 6 — Jalon final et démonstration** : rendre le dépôt et les documents à jour, compléter la note de recherche, et conduire la démonstration des parcours. |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
