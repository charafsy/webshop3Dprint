<?php
require_once __DIR__ . '/../bootstrap.php';

$user = require_login();
$errors = [];
$profile = $user;
$openForm = null;

if (is_post()) {
    $action = input('action', 20);

    if ($action === 'profile') {
        $openForm = 'profile';
        foreach (['first_name' => 100, 'last_name' => 100, 'phone' => 20, 'street' => 120, 'house_number' => 12, 'postcode' => 7, 'city' => 80] as $key => $max) {
            $profile[$key] = input($key, $max);
        }
        if ($profile['first_name'] === '') $errors['first_name'] = 'Vul je voornaam in.';
        if ($profile['last_name'] === '') $errors['last_name'] = 'Vul je achternaam in.';
        if ($profile['phone'] !== '' && !valid_phone($profile['phone'])) $errors['phone'] = 'Vul een geldig telefoonnummer in.';
        // Adres is optioneel, maar als je begint met invullen moet het compleet zijn
        if ($profile['street'] . $profile['house_number'] . $profile['postcode'] . $profile['city'] !== '') {
            validate_address($profile, $errors);
        }
        if (!valid_name($profile['first_name'])) $errors['first_name'] = 'Vul een geldige voornaam in.';
        if (!valid_name($profile['last_name'])) $errors['last_name'] = 'Vul een geldige achternaam in.';
        if (!$errors) {
            update_user_profile((int) $user['id'], $profile);
            flash('success', 'Je gegevens zijn opgeslagen.');
            redirect('account');
        }
    }

    if ($action === 'password') {
        $openForm = 'password';
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        if (!password_verify($current, $user['password_hash'])) $errors['current_password'] = 'Je huidige wachtwoord klopt niet.';
        if (mb_strlen($new) < 8) $errors['new_password'] = 'Kies een wachtwoord van minimaal 8 tekens.';
        elseif ($new !== (string) ($_POST['new_password_confirm'] ?? '')) $errors['new_password_confirm'] = 'De wachtwoorden komen niet overeen.';
        if (!$errors) {
            update_user_password((int) $user['id'], $new);
            session_regenerate_id(true);
            flash('success', 'Je wachtwoord is gewijzigd.');
            redirect('account');
        }
    }
}

$orders = user_orders((int) $user['id']);
$statusLabels = order_statuses();

$page = [
    'title'       => 'Mijn account',
    'description' => 'Bekijk je bestellingen en beheer je gegevens bij Vormlab.',
    'nav'         => 'account',
    'path'        => 'account',
    'noindex'     => true,
];
require __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <div class="giant giant--sm" aria-hidden="true"><span class="giant__word">Account</span></div>
        <div class="page-head__title account-head">
            <div>
                <ol class="breadcrumbs" aria-label="Kruimelpad">
                    <li><a href="<?= e(url()) ?>">Home</a></li>
                    <li aria-current="page">Mijn account</li>
                </ol>
                <h1 class="h2">Hoi <?= e($user['first_name']) ?>!</h1>
                <p class="lead">Hier vind je je bestellingen en je gegevens.</p>
            </div>
            <form method="post" action="<?= e(url('uitloggen')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--ghost">Uitloggen</button>
            </form>
        </div>
    </div>
</section>

