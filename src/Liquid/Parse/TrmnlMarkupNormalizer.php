<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Parse;

/**
 * Rewrites TRMNL markup so stock Keepsuit lexers (0.9 and 0.12) accept it:
 * NBSP as space, `;` as comma inside tags, digit-leading properties (`rain.1h`),
 * and `{{ }}` nested in tag markup (`{% assign x = {{a.b}} %}`), which Ruby's lax
 * parser reads as `a.b`, or as nil when a space follows the opening braces.
 */
final class TrmnlMarkupNormalizer
{
    public static function normalize(string $source): string
    {
        return self::rewriteLiquidRegions(str_replace("\xC2\xA0", ' ', $source));
    }

    private static function rewriteLiquidRegions(string $source): string
    {
        $length = strlen($source);
        $output = '';
        $offset = 0;

        while ($offset < $length) {
            $open = self::nextLiquidOpen($source, $offset);

            if ($open === null) {
                $output .= substr($source, $offset);

                break;
            }

            $output .= substr($source, $offset, $open['start'] - $offset);
            $close = strpos($source, $open['close'], $open['start'] + $open['openLength']);

            if ($close === false) {
                $output .= substr($source, $open['start']);

                break;
            }

            $innerStart = $open['start'] + $open['openLength'];
            $inner = substr($source, $innerStart, $close - $innerStart);
            $output .= substr($source, $open['start'], $open['openLength']);
            $output .= self::rewriteLiquidExpression($inner, isTag: $open['close'] === '%}');
            $output .= $open['close'];
            $offset = $close + strlen($open['close']);
        }

        return $output;
    }

    /**
     * @return array{start:int, openLength:int, close:string}|null
     */
    private static function nextLiquidOpen(string $source, int $offset): ?array
    {
        $variable = strpos($source, '{{', $offset);
        $tag = strpos($source, '{%', $offset);

        if ($variable === false && $tag === false) {
            return null;
        }

        if ($tag === false || ($variable !== false && $variable < $tag)) {
            return ['start' => $variable, 'openLength' => 2, 'close' => '}}'];
        }

        return ['start' => $tag, 'openLength' => 2, 'close' => '%}'];
    }

    private static function rewriteLiquidExpression(string $inner, bool $isTag): string
    {
        $length = strlen($inner);
        $output = '';
        $offset = 0;
        $inString = false;
        $quote = '';

        while ($offset < $length) {
            $char = $inner[$offset];

            if ($inString) {
                $output .= $char;
                if ($char === $quote) {
                    $inString = false;
                } elseif ($char === '\\' && $offset + 1 < $length) {
                    $output .= $inner[$offset + 1];
                    $offset += 2;

                    continue;
                }

                $offset++;

                continue;
            }

            if ($char === '"' || $char === "'") {
                $inString = true;
                $quote = $char;
                $output .= $char;
                $offset++;

                continue;
            }

            if ($isTag && $char === '{' && ($inner[$offset + 1] ?? '') === '{') {
                $nestedClose = strpos($inner, '}}', $offset + 2);

                if ($nestedClose !== false) {
                    $nested = substr($inner, $offset + 2, $nestedClose - $offset - 2);
                    $output .= ctype_space($nested[0] ?? ' ') ? 'nil' : self::rewriteLiquidExpression($nested, isTag: true);
                    $offset = $nestedClose + 2;

                    continue;
                }
            }

            if ($char === ';') {
                $output .= ',';
                $offset++;

                continue;
            }

            if ($char === '.' && preg_match('/\G\.(\d+[A-Za-z_][\w-]*)/', $inner, $matches, offset: $offset) === 1) {
                $output .= '["'.$matches[1].'"]';
                $offset += strlen($matches[0]);

                continue;
            }

            $output .= $char;
            $offset++;
        }

        return $output;
    }
}
