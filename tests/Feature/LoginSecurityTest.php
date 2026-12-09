<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\StockInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Security (Authenticity): TC-01 to TC-11 of section 5.1.3.
 * TC-07 (session timeout) is checked by hand: SESSION_LIFETIME=10 and the laravel_session cookie.
 */
class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const WRONG = 'Incorrect username or password. Please try again.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StockInventorySeeder::class);
        RateLimiter::clear('staff|127.0.0.1');
    }

    private function login(string $username, string $password)
    {
        return $this->post('/login', ['username' => $username, 'password' => $password]);
    }

    public function test_tc01_valid_login_goes_to_dashboard(): void
    {
        $this->login('staff', 'password')->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_tc02_wrong_password_is_refused(): void
    {
        $this->login('staff', 'wrong')->assertSessionHasErrors(['username' => self::WRONG]);
        $this->assertGuest();
    }

    public function test_tc03_wrong_username_gets_the_same_message(): void
    {
        $this->login('nobody', 'password')->assertSessionHasErrors(['username' => self::WRONG]);
        $this->assertGuest();
    }

    public function test_tc04_five_wrong_passwords_block_the_login(): void
    {
        foreach (range(1, 4) as $attempt) {
            $this->login('staff', 'wrong')->assertStatus(302);
        }

        $this->login('staff', 'wrong')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertSee('Too many failed attempts');
    }

    public function test_tc05_correct_password_during_lockout_is_refused(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->login('staff', 'wrong');
        }

        $this->login('staff', 'password')->assertStatus(429);
        $this->assertGuest();
    }

    public function test_tc06_login_works_after_the_lockout(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->login('staff', 'wrong');
        }

        $this->travel(61)->seconds();

        $this->login('staff', 'password')->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_tc08_and_tc09_stock_pages_need_login(): void
    {
        $this->get('/inventory')->assertRedirect('/');
        $this->get('/stock-movements')->assertRedirect('/');
        $this->postJson('/stock-movements', [])->assertStatus(401);
    }

    public function test_tc10_stock_pages_are_closed_after_logout(): void
    {
        $this->login('staff', 'password');
        $this->get('/inventory')->assertOk()->assertHeader('Cache-Control');

        $this->post('/logout')->assertRedirect('/');

        $this->get('/inventory')->assertRedirect('/');
        $this->get('/stock-movements')->assertRedirect('/');
    }

    public function test_tc11_sql_text_in_username_is_just_text(): void
    {
        $users = User::count();

        $this->login("' OR '1'='1", 'anything')->assertSessionHasErrors(['username' => self::WRONG]);

        $this->assertGuest();
        $this->assertSame($users, User::count());
    }

    public function test_passwords_are_stored_as_hashes(): void
    {
        $this->assertStringStartsWith('$2y$', User::where('username', 'staff')->value('password'));
    }

    public function test_remember_me_is_not_used_so_the_timeout_always_applies(): void
    {
        $response = $this->post('/login', ['username' => 'staff', 'password' => 'password', 'remember' => 'on']);

        $this->assertNull(collect($response->headers->getCookies())->first(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web')));
    }
}
