# Pack d'intégration Laravel 12 + Redis Cluster + MongoDB (Windows / Docker Desktop)

Ce pack ajoute Laravel au réseau Docker `mototaxi-redis` afin que Predis puisse suivre les redirections des six nœuds Redis Cluster.

## Fichiers

- `Dockerfile` : image PHP 8.2 avec mbstring, zip, pcntl et l'extension MongoDB.
- `.dockerignore` : évite d'intégrer le `.env` et le `vendor` Windows dans l'image.
- `docker-compose.yml` : conserve les six nœuds Redis et ajoute le service `laravel`.
- `config/database.php` : conserve les connexions Laravel/MongoDB et ajoute les listes de nœuds Redis Cluster.
- `config/mototaxi.php` : ajoute le drapeau de configuration `redis_cluster_enabled`.

## Avant de remplacer les fichiers

Dans `C:\Users\User\Desktop\MotoTaxi`, fais une sauvegarde :

```powershell
Copy-Item .\docker-compose.yml .\docker-compose.yml.bak
Copy-Item .\config\database.php .\config\database.php.bak
```

Extrais le contenu du ZIP dans la racine du projet en conservant les dossiers (`config`). Le pack remplace `docker-compose.yml`, `config/database.php` et `config/mototaxi.php` ; les deux fichiers de configuration ont été reconstruits à partir des contenus fournis dans cette conversation.

Le fichier `docker-compose.yml` du pack reprend les six nœuds et leurs volumes nommés existants. Ne lance jamais `docker compose down -v`.

## MongoDB installé sur Windows

Le service Laravel dans Docker se connectera à MongoDB via `host.docker.internal:27017`.

Le serveur MongoDB doit écouter sur une interface accessible depuis Docker. La commande initiale `--bind_ip 127.0.0.1` n'autorise que les connexions locales Windows.

1. Dans la fenêtre où `mongod` fonctionne actuellement, appuie sur `Ctrl+C` pour arrêter proprement le serveur.
2. Ouvre PowerShell **en tant qu'administrateur** et ajoute une règle limitée au sous-réseau Docker observé pour `mototaxi-redis` (172.19.0.0/16) :

```powershell
New-NetFirewallRule -DisplayName "MotoTaxi MongoDB Docker" -Direction Inbound -Action Allow -Protocol TCP -LocalPort 27017 -RemoteAddress 172.19.0.0/16 -Profile Any
```

3. Relance MongoDB en conservant le même dossier de données utilisé précédemment :

```powershell
mongod --dbpath "C:\data\db" --port 27017 --bind_ip_all
```

Garde cette fenêtre ouverte. La règle de pare-feu limite l'autorisation entrante au sous-réseau Docker. Ne crée pas de règle générale qui ouvre le port 27017 à tout le réseau local ou à Internet. Pour un environnement partagé ou de production, active aussi l'authentification MongoDB.

> Cette instruction suppose que le serveur a bien été démarré avec `--dbpath C:\data\db`, comme dans la commande de démarrage utilisée précédemment. Ne change pas de dossier de données.

## Configuration Laravel Redis

Le `config/database.php` de ce pack définit les connexions `clusters.default` et `clusters.cache`, avec les six noms DNS Docker et la base logique 0. Laravel documente les connexions sous la clé `clusters` pour Redis Cluster ; Predis est utilisé via `REDIS_CLIENT=predis`.

Le service Compose fournit les variables nécessaires, dont :

- `DB_URI=mongodb://host.docker.internal:27017`
- `REDIS_CLIENT=predis`
- `REDIS_CLUSTER=redis`
- `MOTOTAXI_REDIS_CLUSTER_ENABLED=true`

Le `.env` présent dans le projet est monté dans le conteneur. Il doit contenir une valeur `APP_KEY` valide.

## Construction et démarrage

Depuis la racine du projet :

```powershell
docker compose config
docker compose up -d --build laravel
```

L'application sera disponible sur :

```text
http://localhost:8000
```

## Vérification groupée

```powershell
docker compose exec laravel php -v
docker compose exec laravel php -m
docker compose exec laravel php artisan --version
docker compose exec laravel php artisan about
```

Pour afficher les journaux Laravel :

```powershell
docker compose logs -f laravel
```

## Important

- Le pack ne supprime aucun volume Redis.
- Ne lance pas `docker compose down -v`.
- Le service `redismototaxi` sur le port 6379 n'est pas supprimé ; Laravel utilise explicitement les six noms de services Redis Cluster sur le réseau Docker.
- La connexion MongoDB est conservée sur le serveur Windows existant ; aucune nouvelle base MongoDB n'est créée.
- Le Dockerfile utilise `composer.lock` et exécute `composer install`, pas `composer update`.
