# Note de recherche : Application de gestion Gargote

Binôme : ETU004352 et ETU004221

## Partie A : Fonctionnalités

### Q1. Stocker un mot de passe en sécurité est trop facile à casser.
On ne garde jamais le mot de passe lui-même. On garde son empreinte (hash), calculée avec une méthode lente.

**Notre choix :** `password_hash()` avec Argon2id.

**Sources :**
OWASP, Password Storage Cheat Sheet
Manuel PHP, password_hash

### Q2. Session ou jeton

**Notre choix :** les sessions PHP, car l'application crée les pages côté serveur. On change l'identifiant de session à la connexion.

**Sources :** OWASP (Session Management), MDN, manuel PHP.

**Point ouvert :** l'option `Secure` demande HTTPS. On l'activera au déploiement.

### Q3. Authentification et autorisation
L'authentification, c'est « qui es-tu ? ». L'autorisation, c'est « qu'as-tu le droit de faire ? ». On peut être connecté sans avoir le droit d'entrer quelque part (erreur 403).

**Source :** OWASP (Authorization).

### Q4. Où vérifier les droits
Toujours côté serveur, à chaque requête. Cacher un bouton ne protège pas, car on peut envoyer la requête soi-même.

**Notre choix :** un middleware Flight qui lit le rôle en session et bloque l'accès. Le contrôleur vérifie aussi que la commande appartient bien à l'utilisateur.

**Sources :** OWASP Top 10 (A01), OWASP (Authorization), Flight (Middleware).

### Q5. Une route
Une route relie une adresse (URL + méthode HTTP) à un traitement. Exemple : `GET /clients/12` affiche le client 12.

**Notre choix :** des adresses simples (`/clients`, `/commandes`) écrites dans `routes.php`, avec `Flight::route()` et `Flight::group()`.

**Sources :** MDN (URL), Flight (Routing).

### Q6. Adresse qui n'existe pas
Le serveur répond 404 avec une page claire. On ne renvoie pas en silence vers l'accueil.

**Notre choix :** une page 404 à nous, avec `Flight::map('notFound', ...)`.

**Sources :** MDN (404), Flight (Overriding).

**Point ouvert :** vérifier que le statut reste bien 404.

### Q7. Pagination côté client ou serveur
Côté client, on charge tout puis on coupe : c'est lent quand il y a beaucoup de données. Côté serveur, la base envoie seulement la page demandée (`LIMIT` / `OFFSET`).

**Notre choix :** côté serveur, car les commandes vont augmenter chaque jour.

**Sources :** documentation SQLite (LIMIT/OFFSET), Use The Index, Luke.

**Point ouvert :** le nombre de lignes par page sera choisi après des tests.

### Q8. Trier et filtrer sans tout charger
On laisse la base faire le travail : `WHERE`, `ORDER BY`, `LIMIT`, et des index. On ne colle jamais l'URL dans le SQL.

**Notre choix :** des paramètres dans l'URL (`?q=...&statut=...&page=2`). On utilise des requêtes préparées PDO. Les colonnes de tri viennent d'une liste autorisée.

**Sources :** documentation SQLite (CREATE INDEX), OWASP (SQL Injection).

### Q9. Problème N+1
On fait 1 requête pour la liste, puis 1 requête de plus pour chaque ligne. Cela devient très lent avec beaucoup de données.

**Notre choix :** un seul `JOIN` pour la liste. Pour une commande, 2 requêtes. Jamais de requête dans une boucle.

**Source :** Vlad Mihalcea (N+1).

### Q10. Identifiant qui n'existe pas
On répond 404 avec un message clair. On vérifie d'abord que l'identifiant est bien un nombre.

**Notre choix :** `filter_var($id, FILTER_VALIDATE_INT)`, puis `Flight::notFound()` si rien n'est trouvé.

**Sources :** MDN (404), OWASP (Input Validation).

### Q11. Où valider les données
Des deux côtés. Côté client, c'est pour aller vite. Côté serveur, c'est pour la sécurité, et c'est lui qui décide. La base ajoute des règles en plus (`NOT NULL`, `UNIQUE`...).

**Notre choix :** validation serveur partout, avec une petite classe `Validator`. On utilise `htmlspecialchars()` pour éviter les failles XSS.

