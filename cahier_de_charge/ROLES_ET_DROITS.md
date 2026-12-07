# Les rôles et les droits

Dans l'application, il y a **4 rôles**. Chaque rôle a des droits précis.

## 1. Qui sont les 4 rôles ?

| Rôle en base | Nom simple | Qui est-ce ? |
|---|---|---|
| `visiteur` | Visiteur | Une personne qui n'est pas connectée. Elle voit seulement la page de connexion et d'inscription. |
| `utilisateur` | Serveur | Un employé qui prend les commandes des clients. |
| `gestionnaire` | Gérant | Le chef de la gargote. Il gère la carte, les clients, toutes les commandes et voit les chiffres. |
| `administrateur` | Admin | La personne qui gère les comptes, les rôles et regarde le journal des actions. |

## 2. Qui peut faire quoi ?

| Action | Visiteur | Serveur (`utilisateur`) | Gérant (`gestionnaire`) | Admin (`administrateur`) |
|---|---|---|---|---|
| **Compte et connexion** | | | | |
| S'inscrire et se connecter | Oui | — | — | — |
| Se déconnecter | Non | Oui | Oui | Oui |
| Changer son nom ou son mot de passe | Non | Oui | Oui | Oui |
| **Clients** | | | | |
| Voir la liste et la fiche d'un client | Non | Oui | Oui | Oui |
| Ajouter ou modifier un client | Non | Oui | Oui | Oui |
| Supprimer un client | Non | Non | Oui | Oui |
| **Plats et catégories** | | | | |
| Voir la liste des plats et catégories | Non | Oui | Oui | Oui |
| Ajouter, modifier ou supprimer un plat | Non | Non | Oui | Oui |
| **Commandes** | | | | |
| Voir ses propres commandes | Non | Oui | Oui | Oui |
| Voir les commandes de tous les serveurs | Non | Non | Oui | Oui |
| Créer une commande | Non | Oui | Oui | Oui |
| Modifier une commande | Non | Seulement les siennes | Oui | Oui |
| Annuler ou supprimer une commande | Non | Non | Oui | Oui |
| **Tableau de bord et Admin** | | | | |
| Voir le tableau de bord (chiffres) | Non | Non | Oui | Oui |
| Gérer les comptes et les rôles | Non | Non | Non | Oui |
| Voir la corbeille et restaurer | Non | Non | Oui | Oui |
| Voir le journal des actions | Non | Non | Non | Oui |

## 3. Règles importantes de sécurité

- **On vérifie toujours côté serveur** : cacher un bouton ne suffit pas. Le serveur bloque toute action interdite avec une erreur **403**.
- **Un serveur ne voit que ses commandes** : s'il change le numéro dans l'adresse (par exemple `/commandes/13`), le serveur lui refuse l'accès.
- **Personne ne peut changer son propre rôle** : le champ `role` est interdit dans la page de profil. Seul l'admin peut changer le rôle d'un compte.
