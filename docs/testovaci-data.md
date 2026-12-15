# Testovací data

Vytvoření pro lokální vývoj: `docker compose exec web php scripts/create_test_data.php`.

| Účet | Heslo |
| --- | --- |
| Admin 1 (`ADMIN_ADMIN`) | `admin123` |
| Admin 2 (`ADMIN`) | `admin234` |
| Zákazník 1 | `zakaznik123` |
| Prodejce 1 | `prodejce123` |
| Prodejce 2 | `prodejce234` |

| Firma | Prodejce | Produkty |
| --- | --- | --- |
| Firma 1 | `Prodejce 1` | Produkt 1, Produkt 2 |
| Firma 2 | `Prodejce 2` | Produkt 3, Produkt 4 |

`Zákazník 1` má objednávku u každé firmy. Opakované spuštění záznamy neduplikuje ani nemaže; hesla existujících účtů nemění. Pro čistá data použijte novou databázi.