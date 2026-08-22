# Gestion de chantiers - J4R Échafaudages

Mini-application de gestion de chantiers développée avec Symfony 6.4 dans le cadre d'un test technique.

## Fonctionnalités

- Affichage de la liste des chantiers
- Affichage des équipements associés à chaque chantier
- Gestion du statut des chantiers (« En attente », « En cours », « Terminé »)
- Passage d'un chantier au statut « Terminé »
- Réouverture d'un chantier terminé, qui repart « En cours »
- Mise à jour du statut en AJAX sans rechargement de la page
- Protection CSRF des actions de changement de statut
- Gestion des échecs AJAX : message lisible, statut affiché restauré
- Données de démonstration avec Doctrine Fixtures
- Test fonctionnel de l'endpoint de changement de statut (`make test`)

## Technologies utilisées

- PHP 8.3
- Symfony 6.4
- Doctrine ORM
- MariaDB 10.11
- Twig
- Bootstrap 5 (CDN)
- JavaScript natif / Fetch API (AJAX)
- Symfony AssetMapper (importmap, sans npm ni build)
- Serveur web local du Symfony CLI (`symfony server:start`, PHP CGI)
- Docker Compose : image officielle `php:8.3-cli` complétée par Composer et le Symfony CLI,
  et image officielle `mariadb:10.11`

## Choix techniques

PHP, Composer, le Symfony CLI et la base de données sont fournis par Docker : aucune installation
locale n'est nécessaire.

Conformément au sujet, la base est une base MySQL (MariaDB 10.11) et Doctrine utilise le driver
`pdo_mysql`.

Le [`Dockerfile`](Dockerfile) part de l'image PHP officielle (`php:8.3-cli`, qui fournit `php-cgi`)
et y ajoute les binaires **Composer** et **Symfony CLI**, copiés depuis leurs propres images
officielles (`composer/composer:2-bin`, `ghcr.io/symfony-cli/symfony-cli`). Les extensions
`pdo_mysql` (Doctrine) et `zip` (Composer) sont compilées avec `docker-php-ext-install` à la
construction de l'image, et non plus à chaque démarrage du conteneur.

Le conteneur tourne avec l'UID/GID de l'hôte (`user:` dans `compose.yaml`, alimenté par le
Makefile) : les fichiers écrits dans `var/` et `vendor/` vous appartiennent, pas à root. `HOME` et
les répertoires XDG pointent vers `/tmp` dans l'image pour que le Symfony CLI et Composer puissent
écrire leur configuration sous cet utilisateur.

Les assets sont gérés par **AssetMapper** : le JavaScript, le CSS et le logo vivent dans `assets/`
et sont exposés par `importmap.php`, sans npm ni étape de build. Webpack Encore aurait été
disproportionné pour un fichier JS et une poignée de règles CSS.

Le serveur web est celui du **Symfony CLI** :
`symfony server:start --port=8000 --no-tls --allow-all-ip`. Contrairement au serveur PHP intégré,
il route lui-même toute URL inconnue vers le front controller, ce dont AssetMapper a besoin : en
développement, les URL versionnées des assets (`/assets/app-<hash>.js`) sont servies par Symfony et
non par des fichiers physiques. Il apporte aussi les logs applicatifs dans la sortie du conteneur.
En production, `php bin/console asset-map:compile` écrit les fichiers dans `public/assets/`.
`--allow-all-ip` est nécessaire pour que le serveur écoute en dehors de `127.0.0.1` (donc hors du
conteneur) et `--no-tls` évite d'avoir à installer un certificat local.

La relation entre `Chantier` et `Equipement` a été modélisée en `ManyToMany` : un chantier peut
nécessiter plusieurs équipements, et un même type d'équipement peut être associé à plusieurs chantiers.

Le sujet place `quantite` sur `Equipement` : c'est donc un **stock global**, et non une quantité par
chantier — deux chantiers utilisant le même échafaudage affichent la même valeur. L'interface le
libelle « stock » pour éviter le contresens. Une quantité par chantier demanderait une entité pivot
`ChantierEquipement`, ce qui sortirait du modèle décrit dans l'énoncé.

Rouvrir un chantier terminé le repasse « En cours » et non « En attente » : le travail déjà réalisé
ne disparaît pas. Les trois statuts passent par un seul endpoint, qui valide le statut demandé
contre l'énumération `StatutChantier`.

## Prérequis

- Docker et Docker Compose
- Make
- Git

## Installation

```bash
git clone https://github.com/Ismailouab/mini-gestion-chantiers-j4r.git
cd mini-gestion-chantiers-j4r
make install
```

`make install` construit l'image PHP, installe les dépendances Composer, démarre les conteneurs,
crée la base, exécute les migrations et charge les fixtures. La première construction prend une à
deux minutes ; les démarrages suivants (`make start`) sont immédiats.

L'application est ensuite accessible sur :

```text
http://localhost:8000
```

