# Objednávková aplikace

## Požadavky

- Docker s podporou Docker Compose
- Porty `8080` a `3306` volné

Příkazy spouštějte z kořenového adresáře projektu.

## Spuštění s testovacími daty

1. Sestavte obraz a spusťte aplikaci i databázi:

   ```powershell
   docker compose up --build -d
   ```

2. Počkejte, až databáze přijímá spojení:

   ```powershell
   docker compose exec db mariadb-admin ping -h 127.0.0.1 -u root -proot --wait=30
   ```

3. Vytvořte testovací účty a ukázková data:

   ```powershell
   docker compose exec web php scripts/create_test_data.php
   ```

4. Otevřete aplikaci na [http://localhost:8080](http://localhost:8080). Přehled všech testovacích účtů, firem a ukázkových objednávek je v [docs/testovaci-data.md](docs/testovaci-data.md).

Skript lze spustit opakovaně: existující účty, firmy, produkty a objednávky neduplikuje. U již existujících účtů nemění hesla. Databázové schéma se vytvoří při prvním spuštění databáze; pro jeho nové vytvoření nejprve odstraňte Docker prostředky podle následující části.

## Aktualizace existující databáze

Pokud už máte databázový svazek vytvořený před přidáním obrázků produktů, spusťte po aktualizaci aplikace jednorázovou migraci:

```powershell
docker compose exec web php scripts/migrate_product_images.php
```

Nově vytvořené databáze sloupec pro cestu k obrázku obsahují automaticky.

Prodejce může k produktu nahrát pouze soubor `.jpg` s obsahem JPEG o přesném rozměru `500 × 500` pixelů a velikosti nejvýše `2 MB`; obrázek se může přidat při vytvoření produktu nebo později v jeho správě.

## Úplné odstranění prostředků projektu z Dockeru

Z kořenového adresáře projektu spusťte:

```powershell
docker compose down --volumes --rmi local --remove-orphans
```

Tím se odstraní kontejnery projektu, jeho Compose síť, databázový svazek s veškerými daty a lokálně sestavený obraz. Operaci nelze vrátit; testovací ani jiná databázová data se nezachovají. Zdrojové soubory projektu zůstanou na disku. Je-li cílem odstranit i zdrojový kód, smažte po vypnutí Docker prostředků adresář projektu samostatně.