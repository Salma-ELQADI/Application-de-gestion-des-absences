#!/bin/sh
# Verification apres deploiement (/up est le health check de Laravel)
for i in $(seq 1 30); do
  if curl -fsS http://localhost:8000/up > /dev/null &&
     curl -fsS http://localhost:8000/metrics | grep -q "^app_database_up 1" &&
     curl -fsS http://localhost:5173 > /dev/null; then
    echo "Deploiement OK"
    exit 0
  fi
  sleep 5
done
echo "Echec du deploiement"
exit 1
