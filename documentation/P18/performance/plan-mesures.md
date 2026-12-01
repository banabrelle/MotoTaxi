# Plan de mesures de performance (E8)

Aucune valeur de performance n'est préremplie : les résultats doivent provenir de la machine de TP.

## Protocole général

1. Utiliser le même jeu de données et la même machine pour les comparaisons.
2. Réchauffer les caches avec quelques exécutions non comptabilisées.
3. Effectuer au moins 10 exécutions mesurées par requête.
4. Rapporter la médiane, le minimum et le maximum.
5. Capturer le plan d'exécution et le nombre de documents/clefs examinés.
6. Ne pas comparer une base vide avec une base chargée.

## MongoDB — historique conducteur

Avant création de l'index ciblé, sur une base de test :

```javascript
db.trips.find({ driver_id: "DRV001", status: "completed" })
  .sort({ completed_at: -1 }).explain("executionStats")
```

Index ciblé à vérifier dans `MongoSchema.php` :

```javascript
db.trips.createIndex({ driver_id: 1, completed_at: -1 }, { name: "trips_driver_completed" })
```

Rejouer exactement la même requête et comparer `executionTimeMillis`, `totalDocsExamined`,
`totalKeysExamined` et `winningPlan`. L'index existe déjà dans le schéma inspecté : l'essai « avant » doit
être réalisé sur une copie de test sans cet index, jamais en supprimant un index de production.

## MongoDB — courses par quartier et période

```javascript
db.trips.find({ status: "completed", "pickup_neighborhood_snapshot.code": "NBH01", completed_at: { $gte: ISODate("2026-11-01T00:00:00Z") } })
  .explain("executionStats")
```

Vérifier l'index `trips_pickup_hood` et les champs réellement stockés dans les documents.

## Redis — proximité

Mesurer séparément :
- temps de `GEOSEARCH` côté Redis ;
- temps applicatif complet, incluant les lectures d'état et de fraîcheur ;
- nombre de conducteurs candidats et nombre de conducteurs finalement retenus.

## Tableau de résultats à remplir

| Requête | Scénario | Médiane ms | Min ms | Max ms | Docs examinés | Keys examinées | Plan |
|---|---|---:|---:|---:|---:|---:|---|
| Historique conducteur | Sans index ciblé | À mesurer | À mesurer | À mesurer | À mesurer | À mesurer | À capturer |
| Historique conducteur | Avec index | À mesurer | À mesurer | À mesurer | À mesurer | À mesurer | À capturer |
| Courses quartier/période | Sans index ciblé | À mesurer | À mesurer | À mesurer | À mesurer | À mesurer | À capturer |
| Courses quartier/période | Avec index | À mesurer | À mesurer | À mesurer | À mesurer | À mesurer | À capturer |
| Recherche GEO | Redis Cluster | À mesurer | À mesurer | À mesurer | n/a | n/a | n/a |
