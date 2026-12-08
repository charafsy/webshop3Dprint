<?php
/**
 * E-mail versturen met PHP mail().
 * Staat 'mail.enabled' uit (lokaal), dan wordt de mail in storage/logs/mail.log geschreven.
 */

function send_mail(string $to, string $subject, string $body, ?string $replyTo = null): bool
{
    $cfg = $GLOBALS['config']['mail'] ?? [];
    $from = $cfg['from'] ?? 'info@vormlab.nl';
    $fromName = $cfg['from_name'] ?? 'Vormlab';

    if (empty($cfg['enabled'])) {
        $replyLine = $replyTo ? "Reply-To: $replyTo\n" : '';
        $log = sprintf("==== %s ====\nAan: %s\n%sOnderwerp: %s\n\n%s\n\n", date('Y-m-d H:i:s'), $to, $replyLine, $subject, $body);
        return file_put_contents(__DIR__ . '/../../storage/logs/mail.log', $log, FILE_APPEND | LOCK_EX) !== false;
    }

    $headers = [
        'From: ' . mb_encode_mimeheader($fromName) . " <$from>",
        'Reply-To: ' . ($replyTo ?: $from),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    $ok = @mail($to, mb_encode_mimeheader($subject), $body, implode("\r\n", $headers));
    if (!$ok) {
        error_log("Mail naar $to kon niet worden verstuurd: $subject");
    }
    return $ok;
}

function send_order_confirmation(array $order): void
{
    $shipping = shipping_methods()[$order['shipping_method']]['label'] ?? $order['shipping_method'];
    $payment = payment_methods()[$order['payment_method']]['label'] ?? $order['payment_method'];

    $lines = [];
    foreach ($order['items'] as $item) {
        $lines[] = sprintf('%dx %s (%s)  %s', $item['quantity'], $item['product_name'], $item['color'], price((float) $item['line_total']));
    }

    $address = $order['shipping_method'] === 'afhalen'
        ? "Afhalen bij Vormlab, Strijp-S, Torenallee 20, 5617 BC Eindhoven.\nWe sturen je een bericht zodra je bestelling klaarligt."
        : "{$order['first_name']} {$order['last_name']}\n{$order['street']} {$order['house_number']}\n{$order['postcode']} {$order['city']}";

    $lines_text = implode("\n", $lines);
    $sub = price((float) $order['subtotal']);
    $ship = (float) $order['shipping_cost'] > 0 ? price((float) $order['shipping_cost']) : 'Gratis';
    $tot = price((float) $order['total']);

    $body = <<<TXT
Hoi {$order['first_name']},

Bedankt voor je bestelling bij Vormlab! We gaan er direct mee aan de slag.

Bestelnummer: {$order['order_number']}
Datum: {$order['created_at']}

PRODUCTEN
{$lines_text}

Subtotaal: {$sub}
Verzending: {$ship}
Totaal: {$tot} (incl. btw)

Verzendmethode: {$shipping}
Betaalmethode: {$payment}

ADRES
{$address}

Vragen? Beantwoord deze e-mail of bel 040 123 45 67.

Groeten,
Team Vormlab
TXT;

    send_mail($order['email'], "Bevestiging van je bestelling {$order['order_number']}", $body);

    $shop = $GLOBALS['config']['mail']['shop'] ?? null;
    if ($shop) {
        send_mail($shop, "Nieuwe bestelling {$order['order_number']} ({$order['first_name']} {$order['last_name']})", $body);
    }
}
