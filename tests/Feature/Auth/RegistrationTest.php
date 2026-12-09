<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Intercept all mail so no real SMTP connection is made during tests.
        Mail::fake();
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'account_type' => 'customer',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Safe-Test-Password-726!',
            'password_confirmation' => 'Safe-Test-Password-726!',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice', absolute: false));
        $this->assertTrue(User::where('email', 'test@example.com')->firstOrFail()->hasRole('customer'));
    }

    public function test_sellers_can_register_without_preseeded_roles(): void
    {
        $response = $this->post('/register', [
            'account_type' => 'vendor',
            'name' => 'Test Seller',
            'email' => 'seller@example.com',
            'password' => 'Safe-Test-Password-726!',
            'password_confirmation' => 'Safe-Test-Password-726!',
            'shop_name' => 'Test Shop',
            'city' => 'Jakarta',
            'phone' => '08123456789',
            'description' => 'Test shop description',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice', absolute: false));
        $this->assertTrue(User::where('email', 'seller@example.com')->firstOrFail()->hasAllRoles(['customer', 'vendor']));
        $this->assertDatabaseHas('shops', [
            'name' => 'Test Shop',
            'status' => 'pending',
        ]);
    }

    public function test_account_remains_authenticated_when_otp_email_delivery_fails(): void
    {
        // Force sendEmailVerificationNotification to throw so the catch block is exercised.
        Mail::shouldReceive('mailer')->andThrow(new \RuntimeException('SMTP connection refused'));

        $response = $this->post('/register', [
            'account_type' => 'customer',
            'name' => 'Test User',
            'email' => 'mail-failure@example.com',
            'password' => 'Safe-Test-Password-726!',
            'password_confirmation' => 'Safe-Test-Password-726!',
        ]);

        $this->assertAuthenticated();
        $response
            ->assertRedirect(route('verification.notice', absolute: false))
            ->assertSessionHas('error');

        $user = User::where('email', 'mail-failure@example.com')->firstOrFail();
        $this->assertNull($user->email_otp);
        $this->assertNull($user->email_otp_sent_at);
    }
}
