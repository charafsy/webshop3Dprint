<?php
require_once __DIR__ . '/../bootstrap.php';

$lines = cart_lines();
if (!$lines) {
    flash('info', 'Je winkelwagen is leeg. Voeg eerst producten toe.');
    redirect('winkelwagen');
}

$user = current_user();
$shippingMethods = shipping_methods();
$paymentMethods = payment_methods();

$data = [
    'email'        => $user['email'] ?? '',
    'first_name'   => $user['first_name'] ?? '',
    'last_name'    => $user['last_name'] ?? '',
    'phone'        => $user['phone'] ?? '',
    'street'       => $user['street'] ?? '',
    'house_number' => $user['house_number'] ?? '',
    'postcode'     => $user['postcode'] ?? '',
    'city'         => $user['city'] ?? '',
    'shipping'     => 'postnl',
    'payment'      => 'ideal',
    'notes'        => '',
    'terms'        => false,
    'save_address' => true,
];
$errors = [];

if (is_post()) {
    foreach (['email' => 150, 'first_name' => 100, 'last_name' => 100, 'phone' => 20, 'street' => 120,
              'house_number' => 12, 'postcode' => 7, 'city' => 80, 'shipping' => 20, 'payment' => 20, 'notes' => 1000] as $key => $max) {
        $data[$key] = input($key, $max);
    }
    $data['terms'] = isset($_POST['terms']);
    $data['save_address'] = isset($_POST['save_address']);

    // ---------- Controle op de server (de browser kan worden omzeild) ----------
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Vul een geldig e-mailadres in, bijvoorbeeld naam@voorbeeld.nl.';
    if ($data['first_name'] === '') $errors['first_name'] = 'Vul je voornaam in.';
    if ($data['last_name'] === '') $errors['last_name'] = 'Vul je achternaam in.';
    if ($data['phone'] !== '' && !valid_phone($data['phone'])) $errors['phone'] = 'Vul een geldig telefoonnummer in.';
    if (!isset($shippingMethods[$data['shipping']])) $errors['shipping'] = 'Kies een verzendmethode.';
    if (!isset($paymentMethods[$data['payment']])) $errors['payment'] = 'Kies een betaalmethode.';
    if ($data['payment'] === 'contant' && $data['shipping'] !== 'afhalen') $errors['payment'] = 'Betalen bij afhalen kan alleen als je de bestelling komt ophalen.';
    if ($data['shipping'] === 'postnl') validate_address($data, $errors);
    if (!$data['terms']) $errors['terms'] = 'Ga akkoord met de algemene voorwaarden om je bestelling te plaatsen.';
    if (!valid_name($data['first_name'])) $errors['first_name'] = 'Vul een geldige voornaam in.';
    if (!valid_name($data['last_name'])) $errors['last_name'] = 'Vul een geldige achternaam in.';

    if (!$errors) {
        try {
            $order = place_order($data, $lines, $user ? (int) $user['id'] : null);

            $_SESSION['my_orders'][] = $order['order_number'];
            cart_clear();
            if ($user && $data['save_address'] && $data['shipping'] === 'postnl') {
                update_user_profile((int) $user['id'], $data);
            }
            send_order_confirmation($order);
            redirect('bestelling/' . $order['order_number']);
        } catch (RuntimeException $e) {
            $errors['_'] = $e->getMessage();
        }
    }
}

$totals = cart_totals($lines, $data['shipping']);
$checked = fn(bool $on) => $on ? ' checked' : '';

