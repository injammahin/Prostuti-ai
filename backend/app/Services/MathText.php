<?php

namespace App\Services;

/**
 * Turns the simple LaTeX in imported admission questions ("$K_2Cr_2O_7$", "$(1 - \frac{H_2}{H_1})$") into plain
 * Unicode text ("K₂Cr₂O₇", "(1 − H₂/H₁)"). The website shows questions as plain text, so students otherwise see the
 * raw dollar signs and backslashes. Text outside $…$ is left alone.
 */
class MathText
{
    private const SUB = ['0' => '₀', '1' => '₁', '2' => '₂', '3' => '₃', '4' => '₄', '5' => '₅', '6' => '₆', '7' => '₇', '8' => '₈', '9' => '₉', '+' => '₊', '-' => '₋', '=' => '₌', '(' => '₍', ')' => '₎', 'a' => 'ₐ', 'e' => 'ₑ', 'o' => 'ₒ', 'x' => 'ₓ', 'h' => 'ₕ', 'k' => 'ₖ', 'l' => 'ₗ', 'm' => 'ₘ', 'n' => 'ₙ', 'p' => 'ₚ', 's' => 'ₛ', 't' => 'ₜ', 'i' => 'ᵢ', 'j' => 'ⱼ', 'r' => 'ᵣ', 'u' => 'ᵤ', 'v' => 'ᵥ'];

    private const SUP = ['0' => '⁰', '1' => '¹', '2' => '²', '3' => '³', '4' => '⁴', '5' => '⁵', '6' => '⁶', '7' => '⁷', '8' => '⁸', '9' => '⁹', '+' => '⁺', '-' => '⁻', '=' => '⁼', '(' => '⁽', ')' => '⁾', 'n' => 'ⁿ', 'i' => 'ⁱ', 'x' => 'ˣ', 'y' => 'ʸ', 'a' => 'ᵃ', 'b' => 'ᵇ', 'c' => 'ᶜ', 'd' => 'ᵈ', 'e' => 'ᵉ', 'f' => 'ᶠ', 'g' => 'ᵍ', 'h' => 'ʰ', 'k' => 'ᵏ', 'm' => 'ᵐ', 'o' => 'ᵒ', 'p' => 'ᵖ', 'r' => 'ʳ', 's' => 'ˢ', 't' => 'ᵗ', 'u' => 'ᵘ', 'v' => 'ᵛ', 'w' => 'ʷ', 'z' => 'ᶻ', 'T' => 'ᵀ', '∘' => '°'];

    private const SYMBOLS = [
        'times' => '×', 'div' => '÷', 'cdot' => '·', 'pm' => '±', 'mp' => '∓', 'le' => '≤', 'leq' => '≤', 'ge' => '≥', 'geq' => '≥',
        'ne' => '≠', 'neq' => '≠', 'approx' => '≈', 'equiv' => '≡', 'sim' => '∼', 'propto' => '∝', 'infty' => '∞', 'circ' => '∘',
        'degree' => '°', 'rightarrow' => '→', 'to' => '→', 'leftarrow' => '←', 'Rightarrow' => '⇒', 'Leftarrow' => '⇐',
        'leftrightarrow' => '↔', 'Leftrightarrow' => '⇔', 'rightleftharpoons' => '⇌', 'uparrow' => '↑', 'downarrow' => '↓',
        'angle' => '∠', 'triangle' => '△', 'therefore' => '∴', 'because' => '∵', 'in' => '∈', 'notin' => '∉', 'cup' => '∪',
        'cap' => '∩', 'subset' => '⊂', 'subseteq' => '⊆', 'emptyset' => '∅', 'forall' => '∀', 'exists' => '∃', 'sum' => 'Σ',
        'prod' => 'Π', 'int' => '∫', 'oint' => '∮', 'partial' => '∂', 'nabla' => '∇', 'perp' => '⊥', 'parallel' => '∥',
        'ldots' => '…', 'dots' => '…', 'cdots' => '⋯', 'prime' => '′', 'hbar' => 'ħ', 'AA' => 'Å',
        'alpha' => 'α', 'beta' => 'β', 'gamma' => 'γ', 'delta' => 'δ', 'epsilon' => 'ε', 'varepsilon' => 'ε', 'zeta' => 'ζ',
        'eta' => 'η', 'theta' => 'θ', 'vartheta' => 'ϑ', 'iota' => 'ι', 'kappa' => 'κ', 'lambda' => 'λ', 'mu' => 'μ', 'nu' => 'ν',
        'xi' => 'ξ', 'pi' => 'π', 'rho' => 'ρ', 'sigma' => 'σ', 'tau' => 'τ', 'upsilon' => 'υ', 'phi' => 'φ', 'varphi' => 'φ',
        'chi' => 'χ', 'psi' => 'ψ', 'omega' => 'ω', 'Gamma' => 'Γ', 'Delta' => 'Δ', 'Theta' => 'Θ', 'Lambda' => 'Λ', 'Xi' => 'Ξ',
        'Pi' => 'Π', 'Sigma' => 'Σ', 'Phi' => 'Φ', 'Psi' => 'Ψ', 'Omega' => 'Ω',
    ];

