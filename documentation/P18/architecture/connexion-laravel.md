# Raccordement de Laravel 12 à Redis Cluster

## Vérification obligatoire avant modification

L'archive transmise ne contient ni `composer.json`, ni `composer.lock`, ni `config/database.php`. On ne peut
pas choisir honnêtement la syntaxe de connexion sans connaître la version et le client réellement installés.

Dans le vrai projet, exécuter :

```powershell
composer show predis/predis
composer show laravel/framework
php -m | Select-String -Pattern 'redis'
Select-String -Path config\database.php -Pattern 'client|clusters|options|default'
```

Conserver les sorties dans le dossier de validation. Ne pas installer simultanément Predis et phpredis sans
raison et ne pas remplacer intégralement `config/database.php` par un exemple générique.

## Paramètres attendus

Le client doit être configuré en mode cluster avec les six seeds :

- `redis-node-7000:6379`
- `redis-node-7001:6379`
- `redis-node-7002:6379`
- `redis-node-7003:6379`
- `redis-node-7004:6379`
- `redis-node-7005:6379`

Ces noms sont accessibles depuis un conteneur raccordé au réseau Docker `mototaxi-redis`. Pour une
application Laravel exécutée directement sous Windows, il faut résoudre le problème des adresses annoncées
par le cluster avant d'utiliser cette configuration.

## Validation de la connexion

Après configuration, exécuter une commande Laravel de test ou un test automatisé qui :

1. réalise `PING` ;
2. écrit une clé `mototaxi:test:{DRV001}:status` ;
3. relit la clé ;
4. vérifie que `CLUSTER KEYSLOT` renvoie le même slot pour les trois clés liées ;
5. vérifie que des clés de conducteurs différents peuvent être lues sans `CROSSSLOT`.

Ne déclarer l'intégration terminée qu'après exécution réelle de ces contrôles.
