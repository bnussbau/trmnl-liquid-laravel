<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Support;

/**
 * Currency unit and format strings from rails-i18n, matching trmnl-liquid-cli 0.3.
 *
 * Delimiter and decimal separator are supplied by the filter arguments, which override the locale defaults.
 *
 * @phpstan-type CurrencyFormat array{unit: string, format: string, negative_format: string}
 */
final class CurrencyLocaleFormats
{
    /**
     * @var array<string, CurrencyFormat>
     */
    public const array FORMATS = [
        'af' => [
            'unit' => 'R',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'ar' => [
            'unit' => 'KWD',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'az' => [
            'unit' => 'AZN',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'be' => [
            'unit' => 'руб.',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'bg' => [
            'unit' => 'лв.',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'bn' => [
            'unit' => '৳',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'bs' => [
            'unit' => 'KM',
            'format' => '%n%u',
            'negative_format' => '-%n%u',
        ],
        'ca' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'cnr' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'cs' => [
            'unit' => 'Kč',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'cy' => [
            'unit' => '£',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'da' => [
            'unit' => 'DKK',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'de' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'de-AT' => [
            'unit' => '€',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'de-CH' => [
            'unit' => 'CHF',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'de-DE' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'dz' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'el' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'el-CY' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'en' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'en-AU' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'en-CA' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'en-CY' => [
            'unit' => '€',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'en-GB' => [
            'unit' => '£',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'en-IE' => [
            'unit' => '€',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'en-IN' => [
            'unit' => '₹',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'en-NZ' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'en-TT' => [
            'unit' => 'TT$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'en-US' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'en-ZA' => [
            'unit' => 'R',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'eo' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'es' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'es-419' => [
            'unit' => '¤',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'es-AR' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'es-CL' => [
            'unit' => '$',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'es-CO' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'es-CR' => [
            'unit' => '¢',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'es-EC' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'es-ES' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'es-MX' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'es-NI' => [
            'unit' => 'C$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'es-PA' => [
            'unit' => 'B/.',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'es-PE' => [
            'unit' => 'S/',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'es-US' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'es-VE' => [
            'unit' => 'Bs.',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'et' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'eu' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'fa' => [
            'unit' => '﷼',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'fi' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'fr' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'fr-CA' => [
            'unit' => '$',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'fr-CH' => [
            'unit' => 'sFr.',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'fr-FR' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'fy' => [
            'unit' => '€',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'gd' => [
            'unit' => '£',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'gl' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'he' => [
            'unit' => '₪',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'hi' => [
            'unit' => '₹',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'hi-IN' => [
            'unit' => '₹',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'hr' => [
            'unit' => 'kn',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'hu' => [
            'unit' => 'Ft',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'hy' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'id' => [
            'unit' => 'Rp',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'is' => [
            'unit' => 'kr.',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'it' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'it-CH' => [
            'unit' => 'CHF',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'ja' => [
            'unit' => '円',
            'format' => '%n%u',
            'negative_format' => '-%u%n',
        ],
        'ka' => [
            'unit' => 'ლ',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'kk' => [
            'unit' => 'теңге',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'km' => [
            'unit' => '៛',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'kn' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'ko' => [
            'unit' => '원',
            'format' => '%n%u',
            'negative_format' => '-%n%u',
        ],
        'lb' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'lo' => [
            'unit' => 'Kip',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'lt' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'lv' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'mg' => [
            'unit' => 'Ar',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'mk' => [
            'unit' => 'MKD',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'ml' => [
            'unit' => '₹',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'mn' => [
            'unit' => 'төг.',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'mr-IN' => [
            'unit' => '₹',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'ms' => [
            'unit' => 'RM',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'nb' => [
            'unit' => 'kr',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'ne' => [
            'unit' => 'रू',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'nl' => [
            'unit' => '€',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'nn' => [
            'unit' => 'kr',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'oc' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'or' => [
            'unit' => '₹',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'pa' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'pap-AW' => [
            'unit' => 'ANG',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'pap-CW' => [
            'unit' => 'ANG',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'pl' => [
            'unit' => 'zł',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'pt' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%u%n',
        ],
        'pt-BR' => [
            'unit' => 'R$',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'rm' => [
            'unit' => 'CHF',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'ro' => [
            'unit' => 'RON',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'ru' => [
            'unit' => 'руб.',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'sc' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'sk' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'sl' => [
            'unit' => '€',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'sq' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'sr' => [
            'unit' => 'РСД',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'st' => [
            'unit' => 'M',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'sv' => [
            'unit' => 'kr',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'sv-FI' => [
            'unit' => '€',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'sv-SE' => [
            'unit' => 'kr',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'sw' => [
            'unit' => '/=',
            'format' => '%n%u',
            'negative_format' => '-%n%u',
        ],
        'ta' => [
            'unit' => '₹',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'te' => [
            'unit' => '₹',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'th' => [
            'unit' => 'บาท',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'tl' => [
            'unit' => '₱',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'tr' => [
            'unit' => '₺',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'tt' => [
            'unit' => 'сум',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'ug' => [
            'unit' => 'CN¥',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'uk' => [
            'unit' => '₴',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'ur' => [
            'unit' => 'Rs',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'uz' => [
            'unit' => "so'm.",
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'vi' => [
            'unit' => 'VNĐ',
            'format' => '%n %u',
            'negative_format' => '-%n %u',
        ],
        'wo' => [
            'unit' => '$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'zh-CN' => [
            'unit' => 'CN¥',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'zh-HK' => [
            'unit' => 'HK$',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
        'zh-TW' => [
            'unit' => 'NT$',
            'format' => '%u%n',
            'negative_format' => '-%u%n',
        ],
        'zh-YUE' => [
            'unit' => 'HK$',
            'format' => '%u %n',
            'negative_format' => '-%u %n',
        ],
    ];
}
