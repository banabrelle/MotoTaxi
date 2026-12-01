# Architecture Redis Cluster P18 (E3)

## Topologie attendue

Six processus Redis 7.4 : trois maîtres et trois répliques. Redis Cluster distribue 16 384 hash slots entre
les maîtres. Une réplique est associée à chaque maître. Le service d'initialisation Compose lance
`redis-cli --cluster create ... --cluster-replicas 1`.

## Clés et hash tags

Les clés d'un même conducteur utilisent le même hash tag :

- `driver:{DRV001}:status`
- `driver:{DRV001}:last_seen`
- `lock:driver:{DRV001}`

Redis calcule le slot à partir du texte entre accolades. Ces trois clés sont donc colocalisées et peuvent être
utilisées ensemble dans une opération multi-clés/Lua qui les référence explicitement.

La clé `drivers:geo` est un index GEO global unique. Elle est affectée à un seul slot et donc à un seul maître.
Le cluster ne répartit pas automatiquement les membres d'une même clé GEO entre les trois maîtres. Cette
limite doit être mesurée et signalée dans le rapport ; le cluster apporte la distribution des autres clés, mais
cet index GEO global peut devenir un point chaud. Une partition géographique par cellules peut être étudiée
plus tard, après validation fonctionnelle, sans introduire prématurément de complexité.

## CROSSSLOT

`MGET key1 key2 ...` et `DEL key1 key2 ...` échouent si les clés sont réparties sur plusieurs slots. Le patch
fourni remplace ces opérations par des `GET`/`DEL` individuels, compatibles avec le routage par clé mais plus
coûteux en aller-retours. Il s'agit d'un correctif de sûreté initial ; une optimisation par regroupement des
clés par slot pourra être réalisée après mesure.

## Limite de découverte des nœuds

Un client Redis Cluster reçoit les adresses annoncées par les nœuds. Dans ce Compose, les noms
`redis-node-7000` à `redis-node-7005` sont résolus dans le réseau Docker. L'application Laravel doit donc
être sur ce réseau, ou disposer d'une stratégie d'annonce/routage adaptée à Windows. Se connecter depuis
Windows à `localhost:7000` ne suffit pas nécessairement : les redirections vers les noms Docker peuvent être
inaccessibles depuis l'hôte.

## Persistance et disponibilité

Chaque nœud active AOF. Les volumes Docker conservent les données entre redémarrages. Cette configuration
est destinée au TP et ne constitue pas à elle seule une politique de sauvegarde ou de sécurité de production.
