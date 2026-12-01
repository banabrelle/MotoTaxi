param(
  [ValidateSet('stop','start')][string]$Action = 'stop',
  [string]$MasterContainer = 'mototaxi-redis-7000'
)
$ErrorActionPreference = 'Stop'
if ($Action -eq 'stop') {
  Write-Warning "Arrêt du nœud $MasterContainer. À utiliser uniquement sur le cluster de TP/test."
  $before = Get-Date
  docker stop $MasterContainer
  if ($LASTEXITCODE -ne 0) { throw 'Impossible d’arrêter le conteneur.' }
  Write-Host "Nœud arrêté à $($before.ToString('o')). Attends la promotion puis contrôle les nœuds depuis un autre maître."
  Write-Host 'Exemple : docker exec mototaxi-redis-7001 redis-cli cluster nodes'
} else {
  docker start $MasterContainer
  if ($LASTEXITCODE -ne 0) { throw 'Impossible de redémarrer le conteneur.' }
  Write-Host "Nœud redémarré à $((Get-Date).ToString('o')). Contrôle CLUSTER NODES et CLUSTER INFO."
}
