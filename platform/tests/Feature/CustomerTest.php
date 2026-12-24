<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    private array $credentials = ['email' => 'reader@example.com', 'password' => 'test-pass-123'];

    public function test_customer_account_lifecycle_and_admin_isolation(): void
    {
        $this->get('/index')->assertSeeText('注册')->assertSeeText('登录');
        $this->get('/register')->assertOk()->assertSeeText('确认密码');
        $this->post('/register', $this->credentials + [
            'name' => '山海读者', 'password_confirmation' => $this->credentials['password'],
        ])->assertRedirect('/index');
        $customer = Customer::sole();
        $this->assertTrue(Hash::check($this->credentials['password'], $customer->password));
        $this->assertAuthenticatedAs($customer, 'reader');
        $this->assertGuest('web');
        $this->getJson('/api/v1/admin/me')->assertUnauthorized();
        $this->get('/index')->assertSeeText('山海读者')->assertSeeText('退出登录');
        $this->post('/logout')->assertRedirect('/index');
        $this->assertGuest('reader');
        $this->get('/login')->assertOk()->assertSeeText('立即注册');
        $this->post('/login', ['password' => 'incorrect'] + $this->credentials)->assertSessionHasErrors('email');
        $this->assertGuest('reader');
        $this->post('/login', $this->credentials)->assertRedirect('/index');
        $this->assertAuthenticatedAs($customer, 'reader');
        $admin = User::factory()->create();
        $this->actingAs($admin)->post('/logout');
        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertGuest('reader');
    }

    public function test_admin_sees_one_customer_after_registration_and_subsequent_logins(): void
    {
        $url = '/api/v1/admin/customers';
        $this->getJson($url)->assertUnauthorized();
        $this->freezeSecond();
        $this->post('/register', $this->credentials + [
            'name' => '山海读者', 'password_confirmation' => $this->credentials['password'],
        ])->assertRedirect('/index');
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs(User::factory()->create(), 'web');
        $this->getJson($url)->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', '山海读者')
            ->assertJsonPath('data.0.last_login_at', now()->toJSON())
            ->assertJsonMissingPath('data.0.password');

        $this->post('/logout');
        $this->travel(2)->minutes();
        $this->post('/login', ['password' => 'wrong'] + $this->credentials)->assertSessionHasErrors('email');
        $this->assertTrue(Customer::sole()->last_login_at->lt(now()));
        $this->post('/login', $this->credentials)->assertRedirect('/index');
        $this->assertAuthenticatedAs(Customer::sole(), 'reader');
        $this->getJson($url.'?search=reader%40example')->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.last_login_at', now()->toJSON());
        $this->getJson($url.'?search='.urlencode('山海'))->assertJsonPath('meta.total', 1);
        $this->getJson($url.'?search=missing')->assertJsonCount(0, 'data');
        $this->getJson($url.'?search=%25')->assertJsonCount(0, 'data');
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_invalid_registration_and_duplicate_email(): void
    {
        $data = $this->credentials + ['name' => '读者', 'password_confirmation' => $this->credentials['password']];
        $this->post('/register', ['password_confirmation' => 'wrong'] + $data)->assertSessionHasErrors('password');
        $this->assertDatabaseCount('customers', 0);
        Customer::create($this->credentials + ['name' => '读者']);
        $this->post('/register', ['email' => 'READER@example.com'] + $data)->assertSessionHasErrors('email');
        $this->assertGuest('reader');
        $this->assertDatabaseCount('customers', 1);
    }
}
