<?php

namespace Tests\Feature;

use App\Models\Question;
use Tests\TestCase;

class QuestionQualityTest extends TestCase
{
    public function test_a_filler_explanation_counts_as_no_explanation(): void
    {
        $this->assertFalse(Question::isOwnExplanation("পদার্থবিজ্ঞানের 'ভৌত জগৎ ও পরিমাপ / বলবিদ্যা' অধ্যায়ের মৌলিক সূত্র ও নীতি প্রয়োগ করে সঠিক উত্তর '5 ns' পাওয়া যায়।"));
        $this->assertFalse(Question::isOwnExplanation("পাঠ্যবই ও প্রামাণ্য তথ্য অনুযায়ী এই প্রশ্নের সঠিক উত্তর হলো 'ঢাকা'।"));
        $this->assertTrue(Question::isOwnExplanation('(x − 1/x)⁸ এর সাধারণ পদ ⁸Cᵣ x^(8−2r)(−1)ʳ; x-বর্জিত পদে r = 4, তাই মান ⁸C₄ = 70।'));
    }

    public function test_options_that_repeat_or_miss_the_answer_are_broken(): void
    {
        $this->assertTrue((new Question(['options' => ['5 ns', '2 ns', '4 ns', '2 ns'], 'answer_index' => 0]))->hasBrokenOptions());
        $this->assertTrue((new Question(['options' => ['a', 'b', 'c', 'd'], 'answer_index' => 5]))->hasBrokenOptions());
        $this->assertFalse((new Question(['options' => ['a', 'b', 'c', 'd'], 'answer_index' => 2]))->hasBrokenOptions());
    }
}
