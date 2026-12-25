<?php
declare(strict_types=1);

/**
 * Return SMTP and mail sender settings from environment variables.
 */
function mail_config(): array
{
    $encryption = strtolower(trim((string) (getenv('SMTP_ENCRYPTION') ?: 'none')));
    if (!in_array($encryption, ['none', 'tls', 'ssl'], true)) {
        $encryption = 'none';
    }

    return [
        'host' => trim((string) (getenv('SMTP_HOST') ?: '127.0.0.1')),
        'port' => (int) (getenv('SMTP_PORT') ?: 1025),
        'encryption' => $encryption,
        'username' => (string) (getenv('SMTP_USER') ?: ''),
        'password' => (string) (getenv('SMTP_PASS') ?: ''),
        'from' => trim((string) (getenv('MAIL_FROM') ?: 'no-reply@giangduong.local')),
        'from_name' => trim((string) (getenv('MAIL_FROM_NAME') ?: 'Quản lý giảng đường')),
        'timeout' => (int) (getenv('SMTP_TIMEOUT') ?: 15),
    ];
}

/**
 * Return the configured frontend base URL without a trailing slash.
 */
function frontend_base_url(): string
{
    return rtrim(trim((string) (getenv('FRONTEND_URL') ?: 'http://localhost:5173')), '/');
}

/**
 * Read a complete single- or multi-line SMTP reply and verify its status code.
 */
function smtp_expect($socket, array $expectedCodes): string
{
    $response = '';
    while (($line = fgets($socket, 2048)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }

    if ($response === '') {
        throw new RuntimeException('Empty SMTP response or connection closed.');
    }

    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        throw new RuntimeException(sprintf('Unexpected SMTP code %d: %s', $code, trim($response)));
    }

    return $response;
}

/**
 * Write a command line to the SMTP socket and validate the expected reply code.
 */
function smtp_command($socket, string $command, array $expectedCodes): string
{
    $written = fwrite($socket, $command . "\r\n");
    if ($written === false) {
        throw new RuntimeException('Failed to write command to SMTP socket.');
    }
    return smtp_expect($socket, $expectedCodes);
}

/**
 * Encode a UTF-8 header value using RFC 2047 Base64 encoding.
 */
function mail_encode_header(string $value): string
{
    $clean = str_replace(["\r", "\n"], '', $value);
    if ($clean === '') {
        return '';
    }
    if (preg_match('/^[\x20-\x7E]+$/', $clean) === 1 && !str_contains($clean, '=?')) {
        return $clean;
    }
    return '=?UTF-8?B?' . base64_encode($clean) . '?=';
}

/**
 * Send a real email over SMTP (supports plain SMTP, STARTTLS on port 587, and SSL on port 465).
 * Returns true on success, false on failure (logging diagnostic details without sensitive body text).
 */
