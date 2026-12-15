# Objednávková aplikace

Vyžaduje Docker Compose; porty `8080` a `3306` musí být volné. Příkazy spouštějte z kořene projektu.

## Spuštění

```powershell
docker compose up --build -d
docker compose exec db mariadb-admin ping -h 127.0.0.1 -u root -proot --wait=30
docker compose exec web php scripts/create_test_data.php
```

Aplikace poběží na [http://localhost:8080](http://localhost:8080). Testovací účty a data: [docs/testovaci-data.md](docs/testovaci-data.md). Seed lze opakovat; neduplikuje záznamy ani nemění hesla existujících účtů.

## Obrázky produktů

Povolen je JPEG `.jpg` o rozměru `500 × 500` pixelů a velikosti nejvýše `2 MB`; lze jej nahrát při vytvoření nebo správě produktu.

## Reset Dockeru

Odstraní kontejnery, obraz i databázová data:

```powershell
docker compose down --volumes --rmi local --remove-orphans
```