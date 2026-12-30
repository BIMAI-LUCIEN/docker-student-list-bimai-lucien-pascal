# CCNTechnologies — Mini-projet Docker (`student_list`)

**Auteur :** Bimai Lucien Pascal (Miguel)  
**Contexte :** POC d'infrastructure découplée basée sur Docker pour l'application `student_list` de **CCNTechnologies** (API REST Flask + interface Web PHP/Apache + registre Docker privé).

---

## 1. Architecture du POC

```mermaid
flowchart LR
    U["Navigateur utilisateur"] -->|HTTP :8080| W["Conteneur website\n(php:apache)"]
    W -->|"GET /ccntechnologies/api/v1.0/get_student_ages\nBasic Auth (toto:python)"| A["Conteneur api\n(student_list_api:1.0 — Flask :5000)"]
    A -->|Volume /data/student_age.json| J[("student_age.json")]
    D["Docker Engine"] -->|Push image| R["Registre privé\n(registry:2 :5001)"]
    UI["Registry Web UI\n(joxit/docker-registry-ui :8081)"] -->|Proxy API v2| R
```

### Structure du dépôt

```text
.
├── Dockerfile                    # Image de l'API REST Flask (python:3.11-slim)
├── docker-compose.yml            # Orchestration API + site Web sur réseau dédié
├── docker-compose.registry.yml   # Registre Docker privé + interface Web
├── requirements.txt              # Dépendances Python (Flask, Flask-HTTPAuth)
├── student_age.py                # Code source de l'API REST
├── student_age.json              # Données des étudiants montées en volume
├── website/
│   └── index.php                 # Interface Web PHP consommant l'API
├── scripts/
│   └── verify-poc.sh             # Script de validation automatisée Linux/CentOS
└── screenshots/                  # Captures d'écran réelles du POC vérifié
```

---

## 2. Prérequis & Sécurité (CentOS 7.6 / Linux)

Conformément aux exigences de la DSI de **CCNTechnologies**, le pare-feu (`firewalld`) **n'est pas désactivé**. Seuls les ports nécessaires au POC sont ouverts explicitement :

```bash
# Ouverture sélective des ports sur CentOS 7.6 (sans désactiver firewalld)
sudo firewall-cmd --permanent --add-port=5000/tcp   # API Flask
sudo firewall-cmd --permanent --add-port=8080/tcp   # Interface Web PHP
sudo firewall-cmd --permanent --add-port=5001/tcp   # Registre Docker privé
sudo firewall-cmd --permanent --add-port=8081/tcp   # Interface Web du registre
sudo firewall-cmd --permanent --add-masquerade      # Routage inter-conteneurs Docker
sudo firewall-cmd --reload
```

---

## 3. Partie 1 — Construire et tester l'image API (7 points)

### Choix techniques dans le `Dockerfile`

- **Image de base :** `python:3.11-slim`
- **Mainteneur :** déclaré via `LABEL maintainer=...`
- **Dépendances système :** `python3-dev`, `libsasl2-dev`, `libldap2-dev`, `libssl-dev`, `gcc`  
  *(Note technique : le paquet `python-dev` de Python 2 a été retiré de Debian Bookworm utilisé par `python:3.11-slim` ; `python3-dev` assure la compatibilité et évite un échec de build.)*
- **Code source & dépendances Python :** copiés à la racine `/` (`requirements.txt`, `student_age.py`) puis installés via `pip3 install -r /requirements.txt`.
- **Persistance :** dossier `/data` créé et exposé via `VOLUME ["/data"]`.
- **Port & démarrage :** `EXPOSE 5000` et `CMD ["python3", "./student_age.py"]`.

### Commandes de build et de test

```bash
# 1. Construire l'image
docker build -t student_list_api:1.0 .

# 2. Démarrer le conteneur avec le volume student_age.json sur le port 5000
docker run -d --name student_api \
  -p 5000:5000 \
  -v "$(pwd)/student_age.json:/data/student_age.json:ro" \
  student_list_api:1.0

# 3. Vérifier les logs du conteneur
docker logs student_api

# 4. Tester l'API avec authentification Basic
curl -u toto:python -X GET http://localhost:5000/ccntechnologies/api/v1.0/get_student_ages
```

**Résultat attendu :**

```json
{
  "student_ages": {
    "Amina": 20,
    "Fatou": 21,
    "Jean": 19,
    "Marie": 22,
    "Paul": 20,
    "Samuel": 23
  }
}
```

### Capture d'écran — Build, logs et test `curl` de l'API

![Test API Flask avec curl](screenshots/01-api-curl-test.png)

---

## 4. Partie 2 — Infrastructure en tant que code avec Docker Compose (5 points)

Le fichier `docker-compose.yml` déploie deux services isolés sur un réseau bridge dédié (`ccn_student_net`) :

- **`api`** : utilise l'image `student_list_api:1.0`, monte `./student_age.json:/data/student_age.json:ro`, expose le port `5000`.
- **`website`** : basé sur `php:apache`, reçoit `USERNAME=toto`, `PASSWORD=python`, `API_HOST=api:5000`, monte `./website:/var/www/html`, dépend du démarrage de `api` (`depends_on`), expose le port `8080`.

```bash
# 1. Supprimer le conteneur de test précédent
docker rm -f student_api

# 2. Démarrer toute la stack
docker compose up -d

# 3. Vérifier l'état des services
docker compose ps
```

Ouvrir `http://<IP_SERVEUR>:8080` dans un navigateur et cliquer sur **« Lister les étudiants »**.

### Capture d'écran — Interface Web PHP (`Lister les étudiants`)

![Liste des étudiants sur l'interface Web PHP](screenshots/02-website-student-list.png)

---

## 5. Partie 3 — Registre Docker privé + Interface Web (4 points)

Le fichier `docker-compose.registry.yml` déploie :
- **`registry:2`** sur le port `5001` (avec volume persistant `registry_data`),
- **`joxit/docker-registry-ui:main`** sur le port `8081` pour visualiser les images et tags poussés.

```bash
# 1. Démarrer le registre privé et son interface Web
docker compose -f docker-compose.registry.yml up -d

# 2. Tagger l'image API pour le registre privé
docker tag student_list_api:1.0 localhost:5001/student_list_api:1.0

# 3. Pousser l'image sur le registre privé
docker push localhost:5001/student_list_api:1.0

# 4. Vérifier via l'API du registre
curl http://localhost:5001/v2/_catalog
curl http://localhost:5001/v2/student_list_api/tags/list
```

Ouvrir `http://<IP_SERVEUR>:8081` pour visualiser l'image `student_list_api:1.0` dans l'interface Web du registre.

### Capture d'écran — Registre Docker privé (`student_list_api:1.0`)

![Interface Web du registre Docker privé](screenshots/03-private-registry-ui.png)

---

## 6. Vérification rapide (script tout-en-un)

Sur une machine Linux/CentOS équipée de Docker :

```bash
chmod +x scripts/verify-poc.sh
./scripts/verify-poc.sh
```
