# Oprávnění

| Uživatel | Oprávnění |
| --- | --- |
| Návštěvník | Prohlíží aktivní produkty a firmy; může se registrovat a přihlásit. |
| Přihlášený uživatel | Spravuje vlastní profil, vytváří a zobrazuje své objednávky a může založit firmu. |
| Prodejce | Člen firmy spravuje její produkty a objednávky. Všichni členové firmy mají stejná oprávnění. |
| `ADMIN` | Spravuje firmy, produkty, objednávky, uživatele a jejich přiřazení k firmám. Nemůže spravovat role `ADMIN`, `ADMIN_ADMIN` ani `DELETED`. |
| `ADMIN_ADMIN` | Má oprávnění administrátora a může spravovat role `ADMIN` a `DELETED`; roli `ADMIN_ADMIN` spravovat nelze. |
| `BLOCKED` / `DELETED` | Účet se nemůže přihlásit a jeho profil není veřejný. |