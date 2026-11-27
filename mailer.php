<?php
// Central Mailer Helper for Horizon Intermediate College

if (!function_exists('sendEmail')) {
    function sendEmail($toEmail, $toName, $subject, $bodyHtml) {
        $config = @include 'mail_config.php';
        if (!is_array($config)) {
            $config = [
                'driver'     => 'mail',
                'from_email' => 'admissions@horizon.edu.pk',
                'from_name'  => 'Horizon Intermediate College',
            ];
        }

        $fromEmail = $config['from_email'] ?? 'admissions@horizon.edu.pk';
        $fromName  = $config['from_name'] ?? 'Horizon Intermediate College';

        // Check if SMTP credentials are fully provided for socket SMTP
        if (($config['driver'] ?? 'mail') === 'smtp' && !empty($config['host']) && !empty($config['username']) && !empty($config['password'])) {
            try {
                $host = $config['host'];
                $port = $config['port'] ?? 587;
                $user = $config['username'];
                $pass = $config['password'];
                $enc  = strtolower($config['encryption'] ?? 'tls');

                $remoteHost = ($enc === 'ssl' ? 'ssl://' : '') . $host;
                $socket = @fsockopen($remoteHost, $port, $errno, $errstr, 10);
                if ($socket) {
                    fgets($socket, 512);
                    fputs($socket, "EHLO " . gethostname() . "\r\n");
                    fgets($socket, 512);

                    if ($enc === 'tls') {
                        fputs($socket, "STARTTLS\r\n");
                        fgets($socket, 512);
                        stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT);
                        fputs($socket, "EHLO " . gethostname() . "\r\n");
                        fgets($socket, 512);
                    }

                    fputs($socket, "AUTH LOGIN\r\n");
                    fgets($socket, 512);
                    fputs($socket, base64_encode($user) . "\r\n");
                    fgets($socket, 512);
                    fputs($socket, base64_encode($pass) . "\r\n");
                    fgets($socket, 512);

                    fputs($socket, "MAIL FROM: <$fromEmail>\r\n");
                    fgets($socket, 512);
                    fputs($socket, "RCPT TO: <$toEmail>\r\n");
                    fgets($socket, 512);
                    fputs($socket, "DATA\r\n");
                    fgets($socket, 512);

                    $headers  = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$fromEmail>\r\n";
                    $headers .= "To: =?UTF-8?B?" . base64_encode($toName) . "?= <$toEmail>\r\n";
                    $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
                    $headers .= "MIME-Version: 1.0\r\n";
                    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

                    fputs($socket, $headers . "\r\n" . $bodyHtml . "\r\n.\r\n");
                    fgets($socket, 512);
                    fputs($socket, "QUIT\r\n");
                    fclose($socket);

                    error_log("Email dispatched via SMTP to $toEmail");
                    return true;
                }
            } catch (Exception $e) {
                error_log("SMTP Error: " . $e->getMessage());
            }
        }

        // Fallback to PHP mail()
        $headers  = "From: " . sprintf('=?UTF-8?B?%s?= <%s>', base64_encode($fromName), $fromEmail) . "\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

        @mail($toEmail, '=?UTF-8?B?' . base64_encode($subject) . '?=', $bodyHtml, $headers);
        error_log("Email dispatched to $toEmail: $subject");
        return true;
    }
}

if (!function_exists('sendOTPEmail')) {
    function sendOTPEmail($toEmail, $toName, $otp) {
        $subject = "Password Reset OTP — Horizon Intermediate College";
        $body = "
        <div style='font-family:Arial,sans-serif;background-color:#0F1830;color:#EDF0F7;padding:30px;border-radius:12px;max-width:560px;margin:0 auto;'>
            <h2 style='color:#C9A24B;margin-top:0;'>Horizon Intermediate College</h2>
            <p style='font-size:15px;'>Hello " . htmlspecialchars($toName) . ",</p>
            <p style='font-size:15px;'>You requested a password reset for your account. Please use the following One-Time Password (OTP) to reset your password:</p>
            <div style='background:rgba(201,162,75,0.15);border:1px solid #C9A24B;padding:16px;text-align:center;border-radius:8px;margin:20px 0;'>
                <span style='font-size:28px;font-weight:bold;letter-spacing:6px;color:#C9A24B;'>" . htmlspecialchars($otp) . "</span>
            </div>
            <p style='font-size:13px;color:#9AA6C4;'>This OTP is valid for 15 minutes. If you did not request this password reset, please ignore this message.</p>
            <hr style='border:none;border-top:1px solid rgba(255,255,255,0.1);margin:20px 0;'>
            <p style='font-size:11px;color:#6B7A99;text-align:center;'>Horizon Intermediate College · Session 2026–27</p>
        </div>";
        return sendEmail($toEmail, $toName, $subject, $body);
    }
}

