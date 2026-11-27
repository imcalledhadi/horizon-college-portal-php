<?php
// Configurable Email / SMTP Settings
return [
    'driver'     => 'smtp', // 'smtp' or 'mail'
    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'username'   => '', // Enter SMTP username when configured
    'password'   => '', // Enter SMTP password when configured
    'encryption' => 'tls', // 'tls', 'ssl', or ''
    'from_email' => 'admissions@horizon.edu.pk',
    'from_name'  => 'Horizon Intermediate College',
];
