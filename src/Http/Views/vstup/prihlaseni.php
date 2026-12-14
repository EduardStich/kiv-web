<h1>Přihlášení</h1>
<form action="/uzivatel/prihlaseniUzivatele" method="post">
    <p>
        <label for="user-name">Uživatelské jméno</label>
        <input id="user-name" name="user_name" type="text" maxlength="100" required>
    </p>
    <p>
        <label for="password">Heslo</label>
        <input id="password" name="password" type="password" maxlength="255" required>
    </p>
    <button type="submit">Přihlásit se</button>
</form>
<p>Nemáte účet? <a href="/vstup/registrace">Zaregistrujte se</a>.</p>