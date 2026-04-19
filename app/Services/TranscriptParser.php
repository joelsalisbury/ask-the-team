<?php

namespace App\Services;

class TranscriptParser
{
    /**
     * Detect the current CLI state from raw tmux output.
     */
    public static function cliState(string $output): string
    {
        $lower = strtolower($output);

        if (str_contains($lower, 'select a model') || preg_match('/\?\s+model/i', $output)) {
            return 'selecting_model';
        }
        if (str_contains($lower, 'allow access') || str_contains($lower, 'authorize')) {
            return 'approval_needed';
        }
        if (preg_match('/⠋|⠙|⠸|⠴|⠦|⠇|thinking/i', $output)) {
            return 'thinking';
        }
        if (str_contains($lower, 'explanation provided') || str_contains($lower, 'suggestion provided')) {
            return 'completed';
        }

        return 'running';
    }

    /**
     * Try to extract model names listed in the transcript when the model picker is open.
     * Returns an array of strings, empty if no model list detected.
     */
    public static function parseModels(string $output): array
    {
        // gh copilot lists models like:
        //   > gpt-4o
        //     claude-3-5-sonnet
        //     gemini-1.5-pro
        // or numbered:
        //   1. gpt-4o
        //   2. claude-3.5-sonnet
        $models = [];

        // Numbered list pattern: "  1. model-name"
        if (preg_match_all('/^\s*\d+[.)]\s+(.+)$/m', $output, $matches)) {
            $models = array_map('trim', $matches[1]);
        }
        // Arrow/bullet pattern: "  > model-name" or "  ◉ model-name"
        elseif (preg_match_all('/^\s*[>◉●○*]\s+(.+)$/m', $output, $matches)) {
            $models = array_map('trim', $matches[1]);
        }

        // Filter out obviously non-model lines (too long, contain punctuation)
        $models = array_filter($models, fn($m) => strlen($m) < 60 && !str_contains($m, ':'));

        return array_values($models);
    }

    /**
     * Try to infer the current mode from transcript output.
     */
    public static function parseCurrentMode(string $output): ?string
    {
        $clean = preg_replace('/\x1b\[[0-9;?]*[A-Za-z]|\r/', '', $output) ?? $output;

        // Bottom status bar: "plan    Claude Sonnet 4.6 · (5%)"
        // The mode is the first word on the last non-empty line
        $lines = array_filter(array_map('rtrim', explode("\n", $clean)));
        $last  = strtolower(trim(end($lines) ?: ''));
        foreach (['plan', 'ask', 'build', 'edit'] as $mode) {
            if (str_starts_with($last, $mode)) {
                return ucfirst($mode);
            }
        }

        // Fallback: explicit "Mode: Plan" anywhere in output
        if (preg_match('/\bmode:\s*(plan|ask|build|edit)\b/i', $clean, $m)) {
            return ucfirst(strtolower($m[1]));
        }

        return null;
    }

    /**
     * Cycle to next mode in the standard list.
     */
    public static function nextMode(?string $current): string
    {
        $modes = ['Plan', 'Ask', 'Build', 'Edit'];
        $idx   = array_search($current, $modes);
        if ($idx === false) {
            return $modes[0];
        }
        return $modes[($idx + 1) % count($modes)];
    }

    /**
     * After the model picker is confirmed, try to read which model is now active.
     * Looks for "Using model: X" or "Model: X" style lines.
     * Returns null if nothing is found — caller must handle gracefully.
     */
    public static function parseCurrentModel(string $output): ?string
    {
        // Strip ANSI escape sequences
        $clean = preg_replace('/\x1b\[[0-9;?]*[A-Za-z]|\r/', '', $output) ?? $output;

        // "Model changed to: claude-sonnet-4.6 (medium)" — real gh copilot format
        if (preg_match('/model changed to[:\s]+([A-Za-z0-9][A-Za-z0-9._\-]+)/im', $clean, $m)) {
            return trim($m[1]);
        }

        // "Using model: gpt-4o"
        if (preg_match('/using\s+model[:\s]+([A-Za-z0-9][A-Za-z0-9._\-]+)/im', $clean, $m)) {
            return trim($m[1]);
        }

        // Status bar line: "plan    Claude Sonnet 4.6 · (5%)" — last line of pane
        // Grab the model name portion before the ·
        $lines = array_filter(array_map('rtrim', explode("\n", $clean)));
        $last  = end($lines) ?: '';
        if (preg_match('/([A-Z][A-Za-z0-9 ._\-]{4,40})\s+·/', $last, $m)) {
            return trim($m[1]);
        }

        return null;
    }
}
