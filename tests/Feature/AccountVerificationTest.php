<?php

use App\Models\User;
use App\Notifications\VerifyEmailOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('registration sends an email verification code', function () {
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'Verified Customer',
        'email' => 'both@example.com',
        'phone' => '639175550100',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('account.dashboard'));

    $user = User::where('email', 'both@example.com')->firstOrFail();

    Notification::assertSentTo($user, VerifyEmailOtp::class);

    expect($user->verificationCodes()->where('channel', 'email')->count())->toBe(1);
});

test('an email code verifies the account and cannot be reused', function () {
    Notification::fake();
    $user = User::factory()->create(['email_verified_at' => null]);

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertRedirect();

    $code = null;
    Notification::assertSentTo($user, VerifyEmailOtp::class, function (VerifyEmailOtp $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    expect($code)->toHaveLength(6)
        ->and($code)->toMatch('/^\d{6}$/');

    $this->post(route('verification.verify'), ['code' => $code])
        ->assertRedirect(route('account.dashboard'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and($user->verificationCodes()->firstOrFail()->verified_at)->not->toBeNull();

    $this->post(route('verification.verify'), ['code' => $code])
        ->assertSessionHasErrors('code');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('incorrect codes are rejected and attempts are limited', function () {
    Notification::fake();
    $user = User::factory()->create(['email_verified_at' => null]);

    $this->actingAs($user)->post(route('verification.send'))->assertRedirect();

    $code = null;
    Notification::assertSentTo($user, VerifyEmailOtp::class, function (VerifyEmailOtp $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    $wrongCode = $code === '000000' ? '111111' : '000000';

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('verification.verify'), ['code' => $wrongCode])
            ->assertSessionHasErrors('code');
    }

    $this->post(route('verification.verify'), ['code' => $code])
        ->assertSessionHasErrors('code');

    expect($user->verificationCodes()->firstOrFail()->attempts)->toBe(5)
        ->and($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('a new code invalidates the previous one and resends are throttled', function () {
    Notification::fake();
    $user = User::factory()->create(['email_verified_at' => null]);

    $this->actingAs($user)->post(route('verification.send'))->assertRedirect();

    $this->post(route('verification.send'))->assertSessionHasErrors('code');
    expect($user->verificationCodes()->count())->toBe(1);

    $this->travel(61)->seconds();
    $this->post(route('verification.send'))->assertRedirect();

    $codes = [];
    Notification::assertSentToTimes($user, VerifyEmailOtp::class, 2);
    Notification::assertSentTo($user, VerifyEmailOtp::class, function (VerifyEmailOtp $notification) use (&$codes): bool {
        $codes[] = $notification->code;

        return true;
    });

    expect($user->verificationCodes()->count())->toBe(2);

    $oldest = $user->verificationCodes()->oldest()->firstOrFail();
    expect($oldest->isExpired())->toBeTrue();

    $this->post(route('verification.verify'), ['code' => $codes[0]])
        ->assertSessionHasErrors('code');
    $this->post(route('verification.verify'), ['code' => $codes[1]])
        ->assertRedirect(route('account.dashboard'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('changing an email clears verification and sends a fresh code', function () {
    Notification::fake();
    $user = User::factory()->create([
        'email' => 'old@example.com',
        'phone' => '639175550199',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user)->patch(route('account.update'), [
        'name' => $user->name,
        'email' => 'new@example.com',
        'phone' => $user->phone,
    ])->assertRedirect(route('account.dashboard'));

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo($user->fresh(), VerifyEmailOtp::class);
});

test('a code cannot verify a contact that changed after the code was issued', function () {
    Notification::fake();
    $user = User::factory()->create([
        'email' => 'first@example.com',
        'email_verified_at' => null,
    ]);

    $this->actingAs($user)->post(route('verification.send'))->assertRedirect();

    $code = null;
    Notification::assertSentTo($user, VerifyEmailOtp::class, function (VerifyEmailOtp $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    $user->forceFill(['email' => 'second@example.com'])->save();

    $this->post(route('verification.verify'), ['code' => $code])
        ->assertSessionHasErrors('code');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});
