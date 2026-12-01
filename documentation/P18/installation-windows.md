# Installation Redis Cluster sous Windows 11 / PowerShell

## 1. Prérequis

- Docker Desktop démarré en mode Linux containers.
- Docker Compose v2 (`docker compose version`).
- PowerShell 7 ou Windows PowerShell 5.1.
- Ports hôtes 7000–7005 et 17000–17005 disponibles.

## 2. Démarrer

Depuis le dossier qui contient `docker-compose.yml` :

```powershell
docker compose config
docker compose pull
.\scripts\start-cluster.ps1
```

`docker compose config` valide la syntaxe du manifeste avant de démarrer les conteneurs.

## 3. Vérifier

```powershell
.\scripts\check-cluster.ps1
docker compose ps
docker compose logs redis-cluster-init
```

Il faut observer `cluster_state:ok`, `cluster_slots_assigned:16384`, trois maîtres et trois répliques.

## 4. Tester un hash tag

```powershell
docker exec mototaxi-redis-7000 redis-cli cluster keyslot 'driver:{DRV001}:status'
docker exec mototaxi-redis-7000 redis-cli cluster keyslot 'driver:{DRV001}:last_seen'
docker exec mototaxi-redis-7000 redis-cli cluster keyslot 'lock:driver:{DRV001}'
```

Les trois numéros doivent être identiques.

## 5. Arrêter / redémarrer sans effacer les données

```powershell
docker compose stop
docker compose start
```

Ne pas utiliser `docker compose down -v` sans sauvegarde et accord : cette commande efface les volumes nommés.

## Problème fréquent : application Windows hors réseau Docker

Le cluster annonce ses nœuds sous forme de noms DNS Docker. Un client lancé directement sous Windows peut
ne pas résoudre ces noms lors des redirections Cluster. Dans ce cas, ne change pas au hasard les adresses
annoncées : exécute l'application Laravel dans un conteneur connecté au réseau Docker, ou conçois une
configuration d'annonce accessible depuis l'hôte après test. Cette décision dépend de la structure réelle du
projet Laravel, absente de l'archive transmise.
