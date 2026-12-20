<?php

namespace App\Support;

/**
 * The centre's founders, shown on the About and Contact pages.
 * Qualification abbreviations stay in English in both languages.
 */
class Team
{
    public static function founders(): array
    {
        return [
            [
                'slug' => 'safdar-ali',
                'name' => ['en' => 'Safdar Ali', 'ur' => 'صفدر علی'],
                'photo' => 'images/team/safdar-ali.webp',
                'qualifications' => ['BS Audiology (QAMC)', 'MS-SLHS (UOL)', 'PDAHD (Austria)', 'MPCIP'],
                'honour' => null,
                'roles' => [
                    'en' => ['Consultant Audiologist', 'Head of Audiology Department, Bahawal Victoria Hospital, Bahawalpur', 'Hearing Aid & Cochlear Implant Specialist'],
                    'ur' => ['کنسلٹنٹ آڈیالوجسٹ', 'سربراہ شعبۂ آڈیالوجی، بہاول وکٹوریہ ہسپتال، بہاولپور', 'آلۂ سماعت اور کوکلیئر امپلانٹ اسپیشلسٹ'],
                ],
                'former' => [
                    'en' => ['Audiologist, DHQ Hospital Bahawalnagar', 'Audiologist, Audiology Centre Lahore'],
                    'ur' => ['آڈیالوجسٹ، ڈی ایچ کیو ہسپتال بہاولنگر', 'آڈیالوجسٹ، آڈیالوجی سینٹر لاہور'],
                ],
                'phone' => '0300 7862185',
            ],
            [
                'slug' => 'adnan-anwar',
                'name' => ['en' => 'M. Adnan Anwar', 'ur' => 'محمد عدنان انور'],
                'photo' => 'images/team/adnan-anwar.webp',
                'qualifications' => ['BS Audiology (QAMC)', 'MS-SLHS (UOL)', 'PDAHD (Austria)', 'MPCIP'],
                'honour' => ['en' => 'Gold Medalist', 'ur' => 'گولڈ میڈلسٹ'],
                'roles' => [
                    'en' => ['Consultant Audiologist', 'Head of Audiology Department, Sadiq Abbasi Hospital, Bahawalpur', 'Hearing Aid & Cochlear Implant Specialist'],
                    'ur' => ['کنسلٹنٹ آڈیالوجسٹ', 'سربراہ شعبۂ آڈیالوجی، صادق عباسی ہسپتال، بہاولپور', 'آلۂ سماعت اور کوکلیئر امپلانٹ اسپیشلسٹ'],
                ],
                'former' => [
                    'en' => ['Audiologist, Children Hospital Faisalabad', 'Audiologist, Audiology Centre Lahore'],
                    'ur' => ['آڈیالوجسٹ، چلڈرن ہسپتال فیصل آباد', 'آڈیالوجسٹ، آڈیالوجی سینٹر لاہور'],
                ],
                'phone' => '0313 8747770',
            ],
        ];
    }

    /** Text in the current language, falling back to English. */
    public static function tr(array|string|null $value): mixed
    {
        return is_array($value) && array_key_exists('en', $value) ? ($value[app()->getLocale()] ?? $value['en']) : $value;
    }

    /** "0300 7862185" → "+923007862185" for tel: links. */
    public static function telLink(string $phone): string
    {
        return '+92'.ltrim(preg_replace('/\D+/', '', $phone), '0');
    }

    public static function whatsappLink(string $phone, string $message = ''): string
    {
        return 'https://wa.me/92'.ltrim(preg_replace('/\D+/', '', $phone), '0').($message !== '' ? '?text='.rawurlencode($message) : '');
    }
}
