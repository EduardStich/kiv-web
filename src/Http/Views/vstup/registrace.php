<h1>Registrace</h1>
<form class="auth-form card card-body" action="/uzivatel/registraceUzivatele" method="post">
    <div>
        <label class="form-label" for="user-name">Uživatelské jméno</label>
        <input id="user-name" name="user_name" maxlength="100" required>
    </div>
    <div>
        <label class="form-label" for="email">E-mail</label>
        <input id="email" name="email" type="email" maxlength="254" required>
    </div>
    <div>
        <label class="form-label" for="password">Heslo (alespoň 8 znaků)</label>
        <input id="password" name="password" type="password" minlength="8" maxlength="255" required>
    </div>
    <div>
        <label class="form-label" for="phone">Telefon</label>
        <input id="phone" name="phone" type="tel" maxlength="20">
    </div>
    <button class="btn btn-primary" type="submit">Vytvořit účet</button>
</form>