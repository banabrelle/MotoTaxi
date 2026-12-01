#!/usr/bin/env bash
set -euo pipefail

echo '1/4 - État du cluster'
docker exec mototaxi-redis-7000 redis-cli cluster info

echo '2/4 - Nœuds du cluster'
docker exec mototaxi-redis-7000 redis-cli cluster nodes

echo '3/4 - Test hash tags : les trois clés doivent partager le même slot'
docker exec mototaxi-redis-7000 redis-cli cluster keyslot 'driver:{DRV001}:status'
docker exec mototaxi-redis-7000 redis-cli cluster keyslot 'driver:{DRV001}:last_seen'
docker exec mototaxi-redis-7000 redis-cli cluster keyslot 'lock:driver:{DRV001}'

echo '4/4 - Test d’écriture/lecture routée'
docker exec mototaxi-redis-7000 redis-cli -c set 'driver:{DRV001}:status' available
docker exec mototaxi-redis-7000 redis-cli -c get 'driver:{DRV001}:status'
