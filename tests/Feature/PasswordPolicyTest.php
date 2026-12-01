<?php

namespace Tests\Feature;

use App\Livewire\RegisterModal;
use App\Livewire\ResetModal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026, M5: eight characters of anything were enough although
 * the hint promised more, and the password reset told whether an e-mail had
 * an account.
 */
class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_a_password_without_numbers(): void
    {
        Livewire::test(RegisterModal::class)
            ->set('name', 'Tester')
            ->set('email', 'new@example.com')
            ->set('password', 'abcdefgh')
            ->set('gender', 'male')
            ->call('register')
            ->assertHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_the_reset_form_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'known@example.com']);

        $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'known@example.com']);
        $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nobody@example.com']);

        $known->assertSessionHasNoErrors()->assertSessionHas('status');
        $unknown->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));
    }

    public function test_the_reset_modal_answers_the_same_for_an_unknown_email(): void
    {
        Notification::fake();

        Livewire::test(ResetModal::class)
            ->set('email', 'nobody@example.com')
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSet('emailSent', true);
    }

    public function test_setting_a_new_password_follows_the_same_rule(): void
    {
        $this->post('/reset-password', [
            'token' => 'x',
            'email' => 'known@example.com',
            'password' => 'abcdefgh',
            'password_confirmation' => 'abcdefgh',
        ])->assertSessionHasErrors('password');
    }
}
