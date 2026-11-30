# MotoTaxi — Guide d'installation pas à pas

Ce guide t'explique **où mettre chaque fichier**, **quelles commandes taper** (PowerShell) et **ce que tu dois voir** après chaque étape.
Lis-le dans l'ordre. Ne passe à l'étape suivante que si le résultat attendu est obtenu.

---

## 0. À lire d'abord (honnêteté sur l'état du code)

Voici ce qui a été vérifié et ce qui ne l'a pas pu :

| Vérifié | Comment |
|---|---|
| Syntaxe de **tous** les fichiers PHP (79 fichiers), des 3 fichiers JavaScript, équilibre des directives Blade | contrôle automatique |
| Logique pure (téléphone, distance, prix) | 10 vérifications réussies |
| **Couche Redis** : GEOADD, GEOSEARCH (et repli GEORADIUS pour les vieux Redis), MGET, verrou `SET NX PX`, libération sécurisée par script Lua | testée sur un vrai serveur Redis |

| Non vérifié | Pourquoi |
|---|---|
| Exécution dans **ton** Laravel 12 avec **ton** MongoDB | ces outils n'étaient pas disponibles là où le code a été écrit |

Conséquence : le code est complet et cohérent, mais **il peut y avoir un petit ajustement à faire** (version d'un package, nom de connexion...). Les erreurs probables et leur correction sont dans la section **9. Dépannage**. Si une erreur apparaît, copie-moi le message complet : on la règle avant d'avancer.

---

## 1. Ce que contient l'archive

L'archive `mototaxi-code.zip` contient un dossier `mototaxi-code/` qui reproduit **exactement l'arborescence de ton projet Laravel**. Chaque fichier va au même chemin dans ton projet.

```
mototaxi-code/
├── GUIDE_INSTALLATION.md                      (ce fichier)
├── bootstrap/app.php                          ⚠ REMPLACE le fichier existant
├── config/mototaxi.php                        nouveau : tous les réglages métier
├── routes/web.php                             ⚠ REMPLACE
├── routes/console.php                         ⚠ REMPLACE (ajoute les tâches planifiées)
├── lang/fr/validation.php, auth.php           nouveau : messages en français
├── app/
│   ├── Models/User.php                        ⚠ REMPLACE (User MongoDB)
│   ├── Models/Driver|Reservation|Trip|Rating|Neighborhood.php        nouveaux
│   ├── Models/Concerns/HasStringId.php        nouveau
│   ├── Providers/AppServiceProvider.php       ⚠ REMPLACE
│   ├── Http/Controllers/Controller.php        ⚠ REMPLACE (identique au défaut)
│   ├── Http/Controllers/{Auth,Client,Driver,Admin}/...                nouveaux
│   ├── Http/Controllers/HomeController.php, ProfileController.php     nouveaux
│   ├── Http/Middleware/EnsureRole.php, EnsureAccountActive.php        nouveaux
│   ├── Http/Requests/RegisterRequest|ReservationRequest|RatingRequest.php
│   ├── Services/...        (la logique métier : réservation, course, recherche...)
│   ├── Support/...         (outils : Redis, MongoSchema, Geo, Phone...)
│   ├── Exceptions/...      (erreurs métier lisibles)
│   └── Console/Commands/...  (tâches : expiration, nettoyage, simulation...)
├── database/
│   ├── migrations/mongo/2026_11_26_000001_create_mototaxi_collections.php
│   └── seeders/DatabaseSeeder|AdminSeeder|NeighborhoodSeeder|DemoSeeder.php
├── resources/views/    (layouts, auth, client, driver, admin, profile, home)
├── public/css/mototaxi.css
├── public/js/app.js, client.js, driver.js
└── tests/Unit/CoreLogicTest.php, tests/Feature/ReservationFlowTest.php
```

⚠ **6 fichiers existent déjà dans un projet Laravel et seront écrasés** : `bootstrap/app.php`, `routes/web.php`, `routes/console.php`, `app/Models/User.php`, `app/Providers/AppServiceProvider.php`, `database/seeders/DatabaseSeeder.php` (+ `Controller.php`, identique au défaut). Si tu les avais déjà modifiés, **sauvegarde-les avant** (étape 2).

---

## 2. Sauvegarde avant de copier

Ouvre PowerShell **dans le dossier de ton projet** (remplace le chemin par le tien) :

```powershell
cd C:\chemin\vers\ton\projet\mototaxi
git status
git add -A
git commit -m "Sauvegarde avant ajout du code MotoTaxi"
```

*Rôle :* `git commit` crée un point de retour. Si quelque chose tourne mal, tu peux revenir en arrière.
*Résultat attendu :* un message du type `1 file changed...` (ou `nothing to commit`, c'est aussi bon).
Pas de Git ? Copie simplement les 7 fichiers listés ci-dessus dans un dossier `sauvegarde`.

---

## 3. Vérifier ce qui est installé

```powershell
php artisan --version
composer show mongodb/laravel-mongodb
php -m | findstr /i "mongodb redis"
composer show predis/predis
```

*Résultat attendu :*
- `Laravel Framework 12.x.x`
- une fiche du package `mongodb/laravel-mongodb` (version 5.x)
- la ligne `mongodb` (extension PHP) et, selon ton client Redis, `redis` **ou** la fiche de `predis/predis`

Si `mongodb/laravel-mongodb` manque : `composer require mongodb/laravel-mongodb`.
Si l'extension `mongodb` manque : voir **9. Dépannage**.

Vérifie aussi le **nom de ta connexion MongoDB** :

```powershell
Select-String -Path config\database.php -Pattern "mongodb"
```

*Résultat attendu :* une ligne `'mongodb' => [` dans la liste `connections`. Le code utilise **exactement** le nom `mongodb`. Si ta connexion s'appelle autrement, dis-le-moi (ou remplace `mongodb` dans les 6 modèles et dans `app/Support/MongoSchema.php`).

---

## 4. Copier les fichiers dans le projet

1. Télécharge `mototaxi-code.zip` (dans « Téléchargements »).
2. Tape (en remplaçant le chemin de destination par celui de ton projet) :

```powershell
Expand-Archive -Path "$env:USERPROFILE\Downloads\mototaxi-code.zip" -DestinationPath "$env:TEMP\mototaxi-unzip" -Force
Copy-Item -Path "$env:TEMP\mototaxi-unzip\mototaxi-code\*" -Destination "C:\chemin\vers\ton\projet\mototaxi" -Recurse -Force
```

*Rôle :* la 1ʳᵉ commande dézippe, la 2ᵉ copie tout en respectant les sous-dossiers (les dossiers manquants sont créés).
*Résultat attendu :* aucune erreur. Contrôle :

```powershell
cd C:\chemin\vers\ton\projet\mototaxi
dir app\Services
dir resources\views
```

Tu dois voir `ReservationService.php`, `TripService.php`... et les dossiers `admin`, `client`, `driver`, `auth`, `layouts`...

---

## 5. Régler le fichier `.env`

Ouvre `.env` et **modifie / ajoute** ces lignes (c'est une modification nécessaire : Laravel 12 utilise par défaut `database` pour les sessions et le cache, ce qui exige des tables SQL qui n'existent pas dans ton projet MongoDB) :

```env
APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Réglages **facultatifs** (valeurs par défaut déjà dans `config/mototaxi.php`) :

```env
MOTOTAXI_RESERVATION_EXPIRY=120     # secondes avant expiration d'une demande
MOTOTAXI_GPS_FRESH=60               # position considérée "récente" pendant 60 s
MOTOTAXI_PRICE_PER_KM=150           # tarif par km (FCFA)
MOTOTAXI_MIN_FARE=300               # course minimum (FCFA)
MOTOTAXI_ADMIN_PHONE=+237600000000
MOTOTAXI_ADMIN_PASSWORD=Admin@12345
```

Puis vide le cache de configuration :

```powershell
composer dump-autoload
php artisan optimize:clear
```

*Résultat attendu :* `Generated optimized autoload files` puis plusieurs lignes `DONE`.

---

## 6. Créer les collections et les index MongoDB

> ⚠ **Ne tape pas `php artisan migrate` tout seul** : cela lancerait les migrations SQL par défaut de Laravel. Utilise la commande ci-dessous, qui cible uniquement la migration MotoTaxi.

```powershell
php artisan migrate --path=database/migrations/mongo --database=mongodb
```

*Rôle :* crée les 6 collections (`users`, `drivers`, `reservations`, `trips`, `ratings`, `neighborhoods`) avec leurs règles de validation et leurs index (uniques, composés, partiels, 2dsphere).
*Résultat attendu :* `2026_11_26_000001_create_mototaxi_collections ........ DONE`.

**Solution de secours** si la migration échoue à cause de la table `migrations` sur MongoDB :

```powershell
php artisan mototaxi:install-database
```

*Résultat attendu :* `Collections et index MongoDB créés : users, drivers, ...` (la commande peut être relancée sans danger).

**Contrôle dans MongoDB** (dans `mongosh` ou MongoDB Compass) :

```javascript
use nom_de_ta_base
show collections
db.reservations.getIndexes()
```

Tu dois voir les 6 collections. `reservations` doit contenir les index `res_one_active_per_driver` et `res_one_active_per_client` (uniques *partiels* : c'est eux qui garantissent qu'un conducteur n'est jamais réservé deux fois).

---

## 7. Créer les données de départ

```powershell
php artisan db:seed
php artisan db:seed --class=DemoSeeder
```

*Résultat attendu :*
- `Administrateur créé : +237600000000 ...`
- `Quartiers de démonstration prêts (9 zones).`
- `Comptes de démonstration prêts (mot de passe : Demo@1234).`

| Compte | Téléphone | Mot de passe | Rôle |
|---|---|---|---|
| Administrateur | `+237600000000` | `Admin@12345` | administrateur |
| Client démo | `+237670000001` | `Demo@1234` | client |
| Conducteurs démo | `+237670000011`, `…12`, `…13` | `Demo@1234` | conducteur (déjà validés) |

⚠ Change le mot de passe administrateur (page « Mon profil ») avant toute présentation publique.

Les 9 « quartiers » sont des **zones carrées de démonstration**, pas les vraies limites des quartiers de Ngaoundéré. Remplace-les par les vrais polygones dans *Administration → Quartiers* (coordonnées GeoJSON `[longitude, latitude]` ; dessine-les sur https://geojson.io).

---

## 8. Lancer l'application

Ouvre **trois fenêtres PowerShell**, chacune dans le dossier du projet :

**Fenêtre 1 : le site**
```powershell
php artisan serve
```
*Attendu :* `Server running on [http://127.0.0.1:8000]`. Ouvre cette adresse dans ton navigateur (utilise bien `localhost` / `127.0.0.1` : le GPS du navigateur est bloqué sur une adresse non sécurisée).

**Fenêtre 2 : les tâches planifiées** (expiration des demandes, nettoyage Redis)
```powershell
php artisan schedule:work
```
*Attendu :* des lignes de log chaque minute. (Sans elle, l'expiration se déclenche quand même, au fil des consultations, mais plus lentement.)

**Fenêtre 3 : simulateur de conducteurs** (pour tester seul)
```powershell
php artisan mototaxi:simulate-drivers
```
*Attendu :* `3 conducteur(s) simulé(s). Ctrl + C pour arrêter.` Les 3 conducteurs démo envoient une position toutes les 5 secondes, comme le feraient de vrais téléphones.

### Contrôles rapides

```powershell
php artisan route:list --except-vendor
```
*Attendu :* la liste des routes (`login`, `client/dashboard`, `driver/location`, `admin/dashboard`...).

```powershell
redis-cli ZRANGE drivers:geo 0 -1
```
*Attendu (simulateur lancé) :* 3 identifiants de conducteurs.

### Scénario de test complet (10 minutes)

Utilise **deux navigateurs** (ou une fenêtre de navigation privée) pour avoir deux sessions.

| # | Qui | Action | Résultat attendu |
|---|---|---|---|
| 1 | Navigateur A | Connexion `+237670000001` / `Demo@1234` | Page « Réserver une moto » avec carte |
| 2 | A | Clic sur la carte (près du centre de Ngaoundéré) = départ, puis un 2ᵉ clic = destination | Prix estimé affiché ; **3 conducteurs** apparaissent dans la liste |
| 3 | A | « Réserver » sur un conducteur | Bandeau jaune « En attente de la réponse… » avec compte à rebours |
| 4 | Navigateur B | Inscription conducteur (nouveau compte), puis connexion admin `+237600000000` → *Conducteurs* → « Valider » | Le profil passe à « validated » |
| 5 | B | Reconnexion en conducteur validé → « Me mettre disponible » + case « Position manuelle » + clic sur la carte | Statut « Disponible » ; il apparaît dans la liste du client |
| 6 | A | Réserve ce conducteur | B voit « Nouvelle demande de course » (en moins de 4 s) |
| 7 | B | « Accepter » | A voit « Course acceptée » avec nom, moto, téléphone |
| 8 | A | « Annuler la course » **puis** refaire 6-7 | Annulation acceptée (avant démarrage) ; le conducteur redevient disponible |
| 9 | B | « Démarrer la course » | A voit « Course en cours ». **Le bouton Annuler a disparu** (règle métier) |
| 10 | B | Saisir le prix final, cocher « Paiement reçu », « Terminer » | A voit « Course terminée » + bouton « Noter la course » |
| 11 | A | Noter 5 étoiles | « Merci ! » — une 2ᵉ tentative est refusée (une seule note par course) |
| 12 | B | Menu « Historique & revenus » | La course apparaît ; revenu du jour mis à jour (heure de Douala) |
| 13 | Admin | Statistiques, Utilisateurs (suspendre un compte), Courses (filtres) | Les chiffres reflètent la course |
| 14 | A | Réserver un conducteur, **ne pas répondre** pendant 2 min | « Votre demande a expiré » et le conducteur est libéré |

### Tests automatiques

```powershell
php artisan test --testsuite=Unit
php artisan test --filter=ReservationFlowTest
```
*Attendu :* tous les tests au vert (le 2ᵉ lance de vraies opérations sur MongoDB et Redis avec des données de test qu'il supprime à la fin ; il s'ignore tout seul si MongoDB ou Redis est éteint).
Il vérifie notamment : un 2ᵉ client **ne peut pas** réserver le même conducteur, la même requête rejouée ne crée pas de doublon, l'expiration libère le conducteur, l'annulation est refusée après le démarrage, une seule note par course.

---

## 9. Dépannage

| Message d'erreur | Cause probable | Solution |
|---|---|---|
| `Class "MongoDB\Laravel\Auth\User" not found` | package absent | `composer require mongodb/laravel-mongodb` |
| `Class "MongoDB\Client" not found` / `could not find driver` | extension PHP `mongodb` non activée | dans `php.ini` (trouve-le avec `php --ini`) ajoute `extension=mongodb`, puis relance PowerShell et vérifie `php -m \| findstr mongodb` |
| `Database connection [mongodb] not configured` | nom de connexion différent | voir étape 3 |
| `Call to undefined method ...::rawCommand()` | `REDIS_CLIENT=phpredis` mais extension `redis` absente | `composer require predis/predis` et `REDIS_CLIENT=predis` dans `.env`, puis `php artisan optimize:clear` |
| « Le service de localisation est momentanément indisponible » | Redis éteint ou mal configuré | `redis-cli ping` doit répondre `PONG` ; regarde `storage/logs/laravel.log` pour le détail |
| `unknown command 'GEOSEARCH'` | Redis < 6.2 (fréquent sous Windows) | **rien à faire** : le code bascule tout seul sur `GEORADIUS` |
| `SQLSTATE ... table "sessions"` / `"cache"` | `SESSION_DRIVER=database` | étape 5 (`file`), puis `php artisan optimize:clear` |
| `419 Page Expired` | session/cache non vidés | `php artisan optimize:clear`, recharge la page |
| Les messages s'affichent `validation.required` | langue non réglée | `APP_LOCALE=fr` et dossier `lang/fr` bien copié |
| `Document failed validation` (code 121) | une règle de validation MongoDB refuse un champ | copie-moi le message complet. Dépannage immédiat : dans mongosh, `db.runCommand({collMod: "nom_collection", validator: {}})` retire la règle de cette collection |
| `Illegal offset type`, `Class ... not found` après copie | cache d'autoload | `composer dump-autoload` puis `php artisan optimize:clear` |
| Carte vide / grise | pas d'accès internet aux tuiles OpenStreetMap ou à Leaflet (CDN) | vérifie ta connexion |
| « Position impossible à obtenir » | GPS bloqué | autorise la position pour `localhost`, ou utilise le mode « Position manuelle » côté conducteur et le clic sur la carte côté client |
| Le conducteur n'apparaît pas dans la recherche | il doit être **disponible**, **validé**, avec une position envoyée il y a **moins de 60 s** | regarde le message « Dernière position envoyée à… » sur son tableau de bord |

---

## 10. Comment c'est organisé (pour comprendre et présenter)

### Les 6 collections MongoDB

| Collection | Rôle |
|---|---|
| `users` | comptes (rôles : client, conducteur, administrateur) |
| `drivers` | profil du conducteur : permis, **moto imbriquée**, validation, note moyenne |
| `reservations` | la **demande** (pending → accepted / rejected / cancelled / expired) |
| `trips` | la **course**, créée à l'acceptation, avec des **copies figées** (noms, moto, quartiers) pour l'historique et Q4 |
| `ratings` | une note par client et par course (index unique) |
| `neighborhoods` | quartiers (polygones GeoJSON, index 2dsphere) |

### Les clés Redis

| Clé | Type | Contenu | Durée de vie |
|---|---|---|---|
| `drivers:geo` | GEO | position de chaque conducteur | nettoyée chaque minute si périmée |
| `driver:{id}:status` | STRING | offline / available / reserved / busy | seulement pour « reserved » (sécurité) |
| `driver:{id}:last_seen` | STRING | heure de la dernière position | 120 s |
| `lock:driver:{id}` | STRING | verrou de réservation (jeton unique) | 10 s |

### Comment une réservation évite le « double réservation »

1. Vérifications (conducteur validé, libre, position récente, client sans demande active).
2. **Verrou Redis** `SET NX PX` : le 2ᵉ client qui arrive en même temps est refusé.
3. Écriture dans MongoDB. Deux **index uniques partiels** (un conducteur = une réservation active ; un client = une réservation active) refusent tout doublon, même si le verrou avait expiré.
4. Statut Redis du conducteur = `reserved` (jusqu'à sa réponse ou l'expiration).
5. Libération du verrou avec un script Lua (« je ne supprime que mon propre verrou »).
6. Si une étape échoue après l'écriture : **compensation** (la réservation est annulée).
Redis et MongoDB n'ont pas de transaction commune : la commande `mototaxi:reconcile` (toutes les 5 min) remet Redis d'accord avec MongoDB.

### Les requêtes du sujet P18

| Requête | Où |
|---|---|
| Q1 conducteurs libres à moins de 1 km | `DriverSearchService` (Redis GEO + statut + fraîcheur) |
| Q2 course en cours d'un client | `ClientDashboardController::active` |
| Q3 historique d'un conducteur | `DriverTripController::index` |
| Q4 courses par quartier (départ **et** arrivée) | `StatisticsService::byNeighborhood` + filtre admin |
| Q5 revenu journalier, fuseau Africa/Douala | `StatisticsService::driverDailyRevenue` (agrégation `$dateToString` avec `timezone`) |

### Exigences du cahier des charges → où les trouver

| Exigence | Réalisation |
|---|---|
| EF01–EF05 comptes, connexion, profil | `AuthController`, `ProfileController` |
| EF06–EF08 disponibilité, GPS | `DriverAvailabilityService`, `driver.js` |
| EF09–EF10 recherche | `DriverSearchService`, `client.js` |
| EF11–EF18, EF36 réservation | `ReservationService` |
| EF19–EF25 course | `TripService`, tableaux de bord |
| EF26–EF28 évaluations | `RatingService` |
| EF29–EF34 administration, statistiques | contrôleurs `Admin/*`, `StatisticsService` |
| EF35 dates | `created_at` / `updated_at` automatiques |
| EF37 pannes Redis/Mongo | `ServiceUnavailableException`, états Redis tolérants + `mototaxi:reconcile` |
| Sécurité | mots de passe hachés, CSRF, sessions régénérées, `role:` + `active` sur toutes les routes, vérification du propriétaire dans chaque service, comptes suspendus déconnectés immédiatement, limitation de débit (`throttle`) |

---

## 11. Choix que j'ai faits (à connaître pour ta soutenance)

Écarts **volontaires** par rapport au document d'agrégats, pour pouvoir implémenter tes règles :

1. **`reservations`** : ajout de `pickup`, `destination`, `estimated_price`, `payment_method`, `is_active` (la course n'est créée qu'à l'acceptation, donc la demande doit porter le trajet).
2. **`trips`** : deux copies figées de quartier (`pickup_neighborhood_snapshot` **et** `destination_neighborhood_snapshot`) car Q4 couvre départ et arrivée ; champs `payment_method` / `payment_status` (paiement enregistré dans l'application, sans API Orange Money / MTN) ; copies figées du téléphone des deux parties.
3. **Références** (`client_id`, `driver_id`...) stockées en **texte** (la valeur de l'`_id`), pas en `ObjectId`, pour simplifier le code Laravel. L'`_id` des quartiers est un code lisible (`NBH01`).
4. **Rôles** : `client`, `conducteur`, `administrateur`.
5. **Valeurs par défaut** (modifiables dans `.env`) : demande expire après 2 min, verrou 10 s, position « récente » 60 s, rayon 1 km (max 3 km), tarif 150 FCFA/km avec minimum 300 FCFA et arrondi à 50.
6. **Notifications** au conducteur et au client : interrogation du serveur toutes les 4 s (pas de WebSocket).
7. **Connexion** par téléphone **ou** e-mail ; e-mail facultatif.
8. **Annulation après acceptation** : par le **client** uniquement (le cahier des charges ne prévoit que lui). Le conducteur peut refuser tant que la demande est en attente.
9. J'ai ajouté une petite page **Administration → Quartiers** (liste, ajout par GeoJSON, suppression) : sans elle, il n'y a aucun moyen de définir les vrais quartiers nécessaires à Q4.
10. Un client ne peut avoir qu'**une demande ou course active** à la fois (cohérent avec Q2).
11. Le prix est une **estimation** (distance à vol d'oiseau) ; le conducteur peut saisir le prix final à la fin de la course.

**Hors périmètre (non réalisé)** : API REST / application Android-Flutter, cluster Redis à 6 nœuds, réservation programmée, WebSocket, intégration directe Orange Money / MTN MoMo.

---

## 12. Et ensuite ?

1. Suis les étapes 2 à 8 dans l'ordre.
2. Dis-moi simplement **« étape X OK »** ou envoie-moi le **message d'erreur complet** de l'étape qui bloque.
3. Quand le scénario de test (section 8) passe de bout en bout, on peut passer au polissage : vrais quartiers, textes, captures et rapport.