$page = [
    'title'       => 'Afrekenen',
    'description' => 'Rond je bestelling bij Vormlab af: vul je gegevens in, kies verzending en betaalmethode.',
    'nav'         => 'cart',
    'path'        => 'afrekenen',
    'noindex'     => true,
];
require __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <div class="giant giant--sm" aria-hidden="true"><span class="giant__word">Afrekenen</span></div>
        <div class="page-head__title">
            <ol class="steps-nav" aria-label="Stappen">
                <li class="is-done"><a href="<?= e(url('winkelwagen')) ?>">1. Winkelwagen</a></li>
                <li class="is-current" aria-current="step">2. Gegevens &amp; betalen</li>
                <li>3. Bevestiging</li>
            </ol>
            <h1 class="h2">Afrekenen</h1>
            <?php if (!$user): ?>
                <p class="lead">Al klant? <a href="<?= e(url('inloggen?terug=afrekenen')) ?>" class="link">Log in</a> om je gegevens automatisch in te vullen. Bestellen zonder account kan ook.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section--tight">
    <form class="container checkout" method="post" novalidate data-validate data-checkout
          data-free-from="<?= FREE_SHIPPING_FROM ?>" data-subtotal="<?= $totals['subtotal'] ?>">
        <?= csrf_field() ?>

        <div class="checkout__main">
            <?php if ($errors): ?>
                <div class="form-alert is-visible" role="alert">
                    <?= isset($errors['_']) ? e($errors['_']) : 'Niet alle velden zijn juist ingevuld. Controleer de gemarkeerde velden.' ?>
                </div>
            <?php endif; ?>
            <div class="form-alert" role="alert" data-form-alert>Niet alle velden zijn juist ingevuld. Controleer de gemarkeerde velden.</div>

            <fieldset class="form-card glass">
                <legend class="checkout__legend">1. Contactgegevens</legend>
                <div class="form-grid">
                    <div class="<?= field_class($errors, 'first_name') ?>">
                        <label for="first_name">Voornaam <span class="req" aria-hidden="true">*</span></label>
                        <input class="input" id="first_name" name="first_name" autocomplete="given-name" required maxlength="100" pattern="[\\p{L}][\\p{L}\\p{M} .'-]*" value="<?= e($data['first_name']) ?>"<?= aria_error($errors, 'first_name') ?>>
                        <?= field_error($errors, 'first_name') ?: '<p class="field__error">Vul je voornaam in.</p>' ?>
                    </div>
                    <div class="<?= field_class($errors, 'last_name') ?>">
                        <label for="last_name">Achternaam <span class="req" aria-hidden="true">*</span></label>
                        <input class="input" id="last_name" name="last_name" autocomplete="family-name" required maxlength="100" pattern="[\\p{L}][\\p{L}\\p{M} .'-]*" value="<?= e($data['last_name']) ?>"<?= aria_error($errors, 'last_name') ?>>
                        <?= field_error($errors, 'last_name') ?: '<p class="field__error">Vul je achternaam in.</p>' ?>
                    </div>
                    <div class="<?= field_class($errors, 'email') ?>">
                        <label for="email">E-mailadres <span class="req" aria-hidden="true">*</span></label>
                        <input class="input" type="email" id="email" name="email" autocomplete="email" required maxlength="150" value="<?= e($data['email']) ?>"<?= aria_error($errors, 'email') ?>>
                        <?= field_error($errors, 'email') ?: '<p class="field__error">Vul een geldig e-mailadres in.</p>' ?>
                        <p class="field__hint">Hier sturen we de orderbevestiging naartoe.</p>
                    </div>
                    <div class="<?= field_class($errors, 'phone') ?>">
                        <label for="phone">Telefoonnummer <span class="optional">(optioneel)</span></label>
                        <input class="input" type="tel" id="phone" name="phone" autocomplete="tel" maxlength="20" data-pattern="^[0-9+\-\s()]{8,20}$" value="<?= e($data['phone']) ?>"<?= aria_error($errors, 'phone') ?>>
                        <?= field_error($errors, 'phone') ?: '<p class="field__error">Vul een geldig telefoonnummer in.</p>' ?>
                    </div>
                </div>
            </fieldset>

            <fieldset class="form-card glass">
                <legend class="checkout__legend">2. Verzending</legend>
                <div class="choice-grid">
                    <?php foreach ($shippingMethods as $key => $method): $cost = shipping_cost($key, $totals['subtotal']); ?>
                        <label class="choice">
                            <input type="radio" name="shipping" value="<?= e($key) ?>" data-cost="<?= $cost ?>"<?= $checked($data['shipping'] === $key) ?>>
                            <span class="choice__body">
                                <span class="choice__title"><?= e($method['label']) ?></span>
                                <span class="choice__note"><?= e($method['note']) ?></span>
                            </span>
                            <span class="choice__price"><?= $cost > 0 ? price($cost) : 'Gratis' ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= field_error($errors, 'shipping') ?>

                <div class="form-grid checkout__address" data-address>
                    <div class="<?= field_class($errors, 'street') ?> field--full">
                        <label for="street">Straat <span class="req" aria-hidden="true">*</span></label>
                        <input class="input" id="street" name="street" autocomplete="address-line1" maxlength="120" value="<?= e($data['street']) ?>" data-required-shipping<?= aria_error($errors, 'street') ?>>
                        <?= field_error($errors, 'street') ?: '<p class="field__error">Vul je straatnaam in.</p>' ?>
                    </div>
                    <div class="<?= field_class($errors, 'house_number') ?>">
                        <label for="house_number">Huisnummer <span class="req" aria-hidden="true">*</span></label>
                        <input class="input" id="house_number" name="house_number" maxlength="12" value="<?= e($data['house_number']) ?>" data-required-shipping data-pattern="^[0-9]{1,5}\s?[a-zA-Z0-9\-]{0,6}$"<?= aria_error($errors, 'house_number') ?>>
                        <?= field_error($errors, 'house_number') ?: '<p class="field__error">Vul een geldig huisnummer in.</p>' ?>
                    </div>
                    <div class="<?= field_class($errors, 'postcode') ?>">
                        <label for="postcode">Postcode <span class="req" aria-hidden="true">*</span></label>
                        <input class="input" id="postcode" name="postcode" autocomplete="postal-code" maxlength="7" placeholder="1234 AB" value="<?= e($data['postcode']) ?>" data-required-shipping data-pattern="^[1-9][0-9]{3}\s?[A-Za-z]{2}$"<?= aria_error($errors, 'postcode') ?>>
                        <?= field_error($errors, 'postcode') ?: '<p class="field__error">Vul een geldige postcode in, bijvoorbeeld 1234 AB.</p>' ?>
                    </div>
                    <div class="<?= field_class($errors, 'city') ?> field--full">
                        <label for="city">Woonplaats <span class="req" aria-hidden="true">*</span></label>
                        <input class="input" id="city" name="city" autocomplete="address-level2" maxlength="80" value="<?= e($data['city']) ?>" data-required-shipping<?= aria_error($errors, 'city') ?>>
                        <?= field_error($errors, 'city') ?: '<p class="field__error">Vul je woonplaats in.</p>' ?>
                    </div>
                    <?php if ($user): ?>
                        <label class="check field--full">
                            <input type="checkbox" name="save_address"<?= $checked($data['save_address']) ?>> Dit adres opslaan in mijn account
                        </label>
                    <?php endif; ?>
                </div>
                <p class="checkout__pickup" data-pickup hidden>Je kunt je bestelling ophalen bij Vormlab, Strijp-S, Torenallee 20 in Eindhoven. We sturen je een e-mail zodra hij klaarligt.</p>
            </fieldset>

            <fieldset class="form-card glass">
                <legend class="checkout__legend">3. Betaling</legend>
                <div class="choice-grid">
                    <?php foreach ($paymentMethods as $key => $method): ?>
                        <label class="choice"<?= $key === 'contant' ? ' data-pickup-only' : '' ?>>
                            <input type="radio" name="payment" value="<?= e($key) ?>"<?= $checked($data['payment'] === $key) ?>>
                            <span class="choice__body">
                                <span class="choice__title"><?= e($method['label']) ?></span>
                                <span class="choice__note"><?= e($method['note']) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= field_error($errors, 'payment') ?>
                <p class="demo-note">Let op: dit is een schoolproject. Er wordt niet echt betaald.</p>

                <div class="field" style="margin-top:1.5rem">
                    <label for="notes">Opmerking bij je bestelling <span class="optional">(optioneel)</span></label>
                    <textarea class="textarea" id="notes" name="notes" maxlength="1000" style="min-height:90px"><?= e($data['notes']) ?></textarea>
                </div>
            </fieldset>
        </div>

        <aside class="summary glass glass--glow" aria-labelledby="summary-title">
            <h2 class="h3" id="summary-title">Je bestelling</h2>
            <ul class="mini-lines">
                <?php foreach ($lines as $line): ?>
                    <li>
                        <span class="mini-lines__media"><?= product_visual($line['product'], $line['color']) ?><span class="mini-lines__qty"><?= $line['qty'] ?></span></span>
                        <span class="mini-lines__name"><?= e($line['product']['name']) ?><small><?= e($line['color']) ?></small></span>
                        <span><?= price($line['total']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <dl class="summary__rows">
                <div><dt>Subtotaal</dt><dd><?= price($totals['subtotal']) ?></dd></div>
                <div><dt>Verzending</dt><dd data-shipping-cost><?= $totals['shipping'] > 0 ? price($totals['shipping']) : 'Gratis' ?></dd></div>
                <div class="summary__total"><dt>Totaal</dt><dd data-total><?= price($totals['total']) ?></dd></div>
            </dl>
            <p class="summary__vat">Inclusief btw.</p>

            <div class="<?= field_class($errors, 'terms') ?>" style="margin:1.25rem 0">
                <label class="check">
                    <input type="checkbox" name="terms" id="terms" required<?= $checked($data['terms']) ?><?= aria_error($errors, 'terms') ?>>
                    <span>Ik ga akkoord met de <a href="<?= e(url('algemene-voorwaarden')) ?>" target="_blank" class="link">algemene voorwaarden</a> en het <a href="<?= e(url('privacy')) ?>" target="_blank" class="link">privacybeleid</a>.</span>
                </label>
                <?= field_error($errors, 'terms') ?: '<p class="field__error">Ga akkoord met de algemene voorwaarden.</p>' ?>
            </div>

            <button type="submit" class="btn btn--light btn--lg btn--block">Bestelling plaatsen</button>
            <a href="<?= e(url('winkelwagen')) ?>" class="btn btn--ghost btn--block" style="margin-top:.6rem">Terug naar winkelwagen</a>
        </aside>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
