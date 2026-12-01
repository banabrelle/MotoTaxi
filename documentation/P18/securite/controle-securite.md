# Contrôles de sécurité et reproductibilité (E11/E12)

## Secrets et dépôt Git

- Ne jamais ajouter `.env`, mots de passe, clés d'API ou dumps de production au dépôt.
- Ajouter `.env`, `.env.*` (sauf `.env.example`) et les fichiers de certificats privés au `.gitignore`.
- Utiliser des mots de passe distincts pour le TP et pour toute démonstration publique.
- Remplacer les identifiants de démonstration avant exposition réseau.

## MongoDB

- Activer l'authentification pour une installation partagée.
- Créer un utilisateur limité à la base MotoTaxi et aux opérations nécessaires.
- Ne pas exposer le port MongoDB sur Internet.
- Faire un dump avant toute migration, suppression d'index ou génération massive.

## Redis Cluster

Le Compose de ce pack est volontairement un environnement de TP isolé : il n'active pas ACL/password ni TLS.
Ne pas l'exposer à un réseau public. Pour un usage partagé, définir ACL, secrets Docker, règles firewall et TLS
si requis, puis adapter la configuration des clients. Ne pas placer de mot de passe en clair dans un dépôt.

## Données de charge

Les comptes et données générés sont fictifs. Les seeders de charge ne doivent pas être lancés en production.
La génération massive doit être lancée explicitement, après sauvegarde et sur une base dédiée de TP.

## Sauvegarde avant action destructive

Avant une commande de suppression ou une réinitialisation :

```powershell
mongodump --uri="mongodb://..." --db="MotoTaxi" --out=".\backups\before-change"
```

Remplacer l'URI et le nom de base par ceux du `.env` réel. Vérifier la présence et la taille du dump avant de
poursuivre. Ne pas exécuter `docker compose down -v` pour un simple redémarrage : `-v` supprime les volumes.
