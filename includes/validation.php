<?php
/**
 * Generic input rules shared by every part of Crab (drivers, passengers, admin).
 */

/** "0123456789", "+60 12-345 6789" → "012-3456789". Returns null if not a Malaysian mobile number. */
function normalize_phone(string $raw): ?string
{
    $d = preg_replace('/\D/', '', $raw);
    if (str_starts_with($d, '60')) $d = '0' . substr($d, 2);
    if (!preg_match('/^01\d{8,9}$/', $d)) return null;
    return substr($d, 0, 3) . '-' . substr($d, 3);
}

/** Person's name: letters, spaces and . ' / @ - (covers "bin", "a/l", "@" in Malaysian names). */
function validate_person_name(string $name): ?string
{
    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) return 'Enter your full name (3–100 characters).';
    if (!preg_match("/^[\p{L} .'\/@-]+$/u", $name)) return 'Name can only contain letters, spaces and . \' / @ -';
    return null;
}

/** Password rule used at registration and when changing a password. */
function validate_new_password(string $pw, string $confirm): ?string
{
    if (strlen($pw) < 8) return 'Use at least 8 characters.';
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) return 'Use a mix of letters and numbers.';
    if ($pw !== $confirm) return 'The two passwords don\'t match.';
    return null;
}

/* ---------- MyKad (IC) numbers — drivers and passengers ---------- */

/** "900101145678" → "900101-12-5678" (checks the birth date part too) */
function normalize_ic(string $raw): ?string
{
    $d = preg_replace('/\D/', '', $raw);
    if (strlen($d) !== 12) return null;
    if (ic_birth_date($d) === null) return null;   // not a real date, e.g. 30 Feb
    return substr($d, 0, 6) . '-' . substr($d, 6, 2) . '-' . substr($d, 8);
}

/**
 * Birth date written in a MyKad number (YYMMDD…), e.g. "900514-10-1283" → "1990-05-14".
 * Years up to this year's two digits are 20xx, the rest 19xx. Null if it isn't a real date.
 */
function ic_birth_date(?string $ic): ?string
{
    $d = preg_replace('/\D/', '', (string)$ic);
    if (strlen($d) !== 12) return null;
    $yy = (int)substr($d, 0, 2);
    $year = ($yy <= (int)date('y') ? 2000 : 1900) + $yy;
    $mm = (int)substr($d, 2, 2);
    $dd = (int)substr($d, 4, 2);
    return checkdate($mm, $dd, $year) ? sprintf('%04d-%02d-%02d', $year, $mm, $dd) : null;
}

/** Gender written in a MyKad number: the last digit is odd for male, even for female. */
function ic_gender(?string $ic): ?string
{
    $d = preg_replace('/\D/', '', (string)$ic);
    return strlen($d) === 12 ? ((int)substr($d, -1) % 2 ? 'male' : 'female') : null;
}
