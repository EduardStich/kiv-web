<h1>Přihlášení</h1>
<form class="auth-form card card-body" action="/uzivatel/prihlaseniUzivatele" method="post">
    <div>
        <label class="form-label" for="user-name">Uživatelské jméno</label>
        <input id="user-name" name="user_name" maxlength="100" required>
    </div>
    <div>
        <label class="form-label" for="password">Heslo</label>
        <input id="password" name="password" type="password" maxlength="255" required>
    </div>
    <button class="btn btn-primary" type="submit">Přihlásit se</button>
</form>
<p>Nemáte účet? <a href="/vstup/registrace">Zaregistrujte se</a>.</p>