if (!function_exists('sendFacultyWelcomeEmail')) {
    function sendFacultyWelcomeEmail($toEmail, $toName, $facultyId, $initialPassword) {
        $subject = "Welcome to Horizon Intermediate College — Faculty Account Credentials";
        $body = "
        <div style='font-family:Arial,sans-serif;background-color:#0F1830;color:#EDF0F7;padding:30px;border-radius:12px;max-width:560px;margin:0 auto;'>
            <h2 style='color:#C9A24B;margin-top:0;'>Faculty Account Details</h2>
            <p style='font-size:15px;'>Dear " . htmlspecialchars($toName) . ",</p>
            <p style='font-size:15px;'>Your Faculty account for Horizon Intermediate College has been created by the Administration.</p>
            <div style='background:rgba(255,255,255,0.06);border:1px solid rgba(201,162,75,0.3);padding:18px;border-radius:8px;margin:20px 0;'>
                <p style='margin:4px 0;'><strong>Faculty Name:</strong> " . htmlspecialchars($toName) . "</p>
                <p style='margin:4px 0;'><strong>Faculty ID:</strong> F-" . sprintf('%03d', $facultyId) . "</p>
                <p style='margin:4px 0;'><strong>Login Email:</strong> " . htmlspecialchars($toEmail) . "</p>
                <p style='margin:4px 0;'><strong>Initial Password:</strong> <span style='font-family:monospace;color:#C9A24B;'>" . htmlspecialchars($initialPassword) . "</span></p>
            </div>
            <p style='font-size:14px;color:#E9D9AE;'><strong>Important:</strong> Please log in to the Faculty Portal and change your initial password immediately under Settings &rarr; Change Password.</p>
            <hr style='border:none;border-top:1px solid rgba(255,255,255,0.1);margin:20px 0;'>
            <p style='font-size:11px;color:#6B7A99;text-align:center;'>Horizon Intermediate College · Session 2026–27</p>
        </div>";
        return sendEmail($toEmail, $toName, $subject, $body);
    }
}

if (!function_exists('sendStudentWelcomeEmail')) {
    function sendStudentWelcomeEmail($toEmail, $toName, $rollNo, $initialPassword) {
        $subject = "Welcome to Horizon Intermediate College — Student Account Credentials";
        $body = "
        <div style='font-family:Arial,sans-serif;background-color:#0F1830;color:#EDF0F7;padding:30px;border-radius:12px;max-width:560px;margin:0 auto;'>
            <h2 style='color:#C9A24B;margin-top:0;'>Student Portal Access</h2>
            <p style='font-size:15px;'>Dear " . htmlspecialchars($toName) . ",</p>
            <p style='font-size:15px;'>Welcome to Horizon Intermediate College! Your student account is ready.</p>
            <div style='background:rgba(255,255,255,0.06);border:1px solid rgba(201,162,75,0.3);padding:18px;border-radius:8px;margin:20px 0;'>
                <p style='margin:4px 0;'><strong>Student Name:</strong> " . htmlspecialchars($toName) . "</p>
                <p style='margin:4px 0;'><strong>Roll Number:</strong> " . htmlspecialchars($rollNo) . "</p>
                <p style='margin:4px 0;'><strong>Login Email:</strong> " . htmlspecialchars($toEmail) . "</p>
                <p style='margin:4px 0;'><strong>Initial Password:</strong> <span style='font-family:monospace;color:#C9A24B;'>" . htmlspecialchars($initialPassword) . "</span></p>
            </div>
            <p style='font-size:14px;color:#E9D9AE;'><strong>Important:</strong> Log in to your Student Portal and change your initial password as soon as possible.</p>
            <hr style='border:none;border-top:1px solid rgba(255,255,255,0.1);margin:20px 0;'>
            <p style='font-size:11px;color:#6B7A99;text-align:center;'>Horizon Intermediate College · Session 2026–27</p>
        </div>";
        return sendEmail($toEmail, $toName, $subject, $body);
    }
}

if (!function_exists('sendParentWelcomeEmail')) {
    function sendParentWelcomeEmail($toEmail, $toName, $initialPassword, $childName) {
        $subject = "Parent Portal Credentials — Horizon Intermediate College";
        $body = "
        <div style='font-family:Arial,sans-serif;background-color:#0F1830;color:#EDF0F7;padding:30px;border-radius:12px;max-width:560px;margin:0 auto;'>
            <h2 style='color:#C9A24B;margin-top:0;'>Parent Portal Access</h2>
            <p style='font-size:15px;'>Dear " . htmlspecialchars($toName) . ",</p>
            <p style='font-size:15px;'>Your Parent Portal account has been initialized following the admission of your child, <strong>" . htmlspecialchars($childName) . "</strong>.</p>
            <div style='background:rgba(255,255,255,0.06);border:1px solid rgba(201,162,75,0.3);padding:18px;border-radius:8px;margin:20px 0;'>
                <p style='margin:4px 0;'><strong>Parent Name:</strong> " . htmlspecialchars($toName) . "</p>
                <p style='margin:4px 0;'><strong>Login Email / Contact:</strong> " . htmlspecialchars($toEmail) . "</p>
                <p style='margin:4px 0;'><strong>Initial Password:</strong> <span style='font-family:monospace;color:#C9A24B;'>" . htmlspecialchars($initialPassword) . "</span></p>
                <p style='margin:4px 0;'><strong>Enrolled Child:</strong> " . htmlspecialchars($childName) . "</p>
            </div>
            <p style='font-size:14px;color:#E9D9AE;'>Please log in to the Parent Portal to track attendance, test marks, and academic progress.</p>
            <hr style='border:none;border-top:1px solid rgba(255,255,255,0.1);margin:20px 0;'>
            <p style='font-size:11px;color:#6B7A99;text-align:center;'>Horizon Intermediate College · Session 2026–27</p>
        </div>";
        return sendEmail($toEmail, $toName, $subject, $body);
    }
}
