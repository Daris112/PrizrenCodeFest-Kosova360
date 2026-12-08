<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ConvertSerbianCatalogToCyrillic extends Command
{
    protected $signature = 'localization:serbian-cyrillic {--apply : Write converted catalog values to disk}';

    protected $description = 'Convert Serbian Latin catalog values to Cyrillic while preserving keys and placeholders';

    public function handle(): int
    {
        $changedCatalogs = 0;
        foreach (File::files(lang_path('sr')) as $catalog) {
            if ($catalog->getExtension() !== 'php') {
                continue;
            }

            $source = File::get($catalog->getPathname());
            [$converted, $changedValues] = $this->convertCatalog($source);
            if ($changedValues === 0) {
                continue;
            }

            $changedCatalogs++;
            $this->line($catalog->getFilename().': '.$changedValues.' value(s)');
            if ($this->option('apply')) {
                File::put($catalog->getPathname(), $converted);
            }
        }

        $this->info($this->option('apply')
            ? 'Updated '.$changedCatalogs.' Serbian catalog(s).'
            : 'Dry run found '.$changedCatalogs.' Serbian catalog(s). Use --apply to write changes.');

        return self::SUCCESS;
    }

    /** @return array{string, int} */
    private function convertCatalog(string $source): array
    {
        $tokens = token_get_all($source);
        $convertedTokens = [];
        $changedValues = 0;
        foreach ($tokens as $index => $token) {
            if (! is_array($token) || $token[0] !== T_CONSTANT_ENCAPSED_STRING || $this->isArrayKey($tokens, $index)) {
                $convertedTokens[] = is_array($token) ? $token[1] : $token;

                continue;
            }

            $value = eval('return '.$token[1].';');
            if (! is_string($value)) {
                $convertedTokens[] = $token[1];

                continue;
            }

            $converted = $this->transliterate($value);
            if ($converted !== $value) {
                $changedValues++;
                $convertedTokens[] = var_export($converted, true);

                continue;
            }

            $convertedTokens[] = $token[1];
        }

        return [implode('', $convertedTokens), $changedValues];
    }

    /** @param array<int, array{0: int, 1: string, 2: int}|string> $tokens */
    private function isArrayKey(array $tokens, int $index): bool
    {
        for ($nextIndex = $index + 1; $nextIndex < count($tokens); $nextIndex++) {
            $next = $tokens[$nextIndex];
            if (is_array($next) && in_array($next[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            return is_array($next) && $next[0] === T_DOUBLE_ARROW;
        }

        return false;
    }

    private function transliterate(string $value): string
    {
        $protected = [];
        $text = preg_replace_callback(
            '/:[A-Za-z_][A-Za-z0-9_]*|https?:\/\/[^\s<>]+|[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}|<[^>]*>/u',
            static function (array $matches) use (&$protected): string {
                $placeholder = "\u{E000}".count($protected)."\u{E001}";
                $protected[$placeholder] = $matches[0];

                return $placeholder;
            },
            $value,
        ) ?? $value;

        $map = [
            'dž' => 'џ', 'lj' => 'љ', 'nj' => 'њ',
            'a' => 'а', 'b' => 'б', 'c' => 'ц', 'č' => 'ч', 'ć' => 'ћ', 'd' => 'д', 'đ' => 'ђ',
            'e' => 'е', 'f' => 'ф', 'g' => 'г', 'h' => 'х', 'i' => 'и', 'j' => 'ј', 'k' => 'к',
            'l' => 'л', 'm' => 'м', 'n' => 'н', 'o' => 'о', 'p' => 'п', 'r' => 'р', 's' => 'с',
            'š' => 'ш', 't' => 'т', 'u' => 'у', 'v' => 'в', 'z' => 'з', 'ž' => 'ж',
        ];
        $text = preg_replace_callback('/dž|lj|nj|[a-zčćšžđ]/iu', static function (array $matches) use ($map): string {
            $latin = mb_strtolower($matches[0]);
            $cyrillic = $map[$latin] ?? $latin;
            if (mb_strtoupper($matches[0]) === $matches[0]) {
                return mb_strtoupper($cyrillic);
            }
            if (mb_strtoupper(mb_substr($matches[0], 0, 1)) === mb_substr($matches[0], 0, 1)) {
                return mb_strtoupper(mb_substr($cyrillic, 0, 1)).mb_substr($cyrillic, 1);
            }

            return $cyrillic;
        }, $text) ?? $text;

        return strtr($text, $protected);
    }
}
