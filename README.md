# Jokalante Réclamation

Application web de gestion et de suivi des réclamations clients, construite avec Laravel 8.

## Fonctionnalités

- Création et suivi des réclamations avec un numéro de ticket unique.
- Gestion des statuts, catégories, priorités, notes internes et assignations.
- Tableau de bord, répertoire clients, alertes SLA, rapports et export CSV.
- Comptes avec trois rôles : Super Admin, Agent et Demandeur.
- Journal d’audit des principales opérations métier.
- Envoi d’un e-mail de bienvenue lors de la création d’un compte.

### Rôles

- **Super Admin** : accès à toutes les réclamations, gestion de l’équipe, assignations, rapports, exports et journal d’audit.
- **Agent** : accès aux réclamations qui lui sont assignées; peut traiter les tickets et en créer.
- **Demandeur** : peut créer des réclamations et consulter uniquement celles qu’il a créées. Il ne peut pas définir leur priorité ni leur assignation. La priorité est fixée par défaut à « Moyenne » et le statut à « En attente ».

Les alertes SLA concernent les réclamations ouvertes de priorité « Haute » ou « Critique ».

## Prérequis

- PHP compatible avec les dépendances du projet (`^7.3` ou `^8.0`) et les extensions Laravel requises.
- Composer.
- MySQL ou MariaDB. Le code utilise des fonctions et instructions propres à MySQL.
- Serveur web Apache (par exemple MAMP) ou serveur de développement PHP.
- Node.js et npm uniquement si les ressources front-end doivent être recompilées.

## Installation locale

Depuis le dossier du projet :

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Modifiez ensuite `.env` et renseignez au minimum la connexion à la base de données :

```env
APP_NAME="Jokalante Réclamation"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=suivies_plaintes
DB_USERNAME=root
DB_PASSWORD=
```

Créez la base de données dans MySQL/MariaDB, puis exécutez les migrations :

```powershell
php artisan migrate
```

Le projet ne crée pas automatiquement de compte administrateur : le seeder est vide. Un compte **Super Admin** doit être provisionné de manière sécurisée avant la première connexion et la création des comptes depuis l’interface **Équipe**.

### Démarrer l’application

Pour un essai local, vous pouvez utiliser le serveur de développement Laravel :

```powershell
php artisan serve
```

Ouvrez ensuite l’adresse indiquée par Artisan, généralement `http://127.0.0.1:8000`.

Avec MAMP/Apache, configurez le document root du site sur le dossier `public` du projet et vérifiez que la réécriture d’URL Apache est activée. Ne publiez pas le dossier racine du projet comme document root.

### Ressources front-end

Les fichiers nécessaires sont déjà disponibles dans `public/assets`. Pour les recompiler après une modification des sources front-end :

```powershell
npm install
npm run dev
```

Pour produire les ressources optimisées :

```powershell
npm run prod
```

## Configuration des e-mails

Les nouveaux comptes reçoivent un e-mail de bienvenue avec le lien de connexion, sans mot de passe. Configurez les paramètres SMTP de votre fournisseur dans `.env` :

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.votre-fournisseur.com
MAIL_PORT=587
MAIL_USERNAME=votre-adresse@exemple.com
MAIL_PASSWORD="votre-mot-de-passe-smtp"
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=votre-adresse@exemple.com
MAIL_FROM_NAME="Jokalante Réclamation"
```

Les valeurs de `.env.example` (`mailhog`, port `1025`) sont destinées au développement et ne suffisent pas à envoyer des e-mails réels. Après un changement de configuration :

```powershell
php artisan config:clear
```

Ne partagez pas le fichier `.env` et ne commitez jamais ses secrets.

## Vérifications et commandes utiles

Les tests utilisent une base MySQL séparée, `suivies_plaintes_test`. Créez-la avant leur première exécution; ne configurez jamais PHPUnit sur la base de l’application.

```powershell
mysql -u root -e "CREATE DATABASE suivies_plaintes_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan route:list
php artisan migrate:status
php artisan test
```

`RefreshDatabase` peut réinitialiser les tables de la base de test. L’application elle-même utilise MySQL/MariaDB.

## Structure du projet

- `app/Http/Controllers` : logique des pages, réclamations et comptes.
- `app/Models` : modèles Eloquent.
- `database/migrations` : structure de la base de données.
- `resources/views` : vues Blade.
- `public/assets` : ressources CSS, JavaScript et images publiques.
- `routes/web.php` : routes web de l’application.

## Licence

Ce dépôt contient l’application Jokalante Réclamation et s’appuie sur Laravel. Vérifiez les licences des dépendances dans `composer.json` et `package.json`.
