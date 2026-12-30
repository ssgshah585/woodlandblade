<?php
declare(strict_types=1);
use App\Services\ChatContact;
require_once __DIR__ . '/../app/Services/ChatContact.php';

foreach (ChatContact::countries() as $iso => [$region, $code, $prefix, $pattern]) {
    if (!ctype_digit($code) || preg_match('/^(?:' . $pattern . ')$/D', '12345') === false) {
        throw new RuntimeException($iso);
    }
}
foreach ([
    ['PK','0300 1234567','+923001234567'],
    ['US','(202) 555-0123','+12025550123'],
    ['CA','+1 416 555 0123','+14165550123'],
    ['GB','07911 123456','+447911123456'],
    ['IT','06 6982 1234','+390669821234'],
    ['AE','050 123 4567','+971501234567'],
    ['DE','+49 151 12345678','+4915112345678'],
    ['AU','0412 345 678','+61412345678'],
    ['JP','09012345678','+819012345678'],
] as [$iso, $number, $expected]) {
    $row = ChatContact::parse('Zoë Ali', 'test@example.com', $iso, $number);
    if ($row['customer_phone'] !== $expected || !ChatContact::complete($row)) {
        throw new RuntimeException($iso);
    }
}
foreach ([
    ['', 'test@example.com', 'US', '2025550123'],
    ['Visitor #12', 'test@example.com', 'US', '2025550123'],
    ['Ali', 'bad', 'PK', '03001234567'],
    ['Ali', 'test@example.com', '', '03001234567'],
    ['Ali', 'test@example.com', 'PK', ''],
    ['Ali', 'test@example.com', 'PK', '+12025550123'],
    ['Ali', 'test@example.com', 'GB', '123'],
] as $input) {
    try { ChatContact::parse(...$input); } catch (InvalidArgumentException) { continue; }
    throw new RuntimeException('Invalid contact accepted');
}
echo "Chat contact checks passed\n";
