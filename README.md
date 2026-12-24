# Budget

Application web de suivi de budget personnel, mois par mois : revenus, dépenses, épargne et solde restant. Elle est prévue pour un **usage local**, sur son propre ordinateur.

![Capture de l'application avec des données fictives](docs/capture.png)

*Les montants de la capture sont fictifs.*

## Fonctionnalités

- Ajout d'une opération : type (revenu, dépense, épargne), catégorie, montant, date et description facultative.
- Suppression d'une opération, après confirmation.
- Choix du mois affiché.
- Solde du mois : revenus, moins les dépenses, moins l'épargne.
- Graphique des dépenses par catégorie, trié par montant, avec la part de chacune.
- 18 catégories créées au premier démarrage, modifiables dans [db/init.sql](db/init.sql) avant celui-ci.
- Affichage en français, sur ordinateur et sur téléphone (petits écrans).

## Technologies

| Partie | Outils |
|---|---|
| Interface | Vue 3, Vite 8, Tailwind CSS 3, police IBM Plex Sans (installée avec npm) |
| API | PHP 8.5 (FPM), PDO |
| Base de données | MySQL 9.7 (LTS) |
| Serveur web | Nginx |
| Environnement | Docker Compose (Node 26 pour l'interface) |

## Fonctionnement

```
                 1. charge la page
   Navigateur  ───────────────────►  Vite (Vue)        localhost:5173
       │
       │         2. lit, ajoute, supprime (JSON)
       └──────────────────────────►  Nginx             localhost:8000
                                       │
                                       ▼
                                     PHP (API)
                                       │
                                       ▼
                                     MySQL             (volume Docker)
```

Vite sert la page. Ensuite, c'est le navigateur qui appelle directement l'API.

```
api/      API PHP (categories.php, transactions.php)
client/   interface Vue
db/       schéma et catégories de départ
nginx/    configuration du serveur web
php/      image PHP avec l'extension MySQL
docs/     capture d'écran
```

## Prérequis

- [Docker](https://docs.docker.com/get-docker/) avec Docker Compose. Testé sous Windows 11 avec Docker Desktop.
- Les ports **5173** et **8000** libres.
- Une connexion internet au premier démarrage, pour télécharger les images et les dépendances.

Il n'est pas nécessaire d'installer Node, PHP ou MySQL.

## Installation

1. Copier le fichier d'exemple, à la racine du projet :

   ```
   cp .env.example .env
   ```

2. Ouvrir `.env` et choisir ses propres mots de passe. Pour éviter les problèmes de lecture, n'utiliser que des lettres, des chiffres, `-` et `_`.

3. Démarrer :

   ```
   docker compose up
   ```

Le premier démarrage construit l'image PHP, installe les dépendances et crée la base. Il faut attendre que la base soit prête : si la page s'affiche sans catégories, la recharger après quelques instants.

**Les mots de passe ne sont lus qu'à la création de la base.** Les modifier ensuite dans `.env` ne change pas ceux d'une base existante, et l'application ne peut alors plus s'y connecter.

## Adresses

| Adresse | Contenu |
|---|---|
| http://localhost:5173 | L'application |
| http://localhost:8000/categories.php | API : liste des catégories |
| http://localhost:8000/transactions.php | API : liste des opérations |

## Arrêt et redémarrage

- `Ctrl+C` dans le terminal, ou `docker compose stop`, arrête l'application.
- `docker compose up` la redémarre. Avec `docker compose up -d`, elle tourne en arrière-plan.
- `docker compose down` supprime les conteneurs. **Les données sont conservées.**

## Sauvegarde

Application démarrée, ces deux commandes écrivent la base dans `sauvegarde.sql`, dans le dossier parent du projet :

```
docker compose exec db sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysqldump -uroot --set-gtid-purged=OFF --databases budget_app -r /tmp/sauvegarde.sql'
docker compose cp db:/tmp/sauvegarde.sql ../sauvegarde.sql
```

Pour restaurer (le contenu actuel de la base est remplacé) :

```
docker compose cp ../sauvegarde.sql db:/tmp/sauvegarde.sql
docker compose exec db sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot < /tmp/sauvegarde.sql'
```

Ce fichier contient vos données : ne pas le publier.

## Remise à zéro

> [!WARNING]
> `docker compose down -v` **efface définitivement la base**, donc toutes les opérations enregistrées. Faire une sauvegarde avant.

```
docker compose down -v
docker compose up
```

La base est recréée vide, avec les catégories de départ.

## Sécurité et limites

**Il n'y a aucune authentification.** Ne pas mettre cette application en ligne ni l'exposer sur un réseau.

Ce qui est en place :

- Seuls les ports 5173 et 8000 sont ouverts, et uniquement sur `127.0.0.1`. MySQL et PHP ne sont pas publiés.
- L'API refuse les requêtes venant d'un autre site, et n'accepte les écritures que depuis l'interface.
- Nginx refuse les noms d'hôte autres que `localhost` et `127.0.0.1`.
- Les requêtes SQL avec saisie sont préparées et les données sont vérifiées.
- Les messages d'erreur ne montrent pas de détail technique ; il reste dans les journaux (`docker compose logs`).
- Les mots de passe sont dans `.env`, exclu de git.

Limites :

- Un programme lancé sur le même ordinateur peut utiliser l'API : le contrôle d'origine ne protège que contre les autres sites.
- Les échanges se font en HTTP, avec le serveur de développement de Vite.
- On ne peut pas modifier une opération, ni gérer les catégories depuis l'interface.
- Les adresses `localhost:5173` et `localhost:8000` sont écrites dans le code : changer de port demande de le modifier.
- Si le champ « Mois » est vidé, les totaux portent sur toutes les opérations.
- Il n'y a pas de tests automatisés dans le projet.

## Licence

[MIT](LICENSE) © 2026 Riyad Ayoub
