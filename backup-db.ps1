
# Backup complet de la base MySQL (conteneur absences_db)
$dossier = "backups"
if (!(Test-Path $dossier)) { New-Item -ItemType Directory -Path $dossier | Out-Null }

$fichier = Join-Path $dossier ("backup-db-" + (Get-Date -Format "yyyy-MM-dd_HH-mm") + ".sql")

# le mot de passe est lu dans le conteneur (variable d'environnement), pas dans ce script
docker compose exec -T db sh -c 'mysqldump -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" --no-tablespaces' | Out-File -Encoding utf8 $fichier

if ((Test-Path $fichier) -and ((Get-Item $fichier).Length -gt 1000)) {
    Write-Host "Backup cree : $fichier" -ForegroundColor Green
} else {
    Write-Host "Echec du backup (fichier vide)." -ForegroundColor Red
}