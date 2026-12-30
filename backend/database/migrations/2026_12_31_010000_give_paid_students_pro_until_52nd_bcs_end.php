<?php

use App\Models\ProPayment;
use App\Models\User;
use App\Services\BkashPayments;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;

/**
 * The first try ran with an old cached config that had no end date, so it skipped the students who had paid.
 * This one falls back to the 52nd BCS end date itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        $until = BkashPayments::until()
            ?? Carbon::parse('2027-12-31', 'Asia/Dhaka')->endOfDay()->setTimezone(config('app.timezone'));

        $paid = ProPayment::query()->where('status', 'approved')->pluck('user_id')->unique();
        User::query()->whereIn('id', $paid)->each(fn (User $user) => $user->grantProUntil($until));
    }

    public function down(): void {}
};