**Source :** OWASP (Input Validation).

### Q12. Éviter le double envoi
Le double envoi arrive quand on clique deux fois ou qu'on recharge la page après un POST.

**Notre choix :** après un POST réussi, on redirige (Post/Redirect/Get). On ajoute un jeton secret à usage unique dans le formulaire. On désactive aussi le bouton après le clic.

**Sources :** Wikipedia (PRG), OWASP (CSRF).

**Point ouvert :** trouver une source plus officielle pour PRG.

### Q13. Suppression logique ou définitive
Définitive : la ligne est effacée. Logique : on la cache avec une colonne `deleted_at`, et on peut la restaurer.

**Notre choix :** logique pour les clients et produits, car une commande doit garder son client et son plat. Définitive pour les données sans importance.

**Source :** documentation SQLite (Foreign Key Support).

**Point ouvert :** pas de source dédiée. Ce choix vient de notre analyse.

### Q14. Que devient une donnée liée
La clé étrangère décide : `RESTRICT` refuse la suppression, `CASCADE` supprime aussi les lignes liées, `SET NULL` vide la référence.

**Notre choix :** suppression logique pour client et produit. `CASCADE` seulement de la commande vers ses lignes. On demande confirmation avant de supprimer.

**Source :** documentation SQLite (Foreign Key Support).

### Q15. Indicateurs du tableau de bord
Un indicateur doit aider à décider. Pour une gargote : chiffre d'affaires, nombre de commandes, panier moyen, plats les plus vendus, commandes non payées.

**Notre choix :** 4 ou 5 indicateurs sur une seule page.

**Source :** Stephen Few, *Information Dashboard Design*.

**Point ouvert :** trouver une source sur la restauration.

### Q16. Quel graphique choisir
Évolution dans le temps : courbe. Comparaison : barres. Part d'un total : camembert (avec peu de parts). Pas de 3D.

**Notre choix :** une courbe du chiffre d'affaires sur 30 jours et des barres pour les 5 plats les plus vendus.

**Source :** Data To Viz.

### Q17. Modifications sensibles
Pour changer le mot de passe, l'email ou supprimer le compte, on redemande le mot de passe actuel. Cela protège si quelqu'un utilise le compte à ta place.

**Notre choix :** mot de passe demandé pour le mot de passe et l'email, avec un email d'alerte après un changement de mot de passe.

**Source :** OWASP (Authentication).

### Q18. États d'un écran
Chaque écran a 4 états : chargement, vide, erreur, normal. Les formulaires ont aussi « champ invalide » et « envoi en cours ».

**Notre choix :** un modèle de page réutilisable pour chaque état.

**Sources :** NN/g (10 heuristiques, Empty States).

### Q19. Montrer une erreur sans détail technique
Un message court et clair qui dit quoi faire. Pas de SQL ni de nom de table. Les détails vont dans les journaux du serveur.

**Notre choix :** page d'erreur simple en production, détails seulement en développement.

**Sources :** OWASP (Error Handling), NN/g (Error Messages).

---

## Partie B : Design

### Q20. Persona
Un utilisateur type inventé, basé sur des observations réelles : nom, rôle, buts, problèmes.

**Notre choix :** 3 personas (serveur, gérant, administrateur).

**Source :** NN/g (Personas).

**Point ouvert :** il faut 2 ou 3 entretiens pour les confirmer.

### Q21. Parcours utilisateur
Les étapes qu'un utilisateur suit pour atteindre un but, avec ses actions, ses émotions et ses problèmes.

**Notre choix :** le parcours « le serveur saisit une commande ».

**Source :** NN/g (Journey Mapping).

### Q22. Organiser un menu
On groupe par tâches et avec les mots de l'utilisateur. Peu d'entrées, noms clairs, page courante visible. Le menu change selon le rôle.

**Notre choix :** Tableau de bord, Commandes, Clients, Produits, et Administration seulement pour l'admin.

**Source :** NN/g (Menu Design).

### Q23. Tri par cartes
Des utilisateurs groupent et nomment eux-mêmes des cartes (une carte = une fonction). Cela montre comment ils pensent.

**Notre choix :** un tri ouvert avec 2 ou 3 personnes, sur environ 15 cartes.

**Source :** NN/g (Card Sorting).

