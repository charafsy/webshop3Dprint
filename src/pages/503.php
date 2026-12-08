<?php
require_once __DIR__ . '/../bootstrap.php';

http_response_code(503);
$page = [
    'title' => 'Even offline',
    'description' => 'De winkel is tijdelijk niet bereikbaar wegens onderhoud aan de database.',
    'nav' => '',
    'path' => '',
    'noindex' => true,
];
require __DIR__ . '/../includes/header.php';
?>
<section class="notfound">
    <div class="container">
        <div class="giant" aria-hidden="true"><span class="giant__word">503</span></div>
        <h1 class="h2">Even offline voor onderhoud</h1>
        <p class="lead">De winkel kan tijdelijk geen verbinding maken met de database. Vernieuw de pagina over enkele minuten opnieuw.</p>
        <div class="cta__actions">
            <a href="<?= e(url()) ?>" class="btn btn--light btn--lg">Probeer opnieuw</a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
