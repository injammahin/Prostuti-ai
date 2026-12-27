<?php

namespace Tests\Unit;

use App\Services\MathText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MathTextTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function examples(): array
    {
        return [
            'chemical formula' => ['$K_2Cr_2O_7$', 'K₂Cr₂O₇'],
            'fraction inside text' => ['দক্ষতা $(1 - \frac{H_2}{H_1})$ হবে', 'দক্ষতা (1 − H₂/H₁) হবে'],
            'common fraction' => ['$\frac{1}{2}mv^2$', '½mv²'],
            'multi-term denominator' => ['$\frac{x+1}{2y}$', '(x+1)/(2y)'],
            'roots' => ['$\sqrt{3}$ ও $\sqrt[3]{x+1}$', '√3 ও ³√(x+1)'],
            'degrees and powers' => ['$30^\circ$, $10^{-14}$', '30°, 10⁻¹⁴'],
            'symbols next to vectors' => ['$\vec{A}\times\vec{B}$', 'A⃗×B⃗'],
            'text and units' => ['$\text{CH}_3\text{COOH}$, $5\%$', 'CH₃COOH, 5%'],
            'trigonometry' => ['$\sin^2\theta + \cos^2\theta$', 'sin²θ + cos²θ'],
            'determinant' => ['$\begin{vmatrix} 1 & 2 \\\\ 3 & 4 \end{vmatrix}$', '|1 2; 3 4|'],
            'letter subscript without a Unicode form' => ['$pK_w$', 'pKw'],
            'text without math is unchanged' => ['ঢাকা বিশ্ববিদ্যালয় কবে প্রতিষ্ঠিত?', 'ঢাকা বিশ্ববিদ্যালয় কবে প্রতিষ্ঠিত?'],
        ];
    }

    #[DataProvider('examples')]
    public function test_latex_becomes_plain_unicode_text(string $latex, string $plain): void
    {
        $this->assertSame($plain, MathText::plain($latex));
    }

    public function test_an_unclosed_dollar_sign_is_left_alone(): void
    {
        $this->assertSame('$3 s', MathText::plain('$3 s'));
    }
}