<section class="section--tight">
    <div class="container account">
        <div class="glass account__orders">
            <h2 class="h3">Mijn bestellingen</h2>
            <?php if (!$orders): ?>
                <div class="empty" style="padding:2rem 0 .5rem">
                    <p>Je hebt nog geen bestellingen geplaatst.</p>
                    <a href="<?= e(url('shop')) ?>" class="btn btn--light">Naar de webshop</a>
                </div>
            <?php else: ?>
                <div class="table-wrap" style="padding:0">
                    <table class="table orders-table">
                        <caption class="visually-hidden">Overzicht van je bestellingen</caption>
                        <thead>
                            <tr><th scope="col">Bestelling</th><th scope="col">Datum</th><th scope="col">Producten</th><th scope="col">Status</th><th scope="col">Totaal</th><th scope="col"><span class="visually-hidden">Bekijken</span></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                                <tr>
                                    <td data-label="Bestelling"><?= e($o['order_number']) ?></td>
                                    <td data-label="Datum"><?= e(order_date($o['created_at'])) ?></td>
                                    <td data-label="Producten"><?= (int) $o['item_count'] ?></td>
                                    <td data-label="Status"><span class="status status--<?= e($o['status']) ?>"><?= e($statusLabels[$o['status']] ?? $o['status']) ?></span></td>
                                    <td data-label="Totaal"><?= price((float) $o['total']) ?></td>
                                    <td><a class="btn btn--ghost btn--sm" href="<?= e(url('account/bestellingen/' . $o['order_number'])) ?>">Bekijken</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="account__side">
            <details class="glass account__box"<?= $openForm !== 'password' ? ' open' : '' ?>>
                <summary><h2 class="h3">Mijn gegevens</h2></summary>
                <form method="post" novalidate data-validate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="profile">
                    <p class="field__hint" style="margin-bottom:1rem">E-mailadres: <strong style="color:#fff"><?= e($user['email']) ?></strong></p>
                    <div class="form-grid">
                        <div class="<?= field_class($errors, 'first_name') ?>">
                            <label for="first_name">Voornaam</label>
                            <input class="input" id="first_name" name="first_name" required maxlength="100" value="<?= e($profile['first_name']) ?>">
                            <?= field_error($errors, 'first_name') ?: '<p class="field__error">Vul je voornaam in.</p>' ?>
                        </div>
                        <div class="<?= field_class($errors, 'last_name') ?>">
                            <label for="last_name">Achternaam</label>
                            <input class="input" id="last_name" name="last_name" required maxlength="100" value="<?= e($profile['last_name']) ?>">
                            <?= field_error($errors, 'last_name') ?: '<p class="field__error">Vul je achternaam in.</p>' ?>
                        </div>
                        <div class="<?= field_class($errors, 'phone') ?> field--full">
                            <label for="phone">Telefoon <span class="optional">(optioneel)</span></label>
                            <input class="input" type="tel" id="phone" name="phone" maxlength="20" value="<?= e((string) $profile['phone']) ?>">
                            <?= field_error($errors, 'phone') ?>
                        </div>
                        <div class="<?= field_class($errors, 'street') ?> field--full">
                            <label for="street">Straat</label>
                            <input class="input" id="street" name="street" maxlength="120" value="<?= e((string) $profile['street']) ?>">
                            <?= field_error($errors, 'street') ?>
                        </div>
                        <div class="<?= field_class($errors, 'house_number') ?>">
                            <label for="house_number">Huisnummer</label>
                            <input class="input" id="house_number" name="house_number" maxlength="12" value="<?= e((string) $profile['house_number']) ?>">
                            <?= field_error($errors, 'house_number') ?>
                        </div>
                        <div class="<?= field_class($errors, 'postcode') ?>">
                            <label for="postcode">Postcode</label>
                            <input class="input" id="postcode" name="postcode" maxlength="7" placeholder="1234 AB" value="<?= e((string) $profile['postcode']) ?>">
                            <?= field_error($errors, 'postcode') ?>
                        </div>
                        <div class="<?= field_class($errors, 'city') ?> field--full">
                            <label for="city">Woonplaats</label>
                            <input class="input" id="city" name="city" maxlength="80" value="<?= e((string) $profile['city']) ?>">
                            <?= field_error($errors, 'city') ?>
                        </div>
                    </div>
                    <button type="submit" class="btn btn--light btn--block" style="margin-top:1.25rem">Gegevens opslaan</button>
                </form>
            </details>

            <details class="glass account__box"<?= $openForm === 'password' ? ' open' : '' ?>>
                <summary><h2 class="h3">Wachtwoord wijzigen</h2></summary>
                <form method="post" novalidate data-validate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="password">
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <div class="<?= field_class($errors, 'current_password') ?>">
                            <label for="current_password">Huidig wachtwoord</label>
                            <input class="input" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                            <?= field_error($errors, 'current_password') ?: '<p class="field__error">Vul je huidige wachtwoord in.</p>' ?>
                        </div>
                        <div class="<?= field_class($errors, 'new_password') ?>">
                            <label for="new_password">Nieuw wachtwoord</label>
                            <input class="input" type="password" id="new_password" name="new_password" autocomplete="new-password" required minlength="8">
                            <?= field_error($errors, 'new_password') ?: '<p class="field__error">Minimaal 8 tekens.</p>' ?>
                        </div>
                        <div class="<?= field_class($errors, 'new_password_confirm') ?>">
                            <label for="new_password_confirm">Herhaal nieuw wachtwoord</label>
                            <input class="input" type="password" id="new_password_confirm" name="new_password_confirm" autocomplete="new-password" required data-match="new_password">
                            <?= field_error($errors, 'new_password_confirm') ?: '<p class="field__error">De wachtwoorden komen niet overeen.</p>' ?>
                        </div>
                    </div>
                    <button type="submit" class="btn btn--light btn--block" style="margin-top:1.25rem">Wachtwoord wijzigen</button>
                </form>
            </details>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
