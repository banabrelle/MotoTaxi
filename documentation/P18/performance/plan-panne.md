# Expérience de panne Redis Cluster (E4)

## Conditions

- Cluster de TP uniquement, données non sensibles.
- Trois maîtres et trois répliques initialement sains.
- Une charge régulière de lectures/écritures de test doit tourner pendant l'expérience.
- Synchroniser les horloges et noter l'heure locale avec fuseau.

## Procédure

1. Lancer `scripts/check-cluster.ps1` et sauvegarder la sortie.
2. Démarrer un client de charge répétant des écritures et lectures sur des clés réparties.
3. Noter l'heure de la dernière opération réussie avant la panne.
4. Exécuter `scripts/failure-test.ps1 -Action stop -MasterContainer mototaxi-redis-7000`.
5. Depuis un autre nœud, interroger `CLUSTER NODES` et `CLUSTER INFO` jusqu'à la promotion de la réplique.
6. Continuer la charge et noter erreurs, latence, durée de l'interruption et pertes éventuelles.
7. Exécuter `scripts/failure-test.ps1 -Action start -MasterContainer mototaxi-redis-7000`.
8. Vérifier le retour à un état stable et l'état du nœud redémarré (il peut revenir comme réplique).

## Feuille de résultats

| Mesure | Résultat réel |
|---|---|
| Maître arrêté | À renseigner |
| Réplique promue | À renseigner |
| Heure arrêt | À renseigner |
| Heure promotion | À renseigner |
| Durée de bascule | À mesurer |
| Opérations réussies pendant panne | À compter |
| Opérations échouées | À compter |
| Erreurs client observées | À copier |
| État final | À capturer |

## Interprétation

Redis Cluster privilégie la disponibilité des partitions qui possèdent un maître élu et une majorité appropriée.
Pendant une bascule, certaines opérations peuvent échouer temporairement. Le résultat dépend du nombre de
maîtres joignables, de la réplication et des paramètres du client. Décrire CAP/PACELC à partir des observations,
pas d'une affirmation théorique détachée de l'expérience.