### Q24. Charte graphique
Les règles visuelles de la marque : logo, couleurs, polices, icônes, style des images.

**Notre choix :** une charte d'une page : logo, 1 couleur principale, 1 couleur d'accent, 1 police, style des boutons.

**Source :** Wikipédia (Charte graphique).

**Point ouvert :** ajouter un exemple de vraie charte.

### Q25. Grille, espacement, textes
Une grille de 12 colonnes. Des espaces en multiples de 4 ou 8. Peu de niveaux de texte.

**Notre choix :** espaces de 8 px (4, 8, 16, 24, 32), 12 colonnes avec Bootstrap, 4 niveaux de texte.

**Sources :** Material Design 2 (Spacing), Material Design 3 (Typography).

### Q26. Contraste minimal
WCAG demande 4,5:1 pour le texte normal et 3:1 pour le grand texte. Les bordures et icônes demandent 3:1.

**Notre choix :** 4,5:1 minimum partout, vérifié avec un outil.

**Source :** W3C (SC 1.4.3).

### Q27. Taille d'une zone tactile
WCAG 2.2 demande au minimum 24 × 24 px. Le niveau renforcé demande 44 × 44 px.

**Notre choix :** 44 × 44 px pour les boutons principaux, 24 px minimum ailleurs.

**Sources :** W3C (SC 2.5.8 et 2.5.5).

### Q28. Design system
Un ensemble de composants, de règles et de conseils qu'on réutilise pour avoir des écrans pareils.

**Notre choix :** un mini design system : couleurs, textes, espaces et 5 composants (bouton, champ, carte, tableau, message).

**Source :** NN/g (Design Systems 101).

### Q29. États d'un composant
Normal, survol, focus clavier, actif, désactivé, et parfois erreur, chargement, sélectionné. Le focus est important pour le clavier.

**Notre choix :** dessiner ces états pour le bouton et le champ de saisie.

**Source :** Material Design 3 (States).

### Q30. Outils de maquette
Figma, Penpot, Adobe XD, ou papier-crayon. On choisit selon le travail à deux, le navigateur (utile sous Linux), le prototype cliquable et l'export.

**Notre choix :** Penpot ou Figma (à décider), car ils marchent dans le navigateur sous Ubuntu. Croquis papier d'abord.

**Sources :** Penpot, Figma.

**Point ouvert :** vérifier les offres gratuites au début.

### Q31. Tester avec peu d'utilisateurs
On donne des tâches concrètes à environ 5 personnes, une par une. On les laisse parler et on note leurs blocages. Plusieurs petits tests valent mieux qu'un gros.

**Notre choix :** 3 à 5 personnes, 3 tâches (créer un client, saisir une commande, filtrer une liste).

**Source :** NN/g (5 utilisateurs).

**Point ouvert :** relire le chiffre exact sur la page avant de le citer.

---

## À vérifier

Points qui restent à décider plus tard :
- **Q2 (Session)** : activer l'option `Secure` quand le site sera en HTTPS.
- **Q6 (Page 404)** : vérifier que le code renvoyé reste bien `404`.
- **Q7 (Pagination)** : choisir le nombre de lignes par page (15 ou 20) après test.
- **Q12 (Double envoi)** : ajouter une source officielle pour la redirection après POST (PRG).
- **Q13 (Suppression)** : décider comment restaurer un client ou un plat depuis la corbeille.
- **Q15 (Tableau de bord)** : garder 3 chiffres maximum avec la période et 1 graphique ; trouver une source sur la restauration.
- **Q20 (Personas)** : faire 2 ou 3 petits entretiens pour vérifier nos 3 personas.
- **Q24 (Charte graphique)** : ajouter un exemple de vraie charte lors des maquettes.
- **Q30 (Outil de maquette)** : choisir entre Penpot et Figma sur Linux.
- **Q31 (Tests)** : relire le chiffre exact sur le site NN/g avant l'oral.

- Le début de la note dit « SQLite », mais les points ouverts parlent de « MySQL ou PostgreSQL », et Q7, Q8, Q13 et Q14 citent la documentation PostgreSQL. Choisir une base et garder la même partout.
- La note parle d'une gargote, alors que le PDF joint est le cahier des charges d'une boutique de chaussures. Vérifier que c'est le bon PDF.
