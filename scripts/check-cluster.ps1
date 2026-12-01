$ErrorActionPreference = 'Stop'
Write-Host '=== CLUSTER INFO ===' -ForegroundColor Cyan
docker exec mototaxi-redis-7000 redis-cli -p 6379 cluster info
Write-Host '=== CLUSTER NODES ===' -ForegroundColor Cyan
docker exec mototaxi-redis-7000 redis-cli -p 6379 cluster nodes
Write-Host '=== CLUSTER SLOTS ===' -ForegroundColor Cyan
docker exec mototaxi-redis-7000 redis-cli -p 6379 cluster slots
$info = docker exec mototaxi-redis-7000 redis-cli -p 6379 cluster info
if (($info -join "`n") -notmatch 'cluster_state:ok') { throw 'Le cluster n’est pas à l’état OK.' }
if (($info -join "`n") -notmatch 'cluster_slots_assigned:16384') { throw 'Les 16 384 slots ne sont pas tous affectés.' }
Write-Host 'État global OK et 16 384 slots affectés. Vérifie visuellement 3 master + 3 slave dans CLUSTER NODES.' -ForegroundColor Green
