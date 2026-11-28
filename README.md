# Ludarchive

Site communautaire de catalogue et de suivi de jeux vidéo.

## Démarrage local

Prérequis : [Docker](https://docs.docker.com/get-started/get-docker/) avec Docker Compose. Sous Windows, Docker Desktop
avec l'intégration WSL, et le dépôt cloné dans WSL.

```bash
git clone https://github.com/Emmelf/ludarchive.git
cd ludarchive
docker compose run --rm front npm install
docker compose run --rm php composer install
docker compose run --rm php chown -R $(id -u):$(id -g) .
docker compose up --wait
```

| Service       | Adresse               |
|---------------|-----------------------|
| API (Symfony) | https://localhost     |
| Front (React) | http://localhost:5173 |

## Documentation

- [Cahier des charges](docs/Ludarchive-CDC.pdf)
- [Spécifications techniques](docs/specifications-techniques.md)
- [Règles de contribution](CONTRIBUTING.md)
- [Politique de sécurité](SECURITY.md)

## Licence

Tous droits réservés.

Données de jeux fournies par [IGDB.com](https://www.igdb.com).
