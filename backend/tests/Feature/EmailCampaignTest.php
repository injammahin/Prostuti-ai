<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class EmailCampaignTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> */
    private array $email = [
        'subject' => '{name}, new current affairs',
        'heading' => 'Hello {name}',
        'body' => "First paragraph.\n\nSecond paragraph.",
        'button_text' => 'Read now',
        'button_url' => '/current-affairs',
    ];

    public function test_the_admin_emails_the_selected_students_except_those_who_unsubscribed(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->admin()->create());
        $rahim = User::factory()->create(['name' => 'Rahim Uddin']);
        $karim = User::factory()->create();
        $karim->forceFill(['emails_unsubscribed_at' => now()])->save();
        $notSelected = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->selectTableRecords([$rahim->id, $karim->id])
            ->callAction(TestAction::make('email')->table()->bulk(), [...$this->email, 'test_only' => false])
            ->assertHasNoFormErrors();

        Mail::assertSent(CampaignMail::class, 1);
        Mail::assertSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->hasTo($rahim->email)
            && $mail->envelope()->subject === 'Rahim, new current affairs'
            && str_contains($mail->render(), rtrim(config('app.frontend_url'), '/').'/current-affairs'));
        Mail::assertNotSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->hasTo($notSelected->email));

        $campaign = EmailCampaign::query()->sole();
        $this->assertSame([2, 1, 0, 1], [$campaign->recipients, $campaign->sent, $campaign->failed, $campaign->skipped]);
        $this->assertNotNull($campaign->finished_at);
    }

    public function test_a_test_email_goes_only_to_the_admin(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $student = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->selectTableRecords([$student->id])
            ->callAction(TestAction::make('email')->table()->bulk(), [...$this->email, 'test_only' => true]);

        Mail::assertSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->hasTo($admin->email));
        Mail::assertNotSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->hasTo($student->email));
        $this->assertSame(0, EmailCampaign::query()->count());
    }

    public function test_the_unsubscribe_link_works_only_when_signed(): void
    {
        $student = User::factory()->create();

        $this->get("/email/unsubscribe/{$student->id}")->assertForbidden();
        $this->post(URL::signedRoute('email.unsubscribe', ['user' => $student->id]))->assertOk();

        $this->assertNotNull($student->fresh()->emails_unsubscribed_at);
    }
}
