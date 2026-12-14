# Testovací data

Testovací záznamy se vytvoří příkazem `docker compose exec web php scripts/create_test_data.php`. Skript je určen pro lokální vývoj a hesla jsou pouze ukázková.

## Účty

| Typ účtu | Uživatelské jméno | Heslo | Firma / účel |
| --- | --- | --- | --- |
| Superadmin (`ADMIN_ADMIN`) | `Admin 1` | `admin123` | Správa aplikace a administrátorských rolí |
| Administrátor (`ADMIN`) | `Admin 2` | `admin234` | Správa přehledů, záznamů a běžných rolí |
| Prodejce | `Prodejce 1` | `prodejce123` | Firma 1 |
| Prodejce | `Prodejce 2` | `prodejce234` | Firma 2 |
| Zákazník | `Zákazník 1` | `zakaznik123` | Testovací objednávky u obou firem |

## Firmy a produkty

| Firma | Prodejci | Ukázkové produkty |
| --- | --- | --- |
| Firma 1 | `Prodejce 1` | Produkt 1, Produkt 2 |
| Firma 2 | `Prodejce 2` | Produkt 3, Produkt 4 |

Seed vytvoří také dvě testovací objednávky zákazníka `Zákazník 1`, jednu u každé firmy. Účty, firmy, produkty, vazby a objednávky se při opakovaném spuštění neduplikují. Heslo existujícího účtu se nemění. Skript nemaže dřívější testovací záznamy ani jiná data v existující databázi; pro čistý soubor použijte novou databázi.