    private const BLACKBOARD = ['R' => 'ℝ', 'N' => 'ℕ', 'Z' => 'ℤ', 'Q' => 'ℚ', 'C' => 'ℂ'];

    /** Function names written with a backslash that should just lose it ("\sin" → "sin"). */
    private const FUNCTIONS = ['sin', 'cos', 'tan', 'cot', 'sec', 'csc', 'cosec', 'log', 'ln', 'lim', 'max', 'min', 'exp', 'det', 'arcsin', 'arccos', 'arctan', 'sinh', 'cosh', 'tanh'];

    /**
     * Replace every $…$ (and $$…$$) part of the text with its plain-text form.
     */
    public static function plain(?string $text): string
    {
        $text = (string) $text;

        if (! str_contains($text, '$')) {
            return $text;
        }

        $result = preg_replace_callback('/\$\$(.+?)\$\$|\$(.+?)\$/su', fn (array $m): string => self::convert($m[1] !== '' ? $m[1] : $m[2]), $text);

        return $result ?? $text;
    }

    /**
     * Convert the inside of one $…$.
     */
    public static function convert(string $latex): string
    {
        $s = $latex;

        // Matrices, determinants and cases: rows separated by "; ".
        $s = (string) preg_replace_callback('/\\\\begin\{(\w+\*?)\}(?:\{[^}]*\})?(.*?)\\\\end\{\1\}/su', function (array $m): string {
            $rows = array_map(fn (string $row): string => trim((string) preg_replace('/\s*&\s*/u', '  ', trim($row))), preg_split('/\\\\\\\\/u', $m[2]) ?: []);
            $body = implode('; ', array_filter($rows, fn (string $row): bool => $row !== ''));

            return match (rtrim($m[1], '*')) {
                'vmatrix' => "|{$body}|",
                'bmatrix' => "[{$body}]",
                'pmatrix' => "({$body})",
                'cases' => "{{$body}}",
                default => $body,
            };
        }, $s);

        $s = (string) preg_replace('/\\\\(?:left|right|big|Big|bigg|Bigg)(?=[()\[\]|.\\\\])\.?/u', '', $s);
        $s = (string) preg_replace_callback('/\\\\([A-Za-z]+)(?![A-Za-z])/u', fn (array $m): string => self::SYMBOLS[$m[1]] ?? $m[0], $s);
        $s = (string) preg_replace('/\\\\(?:text|mathrm|textrm|textit|textbf|mathbf|mathit|operatorname|mbox)\s*\{([^{}]*)\}/u', '$1', $s);
        $s = (string) preg_replace_callback('/\\\\mathbb\s*\{(\w)\}/u', fn (array $m): string => self::BLACKBOARD[$m[1]] ?? $m[1], $s);
        $s = (string) preg_replace('/\\\\xrightarrow\s*\{([^{}]*)\}/u', '—$1→', $s);
        $s = (string) preg_replace('/\\\\(?:hat)\s*\{?([A-Za-z])\}?/u', "$1\u{0302}", $s);
        $s = (string) preg_replace('/\\\\(?:vec|overrightarrow)\s*\{([^{}]*)\}|\\\\vec\s*([A-Za-z])/u', "$1$2\u{20D7}", $s);
        $s = (string) preg_replace('/\\\\(?:bar|overline)\s*\{([^{}]*)\}|\\\\bar\s*([A-Za-z])/u', "$1$2\u{0304}", $s);

        // Innermost fractions and roots first, so nested ones work out.
        for ($i = 0; $i < 6; $i++) {
            $before = $s;
            $s = (string) preg_replace_callback('/\\\\[dt]?frac\s*\{([^{}]*)\}\s*\{([^{}]*)\}/u', fn (array $m): string => self::fraction($m[1], $m[2]), $s);
            $s = (string) preg_replace_callback('/\\\\[dt]?frac\s*(\d)(\d)/u', fn (array $m): string => "{$m[1]}/{$m[2]}", $s);
            $s = (string) preg_replace_callback('/\\\\sqrt\s*\[([^\]]*)\]\s*\{([^{}]*)\}/u', fn (array $m): string => self::script($m[1], self::SUP, '').'√'.self::wrap($m[2]), $s);
            $s = (string) preg_replace_callback('/\\\\sqrt\s*\{([^{}]*)\}/u', fn (array $m): string => '√'.self::wrap($m[1]), $s);
            $s = (string) preg_replace_callback('/\\\\sqrt\s*(\w)/u', fn (array $m): string => '√'.$m[1], $s);
            if ($s === $before) {
                break;
            }
        }

        $s = (string) preg_replace('/\^\s*\{?\s*\\\\circ\s*\}?/u', '°', $s);
        $s = (string) preg_replace('/\\\\%/u', '%', $s);
        $s = (string) preg_replace('/\\\\[,;:!> ]|\\\\q?quad/u', ' ', $s);
        $s = (string) preg_replace('/\\\\\\\\/u', '; ', $s);
        $s = (string) preg_replace('/\\\\([{}_#&$])/u', '$1', $s);

        $s = (string) preg_replace_callback('/\\\\([A-Za-z]+)/u', function (array $m): string {
            if (isset(self::SYMBOLS[$m[1]])) {
                return self::SYMBOLS[$m[1]];
            }

            return $m[1];
        }, $s);

        $s = (string) preg_replace_callback('/\^\s*(?:\{([^{}]*)\}|(.))/u', fn (array $m): string => self::script(($m[1] ?? '') !== '' ? $m[1] : ($m[2] ?? ''), self::SUP, '^'), $s);
        $s = (string) preg_replace_callback('/_\s*(?:\{([^{}]*)\}|(.))/u', fn (array $m): string => self::script(($m[1] ?? '') !== '' ? $m[1] : ($m[2] ?? ''), self::SUB, ''), $s);

        $s = str_replace(['{', '}', '∘'], ['', '', '°'], $s);
        $s = (string) preg_replace('/\\b('.implode('|', self::FUNCTIONS).')(?=[\p{L}\d(])/u', '$1 ', $s);
        $s = (string) preg_replace('/(?<=\S) - (?=\S)/u', ' − ', $s);

        return trim((string) preg_replace('/[ \t]{2,}/u', ' ', $s));
    }

