<?php

namespace App\Services;

class CliPromptInterpreter
{
    /**
     * Analyse the last ~40 lines of terminal output and detect an interactive
     * CLI prompt that needs a button-click response.
     *
     * Returns null when nothing actionable is detected.
     *
     * Return shape:
     * [
     *   'type'    => 'trust_folder|yes_no|model_picker|numbered_menu',
     *   'title'   => string,
     *   'message' => string,          // last prompt line shown to user
     *   'options' => [                // array of clickable choices
     *     ['label' => string, 'value' => string],
     *     ...
     *   ],
     * ]
     */
    public function interpret(string $output): ?array
    {
        $clean = $this->stripAnsi($output);
        $lines = array_values(array_filter(
            array_map('rtrim', explode("\n", $clean)),
            fn ($l) => $l !== ''
        ));

        if (empty($lines)) {
            return null;
        }

        $tail  = array_slice($lines, -40);
        $block = implode("\n", $tail);
        $last  = end($tail);

        // ── 1. Trust / allow folder prompt ───────────────────────────────────
        // gh copilot: "Allow GitHub Copilot to access this folder? (y/N)"
        // or "Do you trust the authors of the files in this folder?"
        if (preg_match('/trust|allow.*access.*folder|allow.*copilot.*folder|authors.*folder|folder.*trust/i', $block)
            || preg_match('/\(y\/[Nn]\)|\[y\/[Nn]\]/i', $block)) {
            return [
                'type'    => 'trust_folder',
                'title'   => 'Trust this folder?',
                'message' => $last,
                'options' => [
                    ['label' => '✅ Yes, trust',  'value' => 'y'],
                    ['label' => '❌ No',           'value' => 'n'],
                ],
            ];
        }

        // ── 2. Model picker (arrow-key list) ─────────────────────────────────
        if (preg_match('/select.*model|choose.*model|which model/i', $block)
            || preg_match('/>\s+(gpt|claude|gemini|o[134]|copilot)/i', $block)) {

            $options = $this->parseArrowOptions($tail);

            if (!empty($options)) {
                return [
                    'type'    => 'model_picker',
                    'title'   => 'Select a model',
                    'message' => $last,
                    'options' => $options,
                ];
            }
        }

        // ── 3. Generic numbered menu ──────────────────────────────────────────
        $numbered = $this->parseNumberedOptions($tail);
        if (count($numbered) >= 2) {
            return [
                'type'    => 'numbered_menu',
                'title'   => 'Choose an option',
                'message' => $last,
                'options' => $numbered,
            ];
        }

        // ── 4. Yes / No prompt ────────────────────────────────────────────────
        if (preg_match('/\[y(es)?\/n(o)?\]|\(y\/n\)|proceed\?|continue\?|are you sure/i', $block)) {
            return [
                'type'    => 'yes_no',
                'title'   => 'Confirm',
                'message' => $last,
                'options' => [
                    ['label' => '✅ Yes', 'value' => 'y'],
                    ['label' => '❌ No',  'value' => 'n'],
                ],
            ];
        }

        return null;
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function stripAnsi(string $text): string
    {
        return preg_replace('/\x1b\[[0-9;?]*[A-Za-z]|\x1b[()][AB012]|\r/', '', $text) ?? $text;
    }

    /**
     * Parse lines like:
     *   1. Yes, proceed
     *   2) No
     *   [3] Cancel
     */
    private function parseNumberedOptions(array $lines): array
    {
        $options = [];
        foreach ($lines as $line) {
            if (preg_match('/^\s*[\[\(]?(\d+)[\]\).]?\s+(.+)$/', $line, $m)) {
                $options[] = ['label' => $m[1] . '. ' . trim($m[2]), 'value' => $m[1]];
            }
        }
        return $options;
    }

    /**
     * Parse arrow-key driven lists like:
     *   > GPT-4o
     *     Claude 3.5 Sonnet
     *     Gemini 1.5 Pro
     */
    private function parseArrowOptions(array $lines): array
    {
        $options = [];
        foreach ($lines as $line) {
            // Leading ">" marks the currently focused item; plain indent = others
            if (preg_match('/^[\s>]*([A-Za-z][A-Za-z0-9 _.\\-]+)$/', trim($line), $m)) {
                $value = trim($m[1]);
                if (strlen($value) > 2) {
                    $options[] = ['label' => $value, 'value' => $value];
                }
            }
        }
        // deduplicate
        $seen = [];
        return array_values(array_filter($options, function ($o) use (&$seen) {
            if (isset($seen[$o['value']])) return false;
            $seen[$o['value']] = true;
            return true;
        }));
    }
}
