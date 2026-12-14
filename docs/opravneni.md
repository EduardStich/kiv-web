# Oprávnění

| Role / stav | Oprávnění |
| --- | --- |
| Nepřihlášený návštěvník | Prohlíží aktivní produkty, prodejce a veřejné profily; objednávku může vytvořit až po přihlášení. |
| Základní uživatel (bez systémové role) | Spravuje vlastní profil, prohlíží veřejné profily, vytváří objednávky a vidí své objednávky. Kontaktní údaje svého profilu vidí pouze on a administrátoři. Základní oprávnění se neukládají do tabulky rolí. |
| Prodejce (člen jedné či více firem) | Spravuje produkty a jejich stav, mění stav objednávek a může změnit název firmy; všichni prodejci firmy mají stejná oprávnění. Administrátor může uživatele přiřadit ke kterékoliv firmě a přiřazení odebrat. |
| Administrátor (`ADMIN`) | Spravuje objednávky, prodejce, produkty a uživatele; může přidávat běžné role a měnit stavy. Nemůže spravovat role `ADMIN`, `ADMIN_ADMIN` ani `DELETED`. |
| Superadmin (`ADMIN_ADMIN`) | Má oprávnění administrátora a může spravovat roli `ADMIN` a přidávat či odebírat `DELETED`. Samotnou roli `ADMIN_ADMIN` nelze spravovat. Účet superadmina nelze smazat. |
| Blokovaný nebo smazaný účet (`BLOCKED` / `DELETED`) | Nemůže se přihlásit ani používat chráněné stránky. Roli `DELETED` může přidávat a odebírat pouze superadmin. |

Objednávka obsahuje produkty právě jedné firmy. Přehled přihlašovacích údajů pro lokální testovací data je v [testovacich-datech](testovaci-data.md); vytvoří je příkaz `docker compose exec web php scripts/create_test_data.php`.