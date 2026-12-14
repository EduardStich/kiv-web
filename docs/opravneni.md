# Oprávnění

| Role / stav | Oprávnění |
| --- | --- |
| Nepřihlášený návštěvník | Prohlíží aktivní produkty, prodejce a veřejné profily; objednávku může vytvořit až po přihlášení. |
| Uživatel (`USER`) | Spravuje vlastní profil, prohlíží veřejné profily, vytváří objednávky a vidí své objednávky. Kontaktní údaje svého profilu vidí pouze on a administrátoři. |
| Prodejce (`USER` + člen firmy) | Prohlíží neveřejné údaje firmy, spravuje její produkty a mění stav jejích objednávek. Člen firmy nemůže měnit její název. |
| Vlastník firmy (`company_users.role = owner`) | Má oprávnění prodejce a navíc může změnit název firmy. |
| Administrátor (`ADMIN`) | Spravuje všechny objednávky, prodejce, produkty a uživatele; mění jejich stav a spravuje běžné role. Nemůže přidávat ani odebírat role `ADMIN` a `ADMIN_ADMIN`. |
| Superadmin (`ADMIN_ADMIN`) | Má oprávnění administrátora a navíc přidává i odebírá role `ADMIN` a `ADMIN_ADMIN`. Účet superadmina nelze zablokovat, deaktivovat ani smazat; poslední roli `ADMIN_ADMIN` nelze odebrat. |
| Blokovaný nebo smazaný účet (`BLOCKED` / `DELETED`) | Nemůže se přihlásit ani používat chráněné stránky. |

Objednávka obsahuje produkty právě jedné firmy. Přehled přihlašovacích údajů pro lokální testovací data je v [testovacich-datech](testovaci-data.md); vytvoří je příkaz `docker compose exec web php scripts/create_test_data.php`.