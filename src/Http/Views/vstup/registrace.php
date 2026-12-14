<h1>Registrace</h1>
<form action="/uzivatel/registraceUzivatele" method="post">
    <p>
        <label for="user-name">Uživatelské jméno</label>
        <input id="user-name" name="user_name" type="text" maxlength="100" required>
    </p>
    <p>
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" maxlength="254" required>
    </p>
    <p>
        <label for="password">Heslo (alespoň 8 znaků)</label>
        <input id="password" name="password" type="password" minlength="8" maxlength="255" required>
    </p>
    <p>
        <label for="phone">Telefon</label>
        <input id="phone" name="phone" type="tel" maxlength="20">
    </p>
    <button type="submit">Vytvořit účet</button>
</form>