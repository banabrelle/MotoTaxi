# Matrice de conformité E1–E12 — MotoTaxi P18

| Code | Attendu | État après audit des archives | Preuve à produire |
|---|---|---|---|
| E1 | Justifier MongoDB + Redis et comparer au relationnel | Partiellement documenté dans le rapport existant | Finaliser justification, cohérence inter-bases et limites |
| E2 | 8 requêtes minimum et modèle déduit | Modèles/index existants ; documentation ajoutée dans `docs/modele/requetes-metier.md` | Vérifier chaque pipeline sur les vrais champs |
| E3 | Déploiement distribué | Compose 6 nœuds livré dans ce pack ; pas encore exécuté sur le PC | `CLUSTER INFO`, `CLUSTER NODES`, slots complets |
| E4 | Panne pendant charge et mesure | Procédure livrée, expérience non exécutée | Sorties et chronométrage réels |
| E5 | Concurrence démontrée puis corrigée | SET NX PX, Lua et index partiels présents ; correctifs CROSSSLOT livrés | Test parallèle multi-processus et rapport |
| E6 | 4 traitements analytiques | Plusieurs traitements déjà présents ; 3 analyses P18 à compléter/vérifier | Résultats de 4 agrégations minimum |
| E7 | Générateur reproductible au volume P18 | Générateur complémentaire fourni mais volume insuffisant et graine non démontrée | 2 000 conducteurs, 300 000 courses, seed fixe, comptages |
| E8 | Mesures avant/après index | Index présents ; mesures absentes | `explain("executionStats")`, médianes et tableau |
| E9 | API/CLI documentée | Routes web et commandes Artisan présentes ; API publique non démontrée | Inventaire endpoints/commandes et tests |
| E10 | Tests, démo | PHPUnit présent ; script démo fourni pour cluster | Tests complets + démo sur machine propre |
| E11 | Sécurité | Authentification/rôles présents ; sécurité infra à durcir | secrets, authentification Mongo/Redis, .env ignoré, permissions |
| E12 | Reproductibilité et dépôt | Documents et scripts ajoutés en supplément ; fusion dans le vrai dépôt nécessaire | Installation neuve, README, Compose, démo, tag |

**Règle de statut :** un fichier ou une procédure ajoutée ne constitue pas une preuve d'exécution. E3, E4, E7, E8 et E12 restent « à valider » tant que les commandes et mesures n'ont pas été exécutées.
