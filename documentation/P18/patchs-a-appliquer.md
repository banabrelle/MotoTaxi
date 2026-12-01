# Fichiers à fusionner dans le projet Laravel

## Correctifs inclus

| Fichier du pack | Destination Laravel | Motif |
|---|---|---|
| `patch/app/Support/Redis/RedisKeys.php` | `app/Support/Redis/RedisKeys.php` | Hash tags `{id}` pour colocaliser statut, last_seen et verrou du conducteur |
| `patch/app/Support/Redis/RedisStore.php` | `app/Support/Redis/RedisStore.php` | Évite MGET/DEL multi-clés cross-slot en mode Cluster |
| `patch/config/mototaxi.php` | `config/mototaxi.php` | Ajoute un indicateur explicite d'activation cluster |

## Procédure PowerShell prudente

Dans le dossier racine du vrai projet Laravel, après sauvegarde Git :

```powershell
Copy-Item .\app\Support\Redis\RedisKeys.php .\app\Support\Redis\RedisKeys.php.before-cluster
Copy-Item .\app\Support\Redis\RedisStore.php .\app\Support\Redis\RedisStore.php.before-cluster
Copy-Item .\config\mototaxi.php .\config\mototaxi.php.before-cluster
```

Comparer ensuite les fichiers du dossier `patch` avec les fichiers existants. Fusionner les modifications,
puis exécuter :

```powershell
php -l app\Support\Redis\RedisKeys.php
php -l app\Support\Redis\RedisStore.php
php -l config\mototaxi.php
php artisan optimize:clear
php artisan test
```

Le remplacement complet de `config/mototaxi.php` est acceptable uniquement si le fichier réel correspond à
celui de l'archive auditée. Sinon, ajouter seulement la clé `redis_cluster_enabled`.

## Modifications qui restent volontairement non automatisées

- `config/database.php` : absent de l'archive ; le configurer après inspection du vrai fichier et des versions Predis/phpredis.
- `composer.json` / `composer.lock` : absents ; ne pas changer les dépendances sans les examiner.
- `LoadTestSeeder.php` : le générateur fourni est incomplet pour 2 000 conducteurs/300 000 courses et utilise des tirages aléatoires ; son remplacement complet nécessite de valider les types d'identifiants, champs requis et modèles réellement installés. Ne pas injecter un seeder générique qui risque de créer des documents invalides.
- `StatisticsService.php` : les méthodes existantes ne doivent pas être remplacées ; ajouter les analyses manquantes après validation des champs BSON réels.
