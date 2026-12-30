<?php
/**
 * Septix Technologies - SMTP Mail Helper
 * Handles direct socket SMTP delivery with SSL/TLS and mail() fallback
 */

require_once __DIR__ . '/config.php';

/**
 * Send an email via authenticated SMTP with graceful fallback to PHP mail()
 *
 * @param string $to Recipient email address
 * @param string $subject Email subject line
 * @param string $htmlBody HTML email content
 * @param string|null $replyToEmail Client email address for direct replies
 * @param string|null $replyToName Client name
 * @param string|null $fromEmail Sender address (defaults to sales@septixtechnologies.com)
 * @param string|null $fromName Sender display name
 * @return bool True if successfully sent, false otherwise
 */
function send_septix_smtp_mail($to, $subject, $htmlBody, $replyToEmail = null, $replyToName = null, $fromEmail = null, $fromName = null) {
    $fromEmail = $fromEmail ?: (defined('SALES_FROM_EMAIL') ? SALES_FROM_EMAIL : 'sales@septixtechnologies.com');
    $fromName  = $fromName  ?: (defined('SALES_FROM_NAME') ? SALES_FROM_NAME : 'Septix Technologies Sales');
    
    $smtpHost = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.hostinger.com';
    $smtpPort = defined('SMTP_PORT') ? (int)SMTP_PORT : 465;
    $smtpUser = defined('SMTP_USER') ? SMTP_USER : $fromEmail;
    $smtpPass = defined('SMTP_PASS') ? SMTP_PASS : '';
    
    // If SMTP credentials (username & password) are configured, attempt direct SMTP delivery
    if (!empty($smtpHost) && !empty($smtpUser) && !empty($smtpPass)) {
        $sent = send_via_direct_smtp($smtpHost, $smtpPort, $smtpUser, $smtpPass, $fromEmail, $fromName, $to, $subject, $htmlBody, $replyToEmail, $replyToName);
        if ($sent) {
            log_mail_event("SMTP SUCCESS: Sent to {$to} (Subject: {$subject})");
            return true;
        }
    }

    // Fallback: Send using native PHP mail() with complete MIME headers
    $sentFallback = send_via_php_mail($to, $subject, $htmlBody, $fromEmail, $fromName, $replyToEmail, $replyToName);
    log_mail_event(($sentFallback ? "PHP_MAIL SUCCESS" : "PHP_MAIL FAILED") . ": Sent to {$to} (Subject: {$subject})");
    return $sentFallback;
}

/**
 * Direct Socket SMTP client implementation supporting SSL (port 465) & TLS/STARTTLS (port 587)
 */
