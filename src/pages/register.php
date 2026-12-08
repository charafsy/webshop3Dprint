<?php
require_once __DIR__ . '/../bootstrap.php';

if (current_user()) {
    redirect('account');
}

$data = ['first_name' => '', 'last_name' => '', 'email' => '', 'terms' => false];
$errors = [];

if (is_post()) {
    $data['first_name'] = input('first_name', 100);
    $data['last_name'] = input('last_name', 100);
    $data['email'] = input('email', 150);
    $data['terms'] = isset($_POST['terms']);
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if ($data['first_name'] === '') $errors['first_name'] = 'Vul je voornaam in.';
    if ($data['last_name'] === '') $errors['last_name'] = 'Vul je achternaam in.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Vul een geldig e-mailadres in.';
    } elseif (find_user_by_email($data['email'])) {
        $errors['email'] = 'Er bestaat al een account met dit e-mailadres. Log in of gebruik een ander adres.';
    }
    if (mb_strlen($password) < 8) $errors['password'] = 'Kies een wachtwoord van minimaal 8 tekens.';
    elseif ($password !== $confirm) $errors['password_confirm'] = 'De wachtwoorden komen niet overeen.';
    if (!$data['terms']) $errors['terms'] = 'Ga akkoord met het privacybeleid.';
    if (!valid_name($data['first_name'])) $errors['first_name'] = 'Vul een geldige voornaam in.';
    if (!valid_name($data['last_name'])) $errors['last_name'] = 'Vul een geldige achternaam in.';

    if (!$errors) {
        $id = create_user($data + ['password' => $password]);
        login_user($id);
        flash('success', "Welkom bij Vormlab, {$data['first_name']}! Je account is aangemaakt.");
        redirect(take_intended());
    }
}

$page = [
    'title'       => 'Account aanmaken',
    'description' => 'Maak een gratis Vormlab-account aan en volg al je bestellingen op één plek.',
    'nav'         => 'account',
    'path'        => 'registreren',
    'noindex'     => true,
];
require __DIR__ . '/../includes/header.php';
?>

<section class="page-head auth-head">
    <div class="container">
        <div class="giant giant--sm" aria-hidden="true"><span class="giant__word">Account</span></div>
    </div>
</section>

<section class="section--tight">
    <div class="container auth">
        <div class="form-card glass">
            <h1 class="h2" style="font-size:2rem">Account aanmaken</h1>
            <p class="muted" style="margin:.5rem 0 1.75rem">Al een account? <a href="<?= e(url('inloggen')) ?>" class="link">Log hier in</a>.</p>

            <?php if ($errors): ?><div class="form-alert is-visible" role="alert">Controleer de gemarkeerde velden.</div><?php endif; ?>

            <form method="post" novalidate data-validate>
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="<?= field_class($errors, 'first_name') ?>">
                        <label for="first_name">Voornaam</label>
                        <input class="input" id="first_name" name="first_name" autocomplete="given-name" required maxlength="100" value="<?= e($data['first_name']) ?>"<?= aria_error($errors, 'first_name') ?>>
                        <?= field_error($errors, 'first_name') ?: '<p class="field__error">Vul je voornaam in.</p>' ?>
                    </div>
                    <div class="<?= field_class($errors, 'last_name') ?>">
                        <label for="last_name">Achternaam</label>
                        <input class="input" id="last_name" name="last_name" autocomplete="family-name" required maxlength="100" value="<?= e($data['last_name']) ?>"<?= aria_error($errors, 'last_name') ?>>
                        <?= field_error($errors, 'last_name') ?: '<p class="field__error">Vul je achternaam in.</p>' ?>
                    </div>
                    <div class="<?= field_class($errors, 'email') ?> field--full">
                        <label for="email">E-mailadres</label>
                        <input class="input" type="email" id="email" name="email" autocomplete="email" required maxlength="150" value="<?= e($data['email']) ?>"<?= aria_error($errors, 'email') ?>>
                        <?= field_error($errors, 'email') ?: '<p class="field__error">Vul een geldig e-mailadres in.</p>' ?>
                    </div>
                    <div class="<?= field_class($errors, 'password') ?>">
                        <label for="password">Wachtwoord</label>
                        <input class="input" type="password" id="password" name="password" autocomplete="new-password" required minlength="8"<?= aria_error($errors, 'password') ?>>
                        <?= field_error($errors, 'password') ?: '<p class="field__error">Minimaal 8 tekens.</p>' ?>
                        <p class="field__hint">Minimaal 8 tekens.</p>
                    </div>
                    <div class="<?= field_class($errors, 'password_confirm') ?>">
                        <label for="password_confirm">Herhaal wachtwoord</label>
                        <input class="input" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required data-match="password"<?= aria_error($errors, 'password_confirm') ?>>
                        <?= field_error($errors, 'password_confirm') ?: '<p class="field__error">De wachtwoorden komen niet overeen.</p>' ?>
                    </div>
                    <div class="<?= field_class($errors, 'terms') ?> field--full">
                        <label class="check">
                            <input type="checkbox" name="terms" required<?= $data['terms'] ? ' checked' : '' ?>>
                            <span>Ik ga akkoord met het <a href="<?= e(url('privacy')) ?>" target="_blank" class="link">privacybeleid</a>.</span>
                        </label>
                        <?= field_error($errors, 'terms') ?: '<p class="field__error">Ga akkoord met het privacybeleid.</p>' ?>
                    </div>
                </div>
                <button type="submit" class="btn btn--light btn--lg btn--block" style="margin-top:1.5rem">Account aanmaken</button>
            </form>
        </div>

        <div class="info-card glass glass--glow">
            <h2 class="h3" style="font-size:1.4rem">Waarom een account?</h2>
            <ul class="checklist" style="margin:1.5rem 0 0">
                <li>Overzicht van al je bestellingen</li>
                <li>Je adres wordt onthouden</li>
                <li>Sneller afrekenen</li>
                <li>Gratis en altijd op te zeggen</li>
            </ul>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
