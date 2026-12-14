# Testovací data

Testovací záznamy se vytvoří příkazem `docker compose exec web php scripts/create_test_data.php`. Skript je určen pro lokální vývoj a hesla jsou pouze ukázková.

## Účty

| Typ účtu | Uživatelské jméno | Heslo | Firma / účel |
| --- | --- | --- | --- |
| Superadmin (`ADMIN_ADMIN`) | `admin` | `admin123` | Správa aplikace a administrátorských rolí |
| Administrátor (`ADMIN`) | `admin2` | `admin234` | Správa přehledů, záznamů a běžných rolí |
| Prodejce / vlastník | `prodejce` | `prodejce123` | Ukázkový prodejce |
| Prodejce | `prodejce2` | `prodejce234` | Ukázkový prodejce |
| Prodejce / vlastník | `prodejce3` | `prodejce345` | Zelená farma |
| Prodejce / vlastník | `prodejce4` | `prodejce456` | Městská pekárna |
| Zákazník | `zakaznik` | `zakaznik123` | Ukázková objednávka u Ukázkového prodejce |
| Zákazník | `zakaznik2` | `zakaznik234` | Ukázková objednávka u Zelené farmy |
| Zákazník | `zakaznik3` | `zakaznik345` | Ukázková objednávka u Městské pekárny |

## Firmy a produkty

| Firma | Prodejci | Ukázkové produkty |
| --- | --- | --- |
| Ukázkový prodejce | `prodejce` (vlastník), `prodejce2` | Instantní kaše, Ovesné vločky |
| Zelená farma | `prodejce3` (vlastník) | Bio jablka, Květový med |
| Městská pekárna | `prodejce4` (vlastník) | Kváskový chléb, Máslová houska |

Seed vytvoří také jednu ukázkovou objednávku pro každého zákazníka, vždy u jediné firmy. Účty, firmy, produkty, vazby a objednávky se při opakovaném spuštění neduplikují. Heslo existujícího účtu se nemění; změny testovacích účtů lze proto přihlášením či změnou hesla ovlivnit.