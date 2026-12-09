# API de contacts

API JSON réalisée avec Symfony 8, Doctrine et MySQL, exécutable avec Docker.

## Lancement

Le projet se trouve sur la branche `feat/contact-api`.

```bash
git clone -b feat/contact-api https://github.com/koddyb/symfony-contact-api.git
cd symfony-contact-api
cp .env.example .env
docker compose up -d --build
```

**L'étape `cp .env.example .env` est obligatoire** : le fichier `.env` contient
la configuration de la base de données et le secret de l'application, il n'est
donc pas versionné (seul le fichier d'exemple l'est). Les valeurs par défaut de
`.env.example` fonctionnent telles quelles.

Au démarrage, le conteneur `app` installe les dépendances, exécute la migration
puis lance Apache. Le premier démarrage peut prendre une minute. L'API est
disponible sur http://localhost:8080.

## Routes

| Méthode | URL | Description | Succès | Erreurs |
|---|---|---|---|---|
| POST | `/contact` | Créer un contact | 201 | 400 JSON invalide, 422 validation, 429 même email dans la dernière minute |
| GET | `/contact/{id}` | Récupérer un contact | 200 | 404 introuvable |
| PATCH | `/contact/{id}` | Modifier un contact | 200 | 400, 404, 422 |

Payload pour POST et PATCH (tous les champs sont obligatoires) :

- `email` : email valide, 255 caractères maximum
- `object` : chaîne de 10 à 50 caractères
- `content` : chaîne de 10 à 5000 caractères

## Exemples

```bash
curl -X POST http://localhost:8080/contact \
  -H "Content-Type: application/json" \
  -d '{"email":"a@b.fr","object":"Un objet valide","content":"Un contenu assez long"}'

curl http://localhost:8080/contact/1

curl -X PATCH http://localhost:8080/contact/1 \
  -H "Content-Type: application/json" \
  -d '{"email":"a@b.fr","object":"Objet modifie ok","content":"Contenu modifie assez long"}'
```

## Tests avec Bruno

Une collection [Bruno](https://www.usebruno.com/) est fournie dans le dossier `bruno/` (23 requêtes, 42 tests).

1. Dans Bruno : *Open Collection* puis sélectionner le dossier `bruno/`.
2. Choisir l'environnement `local` (`baseUrl` = http://localhost:8080).
3. Lancer le *Runner* : les requêtes s'exécutent dans l'ordre (la 1re crée un contact, les suivantes le réutilisent).

En ligne de commande : `cd bruno && bru run --env local`.

Scénarios couverts : création valide, rate limit (429), toutes les règles de validation
(email, object, content : trop court, trop long, absent, `null`, mauvais type, bornes exactes),
JSON invalide (400), lecture d'un contact existant ou inconnu (200 / 404), modification valide,
invalide ou sur un contact inconnu, et méthodes non autorisées (405).
