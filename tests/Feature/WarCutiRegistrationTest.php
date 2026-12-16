<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WarCutiRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_new_participant_can_register_without_an_hr_employee_record(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Peserta Baru',
            'email' => 'peserta.baru@example.test',
            'password' => 'secure-pass-123',
            'password_confirmation' => 'secure-pass-123',
        ]);

        $response->assertRedirect(route('login'));
        $user = User::query()->where('email', 'peserta.baru@example.test')->firstOrFail();
        $this->assertSame('participant', $user->role);
        $this->assertTrue(Hash::check('secure-pass-123', $user->password));
        $this->assertDatabaseMissing('karyawan', ['user_id' => $user->id]);
    }

    public function test_a_registered_participant_can_log_in_using_their_new_password(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Peserta Baru',
            'email' => 'peserta.baru@example.test',
            'password' => 'secure-pass-123',
            'password_confirmation' => 'secure-pass-123',
        ])->assertRedirect(route('login'));

        $response = $this->post(route('login.store'), [
            'email' => 'peserta.baru@example.test',
            'password' => 'secure-pass-123',
        ]);

        $response->assertRedirect(route('war-cuti.method.create'));
        $this->assertAuthenticated();
    }

    public function test_registration_rejects_a_duplicate_email_address(): void
    {
        User::factory()->create(['email' => 'already.used@example.test']);

        $response = $this->post(route('register.store'), [
            'name' => 'Peserta Duplikat',
            'email' => 'ALREADY.USED@example.test',
            'password' => 'secure-pass-123',
            'password_confirmation' => 'secure-pass-123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_validates_email_password_length_and_confirmation(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Peserta Invalid',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'does-not-match',
        ]);

        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_repeated_login_failures_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'unknown@example.test',
                'password' => 'wrong-password',
            ])->assertRedirect(route('login'));
        }

        $this->post(route('login.store'), [
            'email' => 'unknown@example.test',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }
}
