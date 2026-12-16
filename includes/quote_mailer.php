<?php
declare(strict_types=1);

function sendQuoteNotification(array $quote, array $serviceLabels): void
{
    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
    if (!is_file($autoloadPath)) {
        throw new RuntimeException('Composer dependencies are not installed.');
    }

    require_once $autoloadPath;

    $mailerClass = 'PHPMailer\\PHPMailer\\PHPMailer';
    if (!class_exists($mailerClass)) {
        throw new RuntimeException('PHPMailer is not available.');
    }

    $host = appEnv('MAIL_HOST');
    $username = appEnv('MAIL_USERNAME');
    $password = appEnv('MAIL_PASSWORD');
    $fromAddress = appEnv('MAIL_FROM_ADDRESS');
    $recipientSetting = appEnv('QUOTE_NOTIFICATION_TO');
    $encryption = strtolower(appEnv('MAIL_ENCRYPTION', 'tls'));
    $subject = trim(appEnv('QUOTE_EMAIL_SUBJECT', 'Nueva solicitud de cotización - Shalom Constructor'));

    if (
        $host === ''
        || $username === ''
        || $password === ''
        || !filter_var($fromAddress, FILTER_VALIDATE_EMAIL)
        || !in_array($encryption, ['tls', 'ssl'], true)
        || $subject === ''
        || preg_match('/[\r\n]/', $subject)
    ) {
        throw new RuntimeException('SMTP configuration is incomplete or invalid.');
    }

    $mailer = new $mailerClass(true);
    $mailer->isSMTP();
    $mailer->Host = $host;
    $mailer->SMTPAuth = true;
    $mailer->Username = $username;
    $mailer->Password = $password;
    $mailer->SMTPSecure = $encryption === 'ssl'
        ? constant($mailerClass . '::ENCRYPTION_SMTPS')
        : constant($mailerClass . '::ENCRYPTION_STARTTLS');
    $mailer->Port = appEnvInt('MAIL_PORT', $encryption === 'ssl' ? 465 : 587, 1, 65535);
    $mailer->Timeout = 10;
    $mailer->CharSet = constant($mailerClass . '::CHARSET_UTF8');
    $mailer->setFrom($fromAddress, appEnv('MAIL_FROM_NAME', 'Shalom Biladi Web'));
    addQuoteNotificationRecipients($mailer, $recipientSetting);
    $mailer->addReplyTo($quote['email'], $quote['name']);
    $mailer->isHTML(true);
    $mailer->Subject = $subject;
    $mailer->Body = buildQuoteEmailHtml($quote, $serviceLabels);
    $mailer->AltBody = buildQuoteEmailText($quote, $serviceLabels);
    $mailer->send();
}

function addQuoteNotificationRecipients(
    \PHPMailer\PHPMailer\PHPMailer $mailer,
    string $recipientSetting
): void {
    $recipients = parseQuoteNotificationRecipients($recipientSetting);
    $mailer->addAddress(array_shift($recipients));
    foreach ($recipients as $recipient) {
        $mailer->addBCC($recipient);
    }
}

function parseQuoteNotificationRecipients(string $recipientSetting): array
{
    $addresses = preg_split('/[,;]/', $recipientSetting);
    if ($addresses === false || $addresses === []) {
        throw new RuntimeException('Quote notification recipients are missing or invalid.');
    }

    $recipients = [];
    $seen = [];
    foreach ($addresses as $address) {
        $address = trim($address);
        if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Quote notification recipients are missing or invalid.');
        }

        $normalized = strtolower($address);
        if (!isset($seen[$normalized])) {
            $seen[$normalized] = true;
            $recipients[] = $address;
        }
    }

    return $recipients;
}

function buildQuoteEmailHtml(array $quote, array $serviceLabels): string
{
    $rows = [
        'Nombre' => $quote['name'],
        'Empresa' => $quote['company'] !== '' ? $quote['company'] : 'No indicada',
        'Correo electrónico' => $quote['email'],
        'Teléfono / WhatsApp' => $quote['phone'],
        'Especialidades' => implode(', ', $serviceLabels),
    ];

    $tableRows = '';
    foreach ($rows as $label => $value) {
        $tableRows .= '<tr>'
            . '<th align="left" style="padding:12px 14px;border-bottom:1px solid #e5e7eb;color:#475569;font-size:13px;width:34%;">'
            . quoteEmailEscape($label)
            . '</th><td style="padding:12px 14px;border-bottom:1px solid #e5e7eb;color:#1f2937;font-size:14px;">'
            . quoteEmailEscape($value)
            . '</td></tr>';
    }

    return '<!doctype html><html lang="es"><body style="margin:0;padding:24px;background:#f3f4f6;font-family:Arial,sans-serif;color:#1f2937;">'
        . '<div style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;">'
        . '<div style="padding:24px 28px;background:#1b365d;color:#ffffff;">'
        . '<p style="margin:0 0 8px;color:#fed7aa;font-size:12px;font-weight:bold;letter-spacing:1.2px;text-transform:uppercase;">Shalom Constructor S.A.S.</p>'
        . '<h1 style="margin:0;font-size:22px;line-height:1.35;">'
        . quoteEmailEscape(appEnv('QUOTE_EMAIL_SUBJECT', 'Nueva solicitud de cotización - Shalom Constructor'))
        . '</h1>'
        . '<p style="margin:8px 0 0;color:#e2e8f0;font-size:13px;">Recibida el ' . quoteEmailEscape(date('d/m/Y H:i T')) . '</p>'
        . '</div><div style="padding:24px 28px;">'
        . '<p style="margin:0 0 18px;font-size:14px;line-height:1.6;">'
        . quoteEmailEscape(appEnv('QUOTE_EMAIL_INTRO', 'Se recibió una nueva solicitud desde el portal corporativo.'))
        . '</p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">'
        . $tableRows
        . '</table><h2 style="margin:24px 0 10px;color:#1b365d;font-size:16px;">Detalles del proyecto</h2>'
        . '<div style="padding:16px;background:#faf9f6;border:1px solid #e5e7eb;border-radius:8px;font-size:14px;line-height:1.65;white-space:pre-wrap;">'
        . quoteEmailEscape($quote['message'])
        . '</div><p style="margin:22px 0 0;color:#64748b;font-size:12px;">'
        . quoteEmailEscape(appEnv('QUOTE_EMAIL_REPLY_NOTE', 'Puedes responder directamente a este correo para contactar al solicitante.'))
        . '</p>'
        . '</div></div></body></html>';
}

function buildQuoteEmailText(array $quote, array $serviceLabels): string
{
    return appEnv('QUOTE_EMAIL_SUBJECT', 'Nueva solicitud de cotización - Shalom Constructor') . "\n"
        . 'Recibida: ' . date('d/m/Y H:i T') . "\n\n"
        . appEnv('QUOTE_EMAIL_INTRO', 'Se recibió una nueva solicitud desde el portal corporativo.') . "\n\n"
        . 'Nombre: ' . $quote['name'] . "\n"
        . 'Empresa: ' . ($quote['company'] !== '' ? $quote['company'] : 'No indicada') . "\n"
        . 'Correo electrónico: ' . $quote['email'] . "\n"
        . 'Teléfono / WhatsApp: ' . $quote['phone'] . "\n"
        . 'Especialidades: ' . implode(', ', $serviceLabels) . "\n\n"
        . "DETALLES DEL PROYECTO\n"
        . $quote['message'] . "\n\n"
        . appEnv('QUOTE_EMAIL_REPLY_NOTE', 'Puedes responder directamente a este correo para contactar al solicitante.')
        . "\n";
}

function quoteEmailEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
