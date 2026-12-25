<?php
declare(strict_types=1);

return [
    'name' => 'LMS',
    'env' => getenv('APP_ENV') ?: 'production',
    'debug' => (getenv('APP_DEBUG') ?: '0') === '1',
    'url' => getenv('APP_URL') ?: 'http://localhost/learning-management-system/public',
    'timezone' => 'UTC',
    'mail_from' => getenv('MAIL_FROM') ?: 'no-reply@lms.test',
    'mail_verification_ttl_hours' => 24,
];