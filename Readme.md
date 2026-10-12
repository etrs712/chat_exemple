# Orchestration de conteneurs : docker compose

Si on respecte les recommandations, notamment en utilisant un conteneur différent
pour chaque service, on se retrouve rapidement avec des applications
nécessitant le démarrage de plusieurs conteneurs.

Dans cet exemple, nous avons une application php qui utilise une base de données mysql.

Pour la partie base de données, une [image mysql](https://hub.docker.com/_/mysql)
peut être utilisée sans modification.

Pour la partie php, on partira d'une [image apache-php](https://hub.docker.com/_/php),
_php:8.5.12-apache-trixie_, dans laquelle on va ajouter un driver mysql et
[les sources](php/chat_php) de notre application php.  
Les étapes de construction de l'image php sont décrites dans [php/Dockerfile](php/Dockerfile).

## Dev in container

L'environnement de développement dans un conteneur utilise deux conteneurs,
un conteneur _mariadb_ pour la base de données et un conteneur avec _php_ pour la partie web.

Initialisation de la base de données :

```bash
cat chat.mysql | mariadb -u root -pmariadb -h 127.0.0.1 --ssl=off
```

Démarrage de la partie php :

```bash
export DBSERVER=127.0.0.1
export DBNAME=chat
export DBUSER=root
export DBPASSWORD=mariadb
cd php/chat_php

php -S 0.0.0.0:8080
```

L'application devrait être accessible sur la machine locale, via le port 8080 :
<http://localhost:8080> ou <http://localhost:8080/chat.php?pseudo=Julie&id=1>

## Construction des images et démarrage manuel des conteneurs (en local)

On peut donc construire une image pour la partie web/php en utilisant la commande docker build :

```bash
docker build --tag demo/chat php
```

Il reste ensuite à démarrer les deux conteneurs, celui de la base de données et celui de la partie web.

<ins>Démarrage de la base de données :</ins>

```bash
docker run -d --name mysql --rm -e MYSQL_ROOT_PASSWORD=monsecret mysql:8.4
```

Attendre un peu que la base de données démarre, puis initialiser la base de données à partir de sa sauvegarde :

```bash
cat chat.mysql | docker exec -i mysql mysql -u root -pmonsecret
```

Il est possible de vérifier que mysql a bien démarré et que la base utilisée pour initialiser
la base de données l'application [chat.mysql](chat.mysql) a bien été chargée,
en utilisant la commande suivante :

```bash
docker exec -t mysql mysql -u root -pmonsecret chat -e "select * from message;"
```

Si tout s'est bien passé, on devrait obtenir le résultat suivant :

```text
mysql: [Warning] Using a password on the command line interface can be insecure.
+----+---------+---------------------+--------------------------------------------------------------+------+
| id | pseudo  | date_mesg           | content                                                      | chat |
+----+---------+---------------------+--------------------------------------------------------------+------+
|  1 | Albert  | 2020-11-18 10:32:45 | Salut                                                        |    1 |
|  2 | Joe     | 2020-11-18 10:33:05 | Hi                                                           |    1 |
|  3 | Albert  | 2020-11-18 10:33:31 | C'est toujours bon pour samedi ?                             |    1 |
|  4 | Pierre  | 2020-11-18 10:34:26 | Oui, il parait qu'il y a de la neige...                      |    1 |
|  5 | Pauline | 2020-11-18 10:08:11 | ils annoncent 1m80 en haut des pistes... et pres d'1m en bas |    1 |
|  6 | Martine | 2020-11-18 10:39:14 | Super !                                                      |    1 |
|  7 | Joe     | 2020-11-18 10:53:28 | mio, je ne peux pas : je suis de corvee chez ma belle-mere   |    1 |
|  8 | Pierre  | 2020-11-18 10:54:09 | ca c'est vraiment la poisse                                  |    1 |
|  9 | Albert  | 2020-11-18 11:12:47 | bye                                                          |    1 |
+----+---------+---------------------+--------------------------------------------------------------+------+
```

<ins>Démarrage de la partie web/php :</ins>

```bash
docker run --rm -d -p 9000:80 --link mysql -e DBSERVER=mysql -e DBUSER=root -e DBPASSWORD=monsecret --name chat demo/chat
```

Le lien entre le conteneur mysql et la partie php est possible grâce à la partie `--link mysql`,
ce qui permet à la partie apache/php d'accéder au conteneur mysql en utilisant _mysql_, comme nom de machine \([docker agit comme un mini serveur dhcp, pour attribuer des adresses IP aux conteneurs, et comme un mini dns, pour fournir de la résolution de noms entre conteneurs](https://docs.docker.com/config/containers/container-networking/#ip-address-and-hostname)\).

Le chat devrait être accessible sur la machine locale, via le port 9000 :
<http://localhost:9000> ou <http://localhost:9000/chat.php?pseudo=Julie&id=1>

<ins>Arrêt des conteneurs :</ins>

```bash
docker stop chat mysql
```

## Utilisation de docker compose (en local)

Docker compose permet de gérer plus facilement des groupes de conteneurs
qui dépendent les uns des autres pour fonctionner.  
Un fichier [`compose.yaml`](compose.yaml) \(ou `docker-compose.yaml`\) permet de
décrire tous les conteneurs du groupe \(image à utiliser, commande de lancement,
variables d'environnement, volumes à monter, connexions réseau, etc.\).

Dans l'exemple, deux services (chat et mysql) sont définis.

Le service mysql sera fourni au moyen d'un conteneur _mysql_ créé à partir d'une image `mysql:8.4` :

```yml
services:
  mysql:
    image: "mysql:8.4"
    ...
```

alors que le service web/php _chat_ sera fourni au moyen de l'image
`registry.gitlab.com/etrs712/exemple_chat/chat:main`,
dont le port 80 sera mappé sur le port 9000 de la machine hôte.

```yml
services:
  ...
  ...
  chat:
    image: "registry.gitlab.com/etrs712/exemple_chat/chat:main"
    ports:
      - 9000:80
```

Les conteneurs fournissant les deux services seront placés dans un sous réseau spécifique,
isolé des autres conteneurs de l'hôte (cf. parties `networks` du fichier [compose.yaml](compose.yaml)).  
&Agrave; part en ce qui concerne le réseau, la configuration des conteneurs de chaque service
est identique à celle de la partie où les conteneurs étaient créés manuellement.

La création et le démarrage des conteneurs se fait avec la commande `docker compose up` :

- `docker compose up`  : création et lancement de tous les conteneurs en premier plan
- `docker compose up -d`  : création et lancement de tous les conteneurs en arrière plan
- `docker compose up -d mysql`: création et lancement du conteneur _mysql_ en arrière plan

L'arrêt des conteneurs se fait avec la commande `docker compose down` qui arrête tous les conteneurs
définis dans les services du fichier [compose.yaml](compose.yaml) et les supprime.

La commande `docker compose` (ou `docker-compose`) permet également de manipuler les conteneurs définis
au moyen des services du fichier [compose.yaml](compose.yaml) à l'aide des commandes
`exec`, `start`, `stop`, `pause`, `unpause`, `run`, `rm`, `ps`, `build`, `push`, `pull`
d'utilisation assez similaire à leurs équivalents `docker`.

Quand les images à utiliser sont construites au moyen d'un _Dockerfile_, il est possible de préciser comment les construire dans le fichier [compose.yaml](compose.yaml) au moyen d'une partie `build` :

```yml
  chat:
    image: "registry.gitlab.com/etrs712/exemple_chat/chat:main"
    build:             
      context: php
      dockerfile: Dockerfile
    ports:
      - 9000:80
```

<ins>Construction de l'image pour le service `chat` :</ins>

```bash
docker compose build chat
```

<ins>Création et lancement des conteneurs :</ins>

```bash
docker compose up -d

```

<ins>Arrêt et suppression des conteneurs :</ins>

```bash
docker compose down
```

## Pour aller plus loin

- Documentation client **docker** : <https://docs.docker.com/engine/reference/commandline/cli/>
- Documentation **podman** : <https://docs.podman.io/en/latest/>
- Documentation fichier **Dockerfile** : <https://docs.docker.com/engine/reference/builder/>
- Documentation commande **docker compose** : <https://docs.docker.com/compose/reference/>
- Spécification fichier **compose.yaml** : <https://github.com/compose-spec/compose-spec/blob/master/spec.md>
- Tutoriel sur la *conteneurisation* (et bien plus...) en français : <https://blog.stephane-robert.info/docs/conteneurs/introduction/>
- Piplelines GitLab : <https://docs.gitlab.com/ci/yaml/>
- Github Actions : <https://github.com/features/actions>
