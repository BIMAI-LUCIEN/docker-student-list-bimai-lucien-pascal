# Image de base imposée par CCNTechnologies
FROM python:3.11-slim

# Informations du mainteneur
LABEL maintainer="Bimai Lucien Pascal (Miguel) <contact@blackcompany.site>" \
      project="CCNTechnologies - student_list API" \
      version="1.0"

# Répertoire de travail à la racine "/"
WORKDIR /

# Dépendances système préalables
# Note : python-dev (Python 2) n'existe plus sous Debian Bookworm (python:3.11-slim),
# remplacé par python3-dev afin de garantir le succès du build.
RUN apt-get update -y && \
    apt-get install -y --no-install-recommends \
        python3-dev \
        libsasl2-dev \
        libldap2-dev \
        libssl-dev \
        gcc && \
    rm -rf /var/lib/apt/lists/*

# Copie et installation des dépendances Python à la racine "/"
COPY requirements.txt /requirements.txt
RUN pip3 install --no-cache-dir -r /requirements.txt

# Copie du code source de l'API à la racine "/"
COPY student_age.py /student_age.py

# Données persistantes : dossier /data déclaré comme volume
RUN mkdir -p /data
VOLUME ["/data"]

# Exposition du port de l'API Flask
EXPOSE 5000

# Commande de démarrage du conteneur
CMD ["python3", "./student_age.py"]
