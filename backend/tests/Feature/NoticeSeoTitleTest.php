<?php

namespace Tests\Feature;

use App\Models\Notice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoticeSeoTitleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_long_organisation_name_is_shortened_so_the_title_fits(): void
    {
        $title = fn (string $org, string $vacancies): string => Notice::factory()->create([
            'type' => 'circular',
            'org_bn' => $org,
            'vacancies' => $vacancies,
            'posts' => null,
            'published_on' => '2026-12-28',
        ])->seoTitle();

        $this->assertSame('ইসলামিক ফাউন্ডেশন নিয়োগ বিজ্ঞপ্তি ২০২৬: ৫৩টি পদ', $title('মসজিদভিত্তিক শিশু ও গণশিক্ষা কার্যক্রম (ইসলামিক ফাউন্ডেশন)', '53'));
        $this->assertSame('বাংলাদেশ ভূতাত্ত্বিক জরিপ অধিদপ্তর নিয়োগ বিজ্ঞপ্তি ২০২৬: ৩৫টি পদ', $title('বাংলাদেশ ভূতাত্ত্বিক জরিপ অধিদপ্তর (জিএসবি)', '35'));
        $this->assertSame('ঢাকা উত্তর সিটি কর্পোরেশন (ডিএনসিসি) নিয়োগ বিজ্ঞপ্তি ২০২৬: ১৪০৪টি পদ', $title('ঢাকা উত্তর সিটি কর্পোরেশন (ডিএনসিসি)', '1404'));
    }
}
