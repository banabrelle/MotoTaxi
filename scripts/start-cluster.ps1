$ErrorActionPreference = 'Stop'
Write-Host 'Démarrage des six nœuds Redis et initialisation du cluster...' -ForegroundColor Cyan
docker compose up -d redis-node-7000 redis-node-7001 redis-node-7002 redis-node-7003 redis-node-7004 redis-node-7005
if ($LASTEXITCODE -ne 0) { throw 'Échec du démarrage des nœuds Redis.' }
docker compose run --rm redis-cluster-init
if ($LASTEXITCODE -ne 0) { throw 'Échec de l’initialisation Redis Cluster. Consulte docker compose logs.' }
Write-Host 'Cluster démarré. Exécute .\scripts\check-cluster.ps1.' -ForegroundColor Green