function send_mail(string $to, string $subject, string $htmlBody, ?string $textBody = null): bool
{
    $toClean = trim(str_replace(["\r", "\n"], '', $to));
    if (filter_var($toClean, FILTER_VALIDATE_EMAIL) === false) {
        error_log('[mail] Invalid recipient email address.');
        return false;
    }

    $config = mail_config();
    $fromClean = trim(str_replace(["\r", "\n"], '', $config['from']));
    if (filter_var($fromClean, FILTER_VALIDATE_EMAIL) === false) {
        error_log('[mail] Invalid MAIL_FROM configuration.');
        return false;
    }

    $host = $config['host'];
    $port = $config['port'];
    if ($host === '' || $port <= 0 || $port > 65535) {
        error_log('[mail] Invalid SMTP host or port configuration.');
        return false;
    }

    $transport = $config['encryption'] === 'ssl' ? 'ssl://' : 'tcp://';
    $socket = @stream_socket_client(
        $transport . $host . ':' . $port,
        $errno,
        $errstr,
        $config['timeout'],
        STREAM_CLIENT_CONNECT
    );

    if ($socket === false) {
        error_log(sprintf('[mail] SMTP connect failed (%s:%d): [%d] %s', $host, $port, $errno, $errstr));
        return false;
    }

    try {
        stream_set_timeout($socket, $config['timeout']);
        smtp_expect($socket, [220]);

        $ehloHost = preg_replace('/[^a-zA-Z0-9.-]/', '', gethostname() ?: 'localhost') ?: 'localhost';
        smtp_command($socket, 'EHLO ' . $ehloHost, [250]);

        if ($config['encryption'] === 'tls') {
            smtp_command($socket, 'STARTTLS', [220]);
            $cryptoOk = stream_socket_enable_crypto(
                $socket,
                true,
                STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT
            );
            if ($cryptoOk !== true) {
                throw new RuntimeException('Failed to establish STARTTLS encryption.');
            }
            smtp_command($socket, 'EHLO ' . $ehloHost, [250]);
        }

        if ($config['username'] !== '') {
            smtp_command($socket, 'AUTH LOGIN', [334]);
            smtp_command($socket, base64_encode($config['username']), [334]);
            smtp_command($socket, base64_encode($config['password']), [235]);
        }

        smtp_command($socket, 'MAIL FROM:<' . $fromClean . '>', [250]);
        smtp_command($socket, 'RCPT TO:<' . $toClean . '>', [250, 251]);
        smtp_command($socket, 'DATA', [354]);

        $plainText = $textBody ?? strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));
        $boundary = 'b_' . bin2hex(random_bytes(12));
        $domain = substr(strrchr($fromClean, '@') ?: '@localhost', 1);
        $messageId = sprintf('<%s@%s>', bin2hex(random_bytes(12)), $domain);

        $fromHeader = $config['from_name'] !== ''
            ? sprintf('%s <%s>', mail_encode_header($config['from_name']), $fromClean)
            : '<' . $fromClean . '>';

        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'Message-ID: ' . $messageId,
            'From: ' . $fromHeader,
            'To: <' . $toClean . '>',
            'Subject: ' . mail_encode_header($subject),
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $body = '--' . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($plainText), 76, "\r\n")
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($htmlBody), 76, "\r\n")
            . '--' . $boundary . "--\r\n";

        $rawMessage = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        // Dot-stuff lines beginning with a period per RFC 5321.
        $safeMessage = preg_replace('/^\./m', '..', $rawMessage);

        $written = fwrite($socket, $safeMessage . "\r\n.\r\n");
        if ($written === false) {
            throw new RuntimeException('Failed to transmit email payload.');
        }
        smtp_expect($socket, [250]);

        @fwrite($socket, "QUIT\r\n");
        return true;
    } catch (Throwable $exception) {
        error_log('[mail] SMTP error: ' . $exception->getMessage());
        return false;
    } finally {
        fclose($socket);
    }
}

/**
 * Send account activation email for screen No12/No13.
 */
function send_activation_email(string $to, string $name, string $token): bool
{
    $activateUrl = frontend_base_url() . '/activate?token=' . rawurlencode($token);
    $subject = '[Quản lý giảng đường] Kích hoạt tài khoản';

    $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeUrl = htmlspecialchars($activateUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $htmlBody = '<p>Xin chào ' . $safeName . ',</p>'
        . '<p>Bạn vừa đăng ký tài khoản bằng email này. Bấm vào liên kết sau để kích hoạt (hiệu lực 24 giờ; quá hạn tài khoản sẽ bị xóa):<br>'
        . '<a href="' . $safeUrl . '">' . $safeUrl . '</a></p>'
        . '<p>Nếu bạn không đăng ký, hãy bỏ qua email này.</p>';

    $textBody = "Xin chào {$name},\n"
        . "Bạn vừa đăng ký tài khoản bằng email này. Bấm vào liên kết sau để kích hoạt (hiệu lực 24 giờ; quá hạn tài khoản sẽ bị xóa):\n"
        . "{$activateUrl}\n"
        . "Nếu bạn không đăng ký, hãy bỏ qua email này.\n";

    return send_mail($to, $subject, $htmlBody, $textBody);
}

/**
 * Send new randomly generated password email when admin resets a user's password (No11).
 */
function send_reset_password_email(string $to, string $name, string $newPassword): bool
{
    $subject = '[Quản lý giảng đường] Mật khẩu mới của bạn';

    $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safePassword = htmlspecialchars($newPassword, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $htmlBody = '<p>Xin chào ' . $safeName . ',</p>'
        . '<p>Theo yêu cầu của bạn, quản trị viên đã cấp lại mật khẩu.<br>'
        . 'Mật khẩu mới: <b>' . $safePassword . '</b><br>'
        . 'Hãy đăng nhập và đổi mật khẩu ngay tại màn hình Hồ sơ.<br>'
        . 'Nếu bạn không yêu cầu, hãy liên hệ quản trị viên.</p>';

    $textBody = "Xin chào {$name},\n"
        . "Theo yêu cầu của bạn, quản trị viên đã cấp lại mật khẩu.\n"
        . "Mật khẩu mới: {$newPassword}\n"
        . "Hãy đăng nhập và đổi mật khẩu ngay tại màn hình Hồ sơ.\n"
        . "Nếu bạn không yêu cầu, hãy liên hệ quản trị viên.\n";

    return send_mail($to, $subject, $htmlBody, $textBody);
}
