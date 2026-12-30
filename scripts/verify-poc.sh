#!/usr/bin/env bash
set -euo pipefail

echo "=== 1. Build de l'image API ==="
docker build -t student_list_api:1.0 .

echo "=== 2. Test unitaire du conteneur API seul ==="
docker rm -f test_student_api >/dev/null 2>&1 || true
docker run -d --name test_student_api -p 5000:5000 \
  -v "$(pwd)/student_age.json:/data/student_age.json:ro" \
  student_list_api:1.0

sleep 3
echo "-> Test curl authentifié :"
curl -fsS -u toto:python -X GET http://localhost:5000/ccntechnologies/api/v1.0/get_student_ages
echo ""

echo "=== 3. Suppression du conteneur de test et déploiement Docker Compose ==="
docker rm -f test_student_api
docker compose up -d --build
sleep 3

echo "-> Vérification des conteneurs :"
docker compose ps
echo "-> Vérification de la page web PHP :"
curl -fsS http://localhost:8080 | grep -q "Lister les étudiants" && echo "OK : Page web PHP accessible sur http://localhost:8080"

echo "=== 4. Déploiement du registre privé + push de l'image ==="
docker compose -f docker-compose.registry.yml up -d
sleep 3
docker tag student_list_api:1.0 localhost:5001/student_list_api:1.0
docker push localhost:5001/student_list_api:1.0

echo "-> Catalogue du registre privé :"
curl -fsS http://localhost:5001/v2/_catalog
echo ""
echo "-> Interface Web du registre disponible sur http://localhost:8081"
