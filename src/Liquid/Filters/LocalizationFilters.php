<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Filters;

use Bnussbau\TrmnlLiquid\Liquid\Support\LiquidTime;
use Bnussbau\TrmnlLiquid\Liquid\Support\RubyStrftimeConverter;
use Bnussbau\TrmnlLiquid\Liquid\Support\UnparseableTimeException;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Keepsuit\Liquid\Filters\FiltersProvider;

class LocalizationFilters extends FiltersProvider
{
    public function l_word(?string $word, ?string $locale = 'en'): string|array
    {
        if ($word === null || $word === '') {
            return '';
        }

        $key = 'trmnl-liquid-laravel::custom_plugins.'.Str::lower($word);

        foreach ($this->translationLocaleCandidates($locale ?? '') as $candidate) {
            if (! Lang::has($key, $candidate, false)) {
                continue;
            }

            $translated = trans($key, [], $candidate);

            return is_array($translated) ? $translated : (string) $translated;
        }

        return $word;
    }

    public function l_date(mixed $value, mixed $formatOrLocale, ?string $locale = null): string
    {
        try {
            $time = LiquidTime::parse($value);
        } catch (UnparseableTimeException $unparseableTimeException) {
            return $unparseableTimeException->liquidError();
        }

        $format = (string) $formatOrLocale;

        $carbonLocale = $locale !== null
            ? $this->normalizeCarbonLocale($locale)
            : $this->normalizeCarbonLocale(App::getLocale());

        return $this->formatLocalizedDate($time, $format, $carbonLocale);
    }

    private function formatLocalizedDate(CarbonInterface $time, string $format, string $carbonLocale): string
    {
        $localized = $time->locale($carbonLocale);
        $translationLocale = $this->translationLocaleFromCarbon($carbonLocale);

        if (Str::contains($format, '%')) {
            return $localized->translatedFormat(RubyStrftimeConverter::phpFormat($time, $format));
        }

        $presetKey = 'trmnl-liquid-laravel::formats.'.$format;
        $translated = trans($presetKey, [], $translationLocale);
        if ($translated !== $presetKey) {
            return $localized->translatedFormat($translated);
        }

        return $localized->isoFormat($format);
    }

    /**
     * @return list<string>
     */
    private function translationLocaleCandidates(string $locale): array
    {
        $locale = Str::lower(Str::replace('_', '-', trim($locale)));

        if ($locale === '') {
            return ['en'];
        }

        $candidates = [$locale];
        $language = Str::before($locale, '-');

        if ($language !== $locale) {
            $candidates[] = $language;
        }

        $candidates[] = 'en';

        return array_values(array_unique($candidates));
    }

    /**
     * Carbon ships month and day names for every locale Ruby's rails-i18n covers
     * (`fr`, `de-AT`, `pt-BR`, …) and falls back to English for unknown ones.
     */
    private function normalizeCarbonLocale(string $locale): string
    {
        $locale = Str::replace('-', '_', trim($locale));

        return $locale === '' ? 'en' : $locale;
    }

    private function translationLocaleFromCarbon(string $carbonLocale): string
    {
        return Str::replace('_', '-', $carbonLocale);
    }
}