function send_via_direct_smtp($host, $port, $username, $password, $fromEmail, $fromName, $to, $subject, $htmlBody, $replyToEmail = null, $replyToName = null) {
    $timeout = 10;
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        ]
    ]);

    $transport = ($port == 465) ? "ssl://{$host}" : "tcp://{$host}";
    $socket = @stream_socket_client("{$transport}:{$port}", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);

    if (!$socket) {
        log_mail_event("SMTP Connection Error ({$errno}): {$errstr}");
        return false;
    }

    stream_set_timeout($socket, $timeout);

    $read = function() use ($socket) {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $response;
    };

    $send = function($cmd) use ($socket, $read) {
        fputs($socket, $cmd . "\r\n");
        return $read();
    };

    $initial = $read();
    if (substr($initial, 0, 3) !== '220') {
        fclose($socket);
        return false;
    }

    // Send EHLO
    $ehlo = $send("EHLO " . (isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'localhost'));

    // Handle STARTTLS for port 587
    if ($port == 587) {
        $starttls = $send("STARTTLS");
        if (substr($starttls, 0, 3) !== '220') {
            fclose($socket);
            return false;
        }
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            return false;
        }
        $send("EHLO " . (isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'localhost'));
    }

    // Authenticate
    $auth = $send("AUTH LOGIN");
    if (substr($auth, 0, 3) !== '334') {
        fclose($socket);
        return false;
    }

    $authUser = $send(base64_encode($username));
    if (substr($authUser, 0, 3) !== '334') {
        fclose($socket);
        return false;
    }

    $authPass = $send(base64_encode($password));
    if (substr($authPass, 0, 3) !== '235') {
        log_mail_event("SMTP Auth Failed: {$authPass}");
        fclose($socket);
        return false;
    }

    // MAIL FROM & RCPT TO (supports comma-separated multiple recipients)
    $mailFrom = $send("MAIL FROM: <{$fromEmail}>");
    if (substr($mailFrom, 0, 3) !== '250') {
        fclose($socket);
        return false;
    }

    $recipients = array_filter(array_map('trim', explode(',', $to)));
    if (empty($recipients)) {
        fclose($socket);
        return false;
    }

    $acceptedCount = 0;
    foreach ($recipients as $rcpt) {
        $rcptTo = $send("RCPT TO: <{$rcpt}>");
        if (substr($rcptTo, 0, 3) === '250' || substr($rcptTo, 0, 3) === '251') {
            $acceptedCount++;
        } else {
            log_mail_event("SMTP RCPT Rejected ({$rcpt}): {$rcptTo}");
        }
    }

    if ($acceptedCount === 0) {
        fclose($socket);
        return false;
    }

    // DATA
    $data = $send("DATA");
    if (substr($data, 0, 3) !== '354') {
        fclose($socket);
        return false;
    }

    // Format MIME Headers & Body
    $boundary = "----=_Part_" . md5(uniqid(time()));
    $encodedSubject = "=?UTF-8?B?" . base64_encode($subject) . "?=";
    $encodedFromName = "=?UTF-8?B?" . base64_encode($fromName) . "?=";
    $toHeader = implode(', ', array_map(function($r) { return "<{$r}>"; }, $recipients));

    $headers = [
        "From: {$encodedFromName} <{$fromEmail}>",
        "To: {$toHeader}",
        "Subject: {$encodedSubject}",
        "Date: " . date('r'),
        "MIME-Version: 1.0",
        "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
        "X-Mailer: Septix Enterprise Mailer / 1.0"
    ];

    if ($replyToEmail) {
        $encodedReplyName = $replyToName ? "=?UTF-8?B?" . base64_encode($replyToName) . "?= " : '';
        $headers[] = "Reply-To: {$encodedReplyName}<{$replyToEmail}>";
    }

    $plainText = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody));

    $messageContent = implode("\r\n", $headers) . "\r\n\r\n" .
        "--{$boundary}\r\n" .
        "Content-Type: text/plain; charset=UTF-8\r\n" .
        "Content-Transfer-Encoding: 8bit\r\n\r\n" .
        $plainText . "\r\n\r\n" .
        "--{$boundary}\r\n" .
        "Content-Type: text/html; charset=UTF-8\r\n" .
        "Content-Transfer-Encoding: 8bit\r\n\r\n" .
        $htmlBody . "\r\n\r\n" .
        "--{$boundary}--\r\n.";

    $final = $send($messageContent);
    $send("QUIT");
    fclose($socket);

    return (substr($final, 0, 3) === '250');
}

/**
 * Native PHP mail() delivery fallback
 */
function send_via_php_mail($to, $subject, $htmlBody, $fromEmail, $fromName, $replyToEmail = null, $replyToName = null) {
    $encodedSubject = "=?UTF-8?B?" . base64_encode($subject) . "?=";
    $encodedFromName = "=?UTF-8?B?" . base64_encode($fromName) . "?=";

    $headers = [
        "MIME-Version: 1.0",
        "Content-type: text/html; charset=UTF-8",
        "From: {$encodedFromName} <{$fromEmail}>",
        "X-Mailer: PHP/" . phpversion()
    ];

    if ($replyToEmail) {
        $encodedReplyName = $replyToName ? "=?UTF-8?B?" . base64_encode($replyToName) . "?= " : '';
        $headers[] = "Reply-To: {$encodedReplyName}<{$replyToEmail}>";
    }

    return @mail($to, $encodedSubject, $htmlBody, implode("\r\n", $headers));
}

/**
 * Dispatch inquiry notification email to sales/admin (Maulik)
 */
