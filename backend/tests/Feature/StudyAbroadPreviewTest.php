<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyAbroadPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_study_abroad_visitors_and_who_went_on_to_sign_up(): void
    {
        foreach (['/study-abroad', '/study-abroad/japan', '/signup'] as $minutes => $path) {
            PageView::query()->create(['visitor_id' => 'v1', 'path' => $path, 'device' => 'mobile', 'referrer' => 'www.google.com', 'created_at' => now()->subMinutes(30 - $minutes)]);
        }
        PageView::query()->create(['visitor_id' => 'v2', 'path' => '/study-abroad/en/guides', 'device' => 'desktop', 'created_at' => now()->subHour()]);
        PageView::query()->create(['visitor_id' => 'v3', 'path' => '/bcs', 'device' => 'mobile', 'created_at' => now()->subHour()]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/study-abroad-preview')
            ->assertOk()
            ->assertSee('Study abroad preview')
            ->assertSee('Japan')
            ->assertSee('Guides')
            ->assertSee('went to log in / sign up')
            ->assertSee('www.google.com')
            ->assertDontSee('/bcs<', false);
    }
}
