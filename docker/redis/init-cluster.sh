#!/bin/sh

set -eu

echo "Verification de l'etat du Redis Cluster..."

if redis-cli -h redis-node-7000 -p 6379 cluster info 2>/dev/null | grep -q "cluster_state:ok"; then

    echo "Redis Cluster est deja initialise."

else

    echo "Initialisation des six noeuds Redis..."

    redis-cli --cluster create \
        redis-node-7000:6379 \
        redis-node-7001:6379 \
        redis-node-7002:6379 \
        redis-node-7003:6379 \
        redis-node-7004:6379 \
        redis-node-7005:6379 \
        --cluster-replicas 1 \
        --cluster-yes

fi

echo "Verification finale..."

redis-cli -h redis-node-7000 -p 6379 cluster info

echo "Initialisation terminee."