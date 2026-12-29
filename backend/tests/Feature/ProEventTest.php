<?php

namespace Tests\Feature;

use App\Models\ProEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_and_students_actions_are_logged(): void
    {
        $this->withHeaders(['X-Visitor-Id' => 'visitor-1', 'User-Agent' => 'Mozilla/5.0 (iPhone) Mobile Safari'])
            ->postJson(route('api.v1.pro-events'), ['event' => 'popup_click', 'meta' => ['place' => 'home', 'nested' => ['x']], 'path' => '/'])
            ->assertOk();

        $student = User::factory()->create();
        $this->actingAs($student)->postJson(route('api.v1.pro-events'), ['event' => 'pro_page_view'])->assertOk();

        $this->assertDatabaseHas('pro_events', ['visitor_id' => 'visitor-1', 'event' => 'popup_click', 'place' => 'home', 'device' => 'mobile', 'user_id' => null]);
        $this->assertDatabaseHas('pro_events', ['event' => 'pro_page_view', 'user_id' => $student->id]);
        $this->assertSame(['place' => 'home'], ProEvent::query()->where('event', 'popup_click')->first()->meta);
    }

    public function test_bad_event_names_are_refused(): void
    {
        $this->postJson(route('api.v1.pro-events'), ['event' => 'Drop Table;'])->assertUnprocessable();
        $this->assertSame(0, ProEvent::query()->count());
    }

    public function test_the_admin_activity_page_opens(): void
    {
        ProEvent::factory()->create(['event' => 'pro_submit', 'user_id' => User::factory()->create(['name' => 'Rahim'])->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/pro-activity')
            ->assertOk()
            ->assertSee('Pro activity')
            ->assertSee('Sent a TrxID')
            ->assertSee('Rahim');
    }
}
