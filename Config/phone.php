<?php
// Phone numbers are saved as one text, e.g. "+961 3 123 456". The forms split off the country code.

// Codes offered in the dropdown: code => [Arabic name, English name].
// Any other country works too: type the number starting with + or 00.
const COUNTRY_CODES = [
    '961' => ['لبنان', 'Lebanon'],
    '963' => ['سوريا', 'Syria'],
    '970' => ['فلسطين', 'Palestine'],
    '962' => ['الأردن', 'Jordan'],
    '964' => ['العراق', 'Iraq'],
    '20' => ['مصر', 'Egypt'],
    '966' => ['السعودية', 'Saudi Arabia'],
    '971' => ['الإمارات', 'United Arab Emirates'],
    '974' => ['قطر', 'Qatar'],
    '965' => ['الكويت', 'Kuwait'],
    '973' => ['البحرين', 'Bahrain'],
    '968' => ['عُمان', 'Oman'],
    '967' => ['اليمن', 'Yemen'],
    '249' => ['السودان', 'Sudan'],
    '218' => ['ليبيا', 'Libya'],
    '216' => ['تونس', 'Tunisia'],
    '213' => ['الجزائر', 'Algeria'],
    '212' => ['المغرب', 'Morocco'],
    '222' => ['موريتانيا', 'Mauritania'],
    '252' => ['الصومال', 'Somalia'],
    '90' => ['تركيا', 'Turkey'],
    '49' => ['ألمانيا', 'Germany'],
    '33' => ['فرنسا', 'France'],
    '44' => ['بريطانيا', 'United Kingdom'],
    '46' => ['السويد', 'Sweden'],
    '45' => ['الدنمارك', 'Denmark'],
    '31' => ['هولندا', 'Netherlands'],
    '32' => ['بلجيكا', 'Belgium'],
    '39' => ['إيطاليا', 'Italy'],
    '1' => ['الولايات المتحدة / كندا', 'United States / Canada'],
    '55' => ['البرازيل', 'Brazil'],
    '61' => ['أستراليا', 'Australia'],
];

// Does it start with a country code, written as + or 00?
function has_country_code(string $phone): bool
{
    return (bool) preg_match('/^(\+|00)\s*[1-9]/', western_digits(trim($phone)));
}

// Split a saved number into [code, rest]. The code is '' when there is none or it isn't in the list.
function phone_parts(string $phone): array
{
    $phone = trim($phone);
    if (has_country_code($phone)) {
        $rest = preg_replace('/^(\+|00)\s*/', '', western_digits($phone));
        foreach (array_keys(COUNTRY_CODES) as $code) { // no code in the list is the start of another
            if (str_starts_with($rest, (string) $code)) {
                return [(string) $code, ltrim(substr($rest, strlen((string) $code)), ' -')];
            }
        }
    }
    return ['', $phone];
}

// The number to save. A code typed with the number wins over the one chosen in the dropdown.
function phone_join(string $code, string $number): string
{
    $number = trim($number);
    if (has_country_code($number)) {
        [$code, $number] = phone_parts($number);
    }
    $western = western_digits($number);
    if (!isset(COUNTRY_CODES[$code]) || !preg_match('/^[(\d]/', $western)) {
        return $number;
    }
    if ($code !== '39') { // the first 0 is only for calls inside the country, except in Italy
        $western = preg_replace('/^(\(?)0/', '$1', $western);
    }
    return "+$code $western";
}

// Digits for a wa.me link, or null if the number has no country code
function whatsapp_number(string $phone): ?string
{
    if (!has_country_code($phone)) {
        return null;
    }
    $digits = preg_replace('/\D/', '', phone_join('', $phone));
    $digits = preg_replace('/^00/', '', $digits);
    return strlen($digits) >= 8 && strlen($digits) <= 15 ? $digits : null;
}

// Code preselected for a new number: the one of the person added last, if they have one
function default_country_code(): string
{
    $phone = $GLOBALS['pdo']->query("SELECT phone FROM beneficiaries WHERE phone LIKE '+%' ORDER BY id DESC LIMIT 1")->fetchColumn();
    return $phone ? phone_parts($phone)[0] : '';
}
