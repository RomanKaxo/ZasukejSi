<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026, M6: any verified user could message any account by id –
 * administrators included, members among themselves – and nobody could block
 * a sender.
 */
class MessagingRulesTest extends TestCase
{
    use RefreshDatabase;

    private function user(?string $gender): User
    {
        return User::factory()->create(['gender' => $gender, 'email_verified_at' => now()]);
    }

    private function send(User $from, User $to)
    {
        return $this->actingAs($from)->post(route('messages.store', $to), ['message' => 'Ahoj']);
    }

    public function test_a_member_can_write_to_a_provider_and_back(): void
    {
        $member = $this->user('male');
        $provider = $this->user('female');

        $this->send($member, $provider)->assertSessionHasNoErrors();
        $this->send($provider, $member)->assertSessionHasNoErrors();

        $this->assertSame(2, Message::count());
    }

    public function test_members_cannot_write_to_each_other(): void
    {
        $this->send($this->user('male'), $this->user('male'))->assertSessionHasErrors('message');
        $this->send($this->user('female'), $this->user('female'))->assertSessionHasErrors('message');

        $this->assertSame(0, Message::count());
    }

    public function test_nobody_can_write_to_an_admin_first_but_can_reply(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->user(null);
        $admin->syncRoles(['admin']);
        $member = $this->user('male');

        $this->send($member, $admin)->assertSessionHasErrors('message');

        $this->send($admin, $member)->assertSessionHasNoErrors();
        $this->send($member, $admin)->assertSessionHasNoErrors();

        $this->assertSame(2, Message::count());
    }

    public function test_a_blocked_sender_can_no_longer_write(): void
    {
        $member = $this->user('male');
        $provider = $this->user('female');

        $this->actingAs($provider)->post(route('messages.block', $member))->assertRedirect();

        $this->send($member, $provider)->assertSessionHasErrors('message');
        $this->send($provider, $member)->assertSessionHasErrors('message');

        $this->actingAs($provider)->delete(route('messages.unblock', $member))->assertRedirect();

        $this->send($member, $provider)->assertSessionHasNoErrors();
    }

    public function test_the_thread_hides_the_form_when_writing_is_not_allowed(): void
    {
        $member = $this->user('male');
        $other = $this->user('male');

        // Pokyn zadavatele (vzhled beze změny): žádné nové tlačítko blokace
        // v konverzaci; blokace zůstává funkční na straně serveru.
        $this->actingAs($member)->get(route('messages.show', $other))
            ->assertOk()
            ->assertSee(__('front.messages.cannot_message_user'))
            ->assertDontSee(route('messages.block', $other), false)
            ->assertDontSee('id="msg-form"', false);
    }
}
