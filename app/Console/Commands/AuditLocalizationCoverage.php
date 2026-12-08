<?php

namespace App\Console\Commands;

use App\Support\SupportedLocale;
use Illuminate\Console\Command;

class AuditLocalizationCoverage extends Command
{
    protected $signature = 'localization:audit {--strict : Exit with a failure status when catalog coverage is incomplete}';

    protected $description = 'Report missing and empty PHP translation keys across supported locales';

    public function handle(): int
    {
        $localeDirectory = lang_path();
        $englishFiles = glob($localeDirectory.'/en/*.php') ?: [];
        $catalogKeys = [];
        foreach ($englishFiles as $englishFile) {
            $catalogKeys[basename($englishFile)] = $this->flatten(require $englishFile);
        }

        if ($catalogKeys === []) {
            $this->error('No English PHP translation catalogs were found.');

            return self::FAILURE;
        }

        $hasFailures = false;
        foreach (SupportedLocale::CODES as $locale) {
            $missingFiles = [];
            $missingKeys = [];
            $emptyKeys = [];
            $englishFallbacks = [];
            $serbianLatin = [];
            $requiredKeys = 0;
            foreach ($catalogKeys as $file => $englishKeys) {
                $requiredKeys += count($englishKeys);
                $localeFile = $localeDirectory.'/'.$locale.'/'.$file;
                if (! is_file($localeFile)) {
                    $missingFiles[] = $file;
                    foreach (array_keys($englishKeys) as $key) {
                        $missingKeys[] = $file.':'.$key;
                    }

                    continue;
                }

                $translatedKeys = $this->flatten(require $localeFile);
                foreach ($englishKeys as $key => $englishValue) {
                    if (! array_key_exists($key, $translatedKeys)) {
                        $missingKeys[] = $file.':'.$key;
                    } elseif (! is_string($translatedKeys[$key]) || trim($translatedKeys[$key]) === '') {
                        $emptyKeys[] = $file.':'.$key;
                    } elseif ($locale !== 'en' && is_string($englishValue)
                        && trim($translatedKeys[$key]) === trim($englishValue)
                        && preg_match('/\p{L}/u', $englishValue) === 1) {
                        $englishFallbacks[] = $file.':'.$key;
                    }

                    if ($locale === 'sr' && is_string($translatedKeys[$key] ?? null)
                        && $this->hasSerbianLatinText($translatedKeys[$key])) {
                        $serbianLatin[] = $file.':'.$key;
                    }
                }
            }

            $missingCount = count($missingKeys);
            $emptyCount = count($emptyKeys);
            $covered = max(0, $requiredKeys - $missingCount - $emptyCount);
            $percentage = $requiredKeys === 0 ? 100 : round(($covered / $requiredKeys) * 100, 1);
            $this->line(sprintf(
                '%s: %d/%d keys (%s%%), %d missing file(s), %d missing key(s), %d empty value(s), %d English fallback(s), %d Serbian Latin candidate(s)',
                $locale,
                $covered,
                $requiredKeys,
                number_format($percentage, 1),
                count($missingFiles),
                $missingCount,
                $emptyCount,
                count($englishFallbacks),
                count($serbianLatin),
            ));

            foreach ($missingFiles as $file) {
                $this->line('  missing file: '.$locale.'/'.$file);
            }
            foreach (array_slice($missingKeys, 0, 20) as $key) {
                $this->line('  missing key: '.$key);
            }
            foreach (array_slice($emptyKeys, 0, 20) as $key) {
                $this->line('  empty value: '.$key);
            }
            foreach (array_slice($englishFallbacks, 0, 20) as $key) {
                $this->line('  matches English: '.$key);
            }
            foreach (array_slice($serbianLatin, 0, 20) as $key) {
                $this->line('  Serbian Latin candidate: '.$key);
            }

            $hasFailures = $hasFailures || $missingFiles !== [] || $missingCount > 0 || $emptyCount > 0
                || $englishFallbacks !== [] || $serbianLatin !== [];
        }

        $hardcodedCandidates = $this->hardcodedBladeCandidates();
        $this->line(sprintf('Blade hardcoded-text candidates: %d', count($hardcodedCandidates)));
        $candidateCountsByView = [];
        foreach ($hardcodedCandidates as $candidate) {
            $viewPath = strtok($candidate, ':');
            if (is_string($viewPath)) {
                $candidateCountsByView[$viewPath] = ($candidateCountsByView[$viewPath] ?? 0) + 1;
            }
        }
        arsort($candidateCountsByView);
        foreach (array_slice($candidateCountsByView, 0, 30, true) as $viewPath => $candidateCount) {
            $this->line('  '.$viewPath.': '.$candidateCount.' candidate(s)');
        }
        foreach (array_slice($hardcodedCandidates, 0, 100) as $candidate) {
            $this->line('  '.$candidate);
        }
        if (count($hardcodedCandidates) > 100) {
            $this->line('  ... '.(count($hardcodedCandidates) - 100).' additional candidate(s)');
        }

        $this->warn('Hardcoded Blade findings are text-node candidates and require review. This check does not certify JavaScript UI strings or dynamic database content.');

        return $this->option('strict') && $hasFailures ? self::FAILURE : self::SUCCESS;
    }

    /** @return array<string, mixed> */
    private function flatten(array $translations, string $prefix = ''): array
    {
        $flat = [];
        foreach ($translations as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if (is_array($value)) {
                $flat += $this->flatten($value, $path);

                continue;
            }

            $flat[$path] = $value;
        }

        return $flat;
    }

    private function hasSerbianLatinText(string $translation): bool
    {
        $text = preg_replace('/:[A-Za-z_][A-Za-z0-9_]*|https?:\/\/[^\s<>]+|\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b|<[^>]*>/u', '', $translation) ?? $translation;
        preg_match_all('/\p{L}/u', $text, $letters);
        preg_match_all('/\p{Latin}/u', $text, $latinLetters);

        return count($letters[0]) > 0 && count($latinLetters[0]) / count($letters[0]) > 0.2;
    }

    /** @return list<string> */
    private function hardcodedBladeCandidates(): array
    {
        $candidates = [];
        $viewDirectory = resource_path('views');
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($viewDirectory));
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $lines = file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: [];
            foreach ($lines as $lineNumber => $line) {
                $text = preg_replace('/\{\{.*?\}\}|\{!!.*?!!\}|@\w+(?:\s*\(.*?\))?/u', ' ', $line) ?? $line;
                preg_match_all('/\b(?:placeholder|title|aria-label|alt|data-[\w-]+)\s*=\s*(["\'])(.*?)\1/iu', $text, $attributeMatches);
                $visibleAttributes = implode(' ', $attributeMatches[2] ?? []);
                $text = preg_replace('/\b[\w:.-]+\s*=\s*(["\']).*?\1/u', ' ', $text) ?? $text;
                $text = strip_tags($text);
                $text = html_entity_decode(trim($text.' '.$visibleAttributes), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (preg_match('/\b[A-Za-z]{2,}(?:\s+[A-Za-z]{2,})+\b/u', $text) !== 1) {
                    continue;
                }

                $relativePath = str_replace('\\', '/', substr($file->getPathname(), strlen(base_path()) + 1));
                $candidates[] = $relativePath.':'.($lineNumber + 1).' '.$text;
            }
        }

        return $candidates;
    }
}