    /**
     * Sub- or superscript characters when every character has one, else the marker and brackets ("x^(ab)").
     *
     * @param  array<string, string>  $map
     */
    private static function script(string $value, array $map, string $marker): string
    {
        $value = trim($value);
        $chars = mb_str_split(str_replace(' ', '', $value));

        if ($chars !== [] && array_reduce($chars, fn (bool $ok, string $c): bool => $ok && isset($map[$c]), true)) {
            return implode('', array_map(fn (string $c): string => $map[$c], $chars));
        }

        if ($marker === '') {
            return mb_strlen($value) > 1 && $map === self::SUP ? "({$value})" : $value;
        }

        return mb_strlen($value) > 1 ? "{$marker}({$value})" : $marker.$value;
    }

    /**
     * Brackets around a fraction part that has more than one term ("a+b" → "(a+b)").
     */
    private static function wrap(string $part): string
    {
        $part = trim($part);

        return preg_match('/^(?:[\p{L}\p{N}.,√πθ°₀-₉⁰-⁹]|[_^]\{?\w+\}?)+$/u', $part) ? $part : "({$part})";
    }

    /**
     * "1/2" → "½"; otherwise "a/b" with brackets around parts that have more than one term.
     */
    private static function fraction(string $top, string $bottom): string
    {
        $vulgar = ['1/2' => '½', '1/3' => '⅓', '2/3' => '⅔', '1/4' => '¼', '3/4' => '¾', '1/5' => '⅕', '1/6' => '⅙', '1/8' => '⅛'];
        $plain = trim($top).'/'.trim($bottom);

        $bottom = trim($bottom);
        $under = preg_match('/^(?:\\d+(?:\\.\\d+)?|\\p{L}|\\p{L}[_^]\\{?\\w+\\}?)$/u', $bottom) ? $bottom : "({$bottom})";

        return $vulgar[$plain] ?? self::wrap($top).'/'.$under;
    }
}
