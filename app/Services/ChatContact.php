<?php
declare(strict_types=1);

namespace App\Services;

final class ChatContact
{
    public static function countries(): array
    {
        static $countries;
        return $countries ??= json_decode(file_get_contents(__DIR__ . '/../../config/chat-phone.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function validName(string $name): bool
    {
        return mb_strlen($name) <= 120 && preg_match('/\p{L}/u', $name)
            && !preg_match('/[\p{Cc}<>@]|^(?:visitor|guest|anonymous|customer|you)(?:\s*#?\s*\d+)?$/iu', trim($name));
    }

    public static function complete(?array $row): bool
    {
        if (!$row || !self::validName((string) $row['customer_name'])
            || !filter_var($row['customer_email'], FILTER_VALIDATE_EMAIL)
            || !preg_match('/^\+[1-9]\d{4,14}$/D', (string) $row['customer_phone'])) {
            return false;
        }
        foreach (self::countries() as [, $code,, $pattern]) {
            if (preg_match('/^\+' . $code . '(?:' . $pattern . ')$/D', $row['customer_phone'])) {
                return true;
            }
        }
        return false;
    }

    public static function parse(string $name, string $email, string $country, string $phone): array
    {
        $name = trim($name);
        $email = trim($email);
        if (!self::validName($name)) {
            throw new \InvalidArgumentException('Enter your name.');
        }
        if (strlen($email) > 180 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Enter a valid email address.');
        }
        $region = self::countries()[$country] ?? null;
        if (!$region) {
            throw new \InvalidArgumentException('Select your country or region.');
        }
        [, $code, $prefix, $pattern] = $region;
        $number = preg_replace('/[\s().-]+/', '', $phone);
        if (str_starts_with($number, '00')) {
            $number = '+' . substr($number, 2);
        }
        if (str_starts_with($number, '+' . $code)) {
            $number = substr($number, strlen($code) + 1);
        }
        $options = [$number];
        if ($prefix !== '' && str_starts_with($number, $prefix)) {
            $options[] = substr($number, strlen($prefix));
        }
        foreach ($options as $local) {
            $full = '+' . $code . $local;
            if (preg_match('/^\+[1-9]\d{4,14}$/D', $full) && preg_match('/^(?:' . $pattern . ')$/D', $local)
                && !preg_match('/^0+$/D', $local)) {
                return ['customer_name' => $name, 'customer_email' => $email, 'customer_phone' => $full];
            }
        }
        throw new \InvalidArgumentException('Check the phone number and selected country code.');
    }
}
