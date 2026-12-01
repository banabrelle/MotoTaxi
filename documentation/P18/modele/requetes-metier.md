# MotoTaxi — requêtes métier (E2)

Les exemples utilisent les noms de collections et de champs du modèle documentaire fourni. Les identifiants
et dates sont à adapter aux types BSON réellement enregistrés par les modèles Laravel.

## Q1 — Conducteurs disponibles à moins de 1 km

**Objectif :** proposer au client les conducteurs proches, libres et dont la position est récente.

Redis : `GEOSEARCH drivers:geo FROMLONLAT <longitude> <latitude> BYRADIUS 1 km WITHDIST WITHCOORD ASC`.
Le backend filtre ensuite `status=available`, contrôle `last_seen`, puis vérifie dans MongoDB que le compte
est actif et que le conducteur est validé. La position seule ne prouve jamais la disponibilité.

## Q2 — Course en cours d'un client

```javascript
db.trips.find({ client_id: "USR001", status: { $in: ["accepted", "in_progress"] } })
  .sort({ requested_at: -1 }).limit(1)
```

Index recommandé : `{ client_id: 1, status: 1, requested_at: -1 }`.

## Q3 — Historique d'un conducteur

```javascript
db.trips.find({ driver_id: "DRV001", status: "completed" })
  .sort({ completed_at: -1 }).limit(50)
```

Index : `{ driver_id: 1, completed_at: -1 }`.

## Q4 — Courses par quartier

```javascript
db.trips.aggregate([
  { $match: { status: "completed", completed_at: { $gte: ISODate("2026-01-01T00:00:00Z") } } },
  { $group: { _id: "$pickup_neighborhood_snapshot.code", total: { $sum: 1 } } },
  { $sort: { total: -1 } }
])
```

Faire une seconde agrégation sur `destination_neighborhood_snapshot.code` si l'on veut compter les arrivées.

## Q5 — Revenu journalier d'un conducteur

```javascript
db.trips.aggregate([
  { $match: { driver_id: "DRV001", status: "completed", completed_at: { $gte: ISODate("2026-11-30T00:00:00Z") } } },
  { $group: { _id: null, revenue: { $sum: "$final_price" }, trips: { $sum: 1 } } }
])
```

La borne de journée doit être calculée dans le fuseau `Africa/Douala`, puis convertie en UTC pour MongoDB.

## Q6 — Conducteurs les mieux notés

```javascript
db.ratings.aggregate([
  { $group: { _id: "$driver_id", average: { $avg: "$score" }, ratings: { $sum: 1 } } },
  { $match: { ratings: { $gte: 5 } } },
  { $sort: { average: -1, ratings: -1 } },
  { $limit: 10 }
])
```

Le seuil minimal de cinq évaluations est une règle de présentation proposée pour éviter de classer un conducteur
sur une seule note ; il peut être ajusté.

## Q7 — Durée moyenne des courses terminées

```javascript
db.trips.aggregate([
  { $match: { status: "completed", started_at: { $exists: true }, completed_at: { $exists: true } } },
  { $project: { durationSeconds: { $divide: [{ $subtract: ["$completed_at", "$started_at"] }, 1000] } } },
  { $group: { _id: null, averageSeconds: { $avg: "$durationSeconds" }, count: { $sum: 1 } } }
])
```

## Q8 — Courses par quartier et par heure

```javascript
db.trips.aggregate([
  { $match: { status: "completed", completed_at: { $gte: ISODate("2026-11-01T00:00:00Z") } } },
  { $group: {
      _id: {
        neighborhood: "$pickup_neighborhood_snapshot.code",
        hour: { $dateToString: { date: "$completed_at", format: "%Y-%m-%d %H:00", timezone: "Africa/Douala" } }
      },
      trips: { $sum: 1 }
  } },
  { $sort: { "_id.hour": 1, trips: -1 } }
])
```

## Décisions de modélisation

- Les courses conservent des snapshots de quartier afin de préserver l'historique si un quartier est renommé.
- Les positions et états temporaires restent dans Redis ; les réservations et courses durables restent dans MongoDB.
- Les agrégations sont calculées dans MongoDB plutôt que de charger 300 000 documents dans PHP.
- Les index doivent être justifiés par des requêtes et mesurés avec `explain("executionStats")`.