function notify_sales_team_of_inquiry($name, $email, $phone, $company, $service, $message) {
    $to = defined('SALES_NOTIFY_EMAIL') ? SALES_NOTIFY_EMAIL : 'maulik@septixtechnologies.com';
    $from = defined('SALES_FROM_EMAIL') ? SALES_FROM_EMAIL : 'sales@septixtechnologies.com';
    $fromName = defined('SALES_FROM_NAME') ? SALES_FROM_NAME : 'Septix Technologies Sales';
    
    $cleanPhone = preg_replace('/[^0-9+]/', '', $phone);
    $whatsappDigits = ltrim($cleanPhone, '+');
    $whatsappUrl = !empty($whatsappDigits) ? "https://wa.me/{$whatsappDigits}" : '';
    $receivedTime = gmdate('d M Y, h:i A', time() + 4 * 3600);
    
    $subject = "New Project Inquiry: [{$service}] - {$name}";

    $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 20px; color: #1e1548; }
  .email-container { max-width: 620px; margin: 0 auto; background: #ffffff; border-radius: 14px; overflow: hidden; box-shadow: 0 10px 30px rgba(38, 18, 91, 0.08); border: 1px solid #e2e8f0; }
  .email-header { background: linear-gradient(135deg, #1d0c47 0%, #26125b 60%, #3dc1d0 100%); padding: 32px 28px; text-align: center; color: #ffffff; }
  .email-header h1 { margin: 0; font-size: 22px; font-weight: 800; letter-spacing: 0.5px; }
  .email-header p { margin: 6px 0 0; color: #3dc1d0; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
  .email-body { padding: 32px 28px; }
  .alert-pill { display: inline-block; background: rgba(61, 193, 208, 0.15); color: #1d0c47; font-weight: 700; font-size: 12px; padding: 6px 14px; border-radius: 20px; margin-bottom: 20px; }
  .details-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
  .details-table td { padding: 12px 14px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
  .details-table td.label { font-weight: 700; color: #64748b; width: 35%; }
  .details-table td.value { font-weight: 600; color: #0f172a; }
  .message-box { background: #f8fafc; border-left: 4px solid #3dc1d0; padding: 18px; border-radius: 6px; font-size: 14px; line-height: 1.7; color: #334155; margin-bottom: 28px; white-space: pre-wrap; }
  .btn-row { display: flex; gap: 12px; margin-bottom: 20px; }
  .btn { display: inline-block; padding: 12px 22px; border-radius: 8px; font-weight: 700; font-size: 14px; text-decoration: none; text-align: center; }
  .btn-primary { background: #26125b; color: #ffffff !important; }
  .btn-whatsapp { background: #25d366; color: #ffffff !important; }
  .email-footer { background: #f8fafc; padding: 20px 28px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; }
</style>
</head>
<body>
  <div class="email-container">
    <div class="email-header">
      <h1>SEPTIX TECHNOLOGIES</h1>
      <p>New Project Consultation & Quote Request</p>
    </div>
    
    <div class="email-body">
      <span class="alert-pill">Lead Source: septixtechnologies.com</span>
      
      <table class="details-table">
        <tr>
          <td class="label">Client Name:</td>
          <td class="value"><strong>{$name}</strong></td>
        </tr>
        <tr>
          <td class="label">Email Address:</td>
          <td class="value"><a href="mailto:{$email}" style="color: #26125b; font-weight: 700;">{$email}</a></td>
        </tr>
        <tr>
          <td class="label">Phone / WhatsApp:</td>
          <td class="value">
            <a href="tel:{$cleanPhone}" style="color: #26125b; font-weight: 700;">{$phone}</a>
            <!-- whatsapp link -->
          </td>
        </tr>
        <tr>
          <td class="label">Company Name:</td>
          <td class="value">{$company}</td>
        </tr>
        <tr>
          <td class="label">Requested Service:</td>
          <td class="value" style="color: #0284c7; font-weight: 700;">{$service}</td>
        </tr>
        <tr>
          <td class="label">Received Time:</td>
          <td class="value">{$receivedTime} GST (Dubai UTC+4)</td>
        </tr>
      </table>

      <h3 style="font-size: 15px; margin: 0 0 10px; color: #1e1548;">Project Scope & Client Requirements:</h3>
      <div class="message-box">{$message}</div>

      <div style="text-align: center; margin-top: 25px;">
        <a href="mailto:{$email}?subject=Re:%20Septix%20Technologies%20Project%20Consultation" class="btn btn-primary" style="margin-right: 8px;">Reply via Email</a>
        <a href="{$whatsappUrl}" class="btn btn-whatsapp" target="_blank">Chat on WhatsApp</a>
      </div>
    </div>
    
    <div class="email-footer">
      Sent from Septix Technologies Automated Sales Dispatcher &bull; sales@septixtechnologies.com<br>
      Recipient: maulik@septixtechnologies.com
    </div>
  </div>
</body>
</html>
HTML;

    return send_septix_smtp_mail($to, $subject, $html, $email, $name, $from, $fromName);
}

/**
 * Dispatch polite automated confirmation email to the client
 */
function send_inquiry_client_confirmation($clientName, $clientEmail, $service) {
    $from = defined('SALES_FROM_EMAIL') ? SALES_FROM_EMAIL : 'sales@septixtechnologies.com';
    $fromName = defined('SALES_FROM_NAME') ? SALES_FROM_NAME : 'Septix Technologies Sales';
    $subject = "Thank you for contacting Septix Technologies [Inquiry Received]";

    $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background-color: #f4f6f9; margin: 0; padding: 20px; color: #1e1548; }
  .box { max-width: 580px; margin: 0 auto; background: #ffffff; border-radius: 14px; overflow: hidden; border: 1px solid #e2e8f0; }
  .head { background: linear-gradient(135deg, #1d0c47 0%, #26125b 100%); padding: 30px; text-align: center; color: #ffffff; }
  .body { padding: 30px; line-height: 1.7; font-size: 15px; color: #334155; }
  .foot { background: #f8fafc; padding: 18px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; }
</style>
</head>
<body>
  <div class="box">
    <div class="head">
      <h1 style="margin: 0; font-size: 22px;">SEPTIX TECHNOLOGIES</h1>
      <p style="margin: 6px 0 0; color: #3dc1d0; font-size: 13px;">Dubai &bull; UAE &bull; Global Technology</p>
    </div>
    <div class="body">
      <p>Dear <strong>{$clientName}</strong>,</p>
      <p>Thank you for reaching out to <strong>Septix Technologies</strong> regarding your project requirements for <strong>{$service}</strong>.</p>
      <p>Our solutions engineering team in Dubai has received your consultation request and is currently reviewing the technical details. A senior enterprise consultant will get in touch with you shortly (typically within 24 hours).</p>
      <p>If you require immediate assistance or wish to discuss an urgent UAE project timeline, feel free to contact us directly:</p>
      <ul>
        <li><strong>Phone:</strong> <a href="tel:+971527621316" style="color: #26125b;">+971-527621316</a></li>
        <li><strong>WhatsApp:</strong> <a href="https://wa.me/971527621316" style="color: #128c7e;">Chat with us on WhatsApp</a></li>
        <li><strong>Email:</strong> <a href="mailto:info@septixtechnologies.com" style="color: #26125b;">info@septixtechnologies.com</a></li>
      </ul>
      <p style="margin-top: 25px;">Warm regards,<br><strong>Septix Technologies Client Engagement Team</strong><br>City Center, Al Fahidi, Dubai, UAE</p>
    </div>
    <div class="foot">
      &copy; Septix Technologies. All Rights Reserved. &bull; <a href="https://septixtechnologies.com" style="color: #64748b; text-decoration: none;">septixtechnologies.com</a>
    </div>
  </div>
</body>
</html>
HTML;

    return send_septix_smtp_mail($clientEmail, $subject, $html, null, null, $from, $fromName);
}

/**
 * Log mail events for diagnostic inspection
 */
function log_mail_event($message) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $logFile = $logDir . '/mail.log';
    $entry = "[" . date('Y-m-d H:i:s') . "] " . $message . PHP_EOL;
    @file_put_contents($logFile, $entry, FILE_APPEND);
}