## Commandes Make

| Commande | Description |
| --- | --- |
| `make install` | Installe et démarre toute l'application |
| `make start` | Démarre les conteneurs |
| `make stop` | Arrête les conteneurs |
| `make db-init` | Vide la base de données et recharge les fixtures |
| `make test` | Prépare la base de test et exécute la suite PHPUnit |

La console Symfony et Composer s'utilisent depuis le conteneur, qui embarque les deux outils :

```bash
docker compose exec php php bin/console <commande>
docker compose exec php composer require <package>
docker compose exec php symfony <commande>
```

## Configuration

La connexion à la base est fournie par le service `php` de `compose.yaml` et pointe vers le
conteneur `database`. Le `DATABASE_URL` du fichier `.env` sert uniquement à une exécution hors
Docker et peut être surchargé dans un `.env.local`.

### Profiler derrière un proxy

Le profiler et la barre de debug sont actifs en environnement `dev`. Lorsque l'application est
consultée ailleurs que sur `localhost` (tunnel, `nip.io`, reverse proxy), Symfony doit faire
confiance aux en-têtes `X-Forwarded-*` : sans cela, il génère des URL en `http` alors que la page
est servie en `https`, et l'appel du toolbar vers `/_wdt/<token>` est bloqué par le navigateur
(contenu mixte) — le profiler paraît alors désactivé. C'est le rôle de `TRUSTED_PROXIES` dans
`.env` et du bloc `when@dev` de `config/packages/framework.yaml`.

## Fonctionnement AJAX

Chaque bouton porte les données nécessaires à l'appel : `data-chantier-id`, `data-statut` (le statut
courant) et `data-csrf-token`.

Au clic (`assets/chantier.js`) :

1. `fetch()` envoie un `POST` sur `/chantier/{id}/statut`, avec le statut cible en JSON et le token
   CSRF en en-tête.
2. Le contrôleur valide le token et le statut, met à jour le chantier avec Doctrine et répond en
   JSON.
3. Le JavaScript met à jour le badge et le bouton dans le DOM.

La page n'est donc jamais rechargée.

### Si la requête échoue

Le contrôleur traite lui-même tous les cas prévus et répond en JSON avec le code HTTP
correspondant. Une exception imprévue reste gérée par Symfony, qui renvoie alors une page HTML.

C'est pourquoi la réponse est parsée défensivement côté client : si le corps n'est pas du JSON, le
JavaScript ne l'affiche jamais tel quel et retombe sur un message choisi d'après le code HTTP. Dans
tous les cas, le bouton retrouve son état d'origine et l'alerte affiche un message en français :

| Situation | Réponse | Message affiché |
| --- | --- | --- |
| Token CSRF absent ou expiré | `403` JSON | Votre session a expiré. Rechargez la page. |
| Chantier inexistant | `404` JSON | Ce chantier n'existe plus. Rechargez la page. |
| Statut inconnu ou corps JSON invalide | `400` JSON | Requête invalide. Rechargez la page. |
| Écriture en base impossible | `500` JSON, erreur loguée | La mise à jour n'a pas pu être enregistrée. |
| Erreur imprévue | page HTML de Symfony | La mise à jour a échoué. Réessayez dans un instant. |
| Réseau coupé, serveur arrêté | `fetch` rejeté | Connexion au serveur impossible. |
| Pas de réponse en 10 s | `AbortController` | Le serveur n'a pas répondu à temps. |

Pendant l'appel, le bouton est désactivé et affiche un spinner, ce qui évite aussi les double-clics.

| Fichier | Rôle |
| --- | --- |
| `src/Controller/ChantierController.php` | Liste des chantiers et endpoint JSON de changement de statut |
| `templates/chantier/index.html.twig` | Affichage des cartes chantier et des boutons |
| `assets/app.js` | Point d'entrée AssetMapper : importe le CSS et `chantier.js` |
| `assets/chantier.js` | Appel AJAX et mise à jour du DOM |
| `assets/styles/app.css` | Quelques surcharges de couleurs Bootstrap |
| `importmap.php` | Déclaration de l'entrypoint `app` à AssetMapper |
| `Dockerfile` / `compose.yaml` | Image PHP (PHP 8.3 + Composer + Symfony CLI) et services |
| `tests/Controller/ChantierControllerTest.php` | Test fonctionnel de l'endpoint de changement de statut |

## Données de démonstration

Les fixtures créent 3 chantiers, 5 équipements et leurs associations.

```bash
make db-init
```

> Attention : cette commande supprime la base existante avant de recharger les fixtures.

## Tests

```bash
make test
```

La cible crée la base de test (`gestion_chantiers_test`), joue les migrations puis lance PHPUnit.
Le test fonctionnel couvre le chemin nominal de l'endpoint AJAX : un POST muni d'un token CSRF
valide renvoie bien du JSON et le nouveau statut est effectivement enregistré en base.
