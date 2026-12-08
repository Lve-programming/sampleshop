<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UserAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(
            ['name' => 'customer'],
            ['title' => 'مشتری']
        );

        Role::firstOrCreate(
            ['name' => 'admin'],
            ['title' => 'مدیر']
        );
    }

    // ساخت کاربر آزمایشی مشتری
    private function createCustomer(array $data = []): User
    {
        $user = User::create(array_merge([
            'full_name' => 'علی احمدی',
            'phone_number' => '09123456789',
            'password' => '12345678',
            'is_active' => true,
        ], $data));

        $user->roles()->attach(
            Role::where('name', 'customer')->first()->id
        );

        return $user;
    }

    // ساخت کاربر آزمایشی مدیر
    private function createAdmin(array $data = []): User
    {
        $user = User::create(array_merge([
            'full_name' => 'مدیر سیستم',
            'phone_number' => '09111111111',
            'password' => '12345678',
            'is_active' => true,
        ], $data));

        $user->roles()->attach(
            Role::where('name', 'admin')->first()->id
        );

        return $user;
    }

    // تست ثبت نام مشتری
    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/register', [
            'full_name' => 'علی احمدی',
            'phone_number' => '09123456789',
            'password' => '12345678',
            'password_confirmation' => '12345678',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'message',
                'user' => [
                    'id',
                    'full_name',
                    'phone_number',
                    'roles',
                ],
                'token',
            ])
            ->assertJsonPath('user.roles.0.name', 'customer');

        $this->assertDatabaseHas('users', [
            'phone_number' => '09123456789',
        ]);

        $this->assertDatabaseHas('role_user', [
            'user_id' => $response->json('user.id'),
            'role_id' => Role::where('name', 'customer')->first()->id,
        ]);
    }

    // تست جلوگیری از ثبت نام با اطلاعات نامعتبر
    public function test_register_requires_valid_data(): void
    {
        $response = $this->postJson('/api/register', [
            'full_name' => '',
            'phone_number' => '123',
            'password' => '123',
            'password_confirmation' => '456',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'full_name',
                'phone_number',
                'password',
            ]);
    }

    // تست جلوگیری از تعیین نقش ادمین در ثبت نام عمومی
    public function test_public_registration_always_assigns_customer_role(): void
    {
        $response = $this->postJson('/api/register', [
            'full_name' => 'کاربر جدید',
            'phone_number' => '09333333333',
            'password' => '12345678',
            'password_confirmation' => '12345678',
            'role' => 'admin',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.roles.0.name', 'customer');

        $this->assertDatabaseMissing('role_user', [
            'user_id' => $response->json('user.id'),
            'role_id' => Role::where('name', 'admin')->first()->id,
        ]);
    }

    // تست ورود موفق مشتری
    public function test_user_can_login(): void
    {
        $this->createCustomer();

        $response = $this->postJson('/api/login', [
            'phone_number' => '09123456789',
            'password' => '12345678',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'user',
                'token',
            ])
            ->assertJsonPath('user.phone_number', '09123456789')
            ->assertJsonPath('user.roles.0.name', 'customer');
    }

    // تست ورود با رمز اشتباه
    public function test_user_cannot_login_with_wrong_password(): void
    {
        $this->createCustomer();

        $response = $this->postJson('/api/login', [
            'phone_number' => '09123456789',
            'password' => 'wrong-password',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['phone_number']);
    }

    // تست جلوگیری از ورود مشتری غیرفعال
    public function test_inactive_user_cannot_login(): void
    {
        $this->createCustomer([
            'is_active' => false,
        ]);

        $this->postJson('/api/login', [
            'phone_number' => '09123456789',
            'password' => '12345678',
        ])->assertForbidden();
    }

    // تست ورود موفق مدیر
    public function test_admin_can_login(): void
    {
        $this->createAdmin();

        $response = $this->postJson('/api/login', [
            'phone_number' => '09111111111',
            'password' => '12345678',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'user',
                'token',
            ])
            ->assertJsonPath('user.roles.0.name', 'admin');
    }

    // تست جلوگیری از ورود مدیر غیرفعال
    public function test_inactive_admin_cannot_login(): void
    {
        $this->createAdmin([
            'is_active' => false,
        ]);

        $this->postJson('/api/login', [
            'phone_number' => '09111111111',
            'password' => '12345678',
        ])->assertForbidden();
    }

    // تست دریافت پروفایل مشتری
    public function test_authenticated_user_can_view_profile(): void
    {
        $this->createCustomer();

        $login = $this->postJson('/api/login', [
            'phone_number' => '09123456789',
            'password' => '12345678',
        ]);

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('user.phone_number', '09123456789')
            ->assertJsonPath('user.roles.0.name', 'customer');
    }

    // تست دریافت پروفایل مدیر
    public function test_admin_can_view_profile(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('user.phone_number', '09111111111')
            ->assertJsonPath('user.roles.0.name', 'admin');
    }

    // تست عدم دسترسی بدون احراز هویت
    public function test_guest_cannot_view_profile(): void
    {
        $this->getJson('/api/profile')
            ->assertUnauthorized();
    }

    // تست دسترسی مدیر به مسیر مدیریتی
    public function test_admin_can_access_admin_routes(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->getJson('/api/admin/user')
            ->assertOk();
    }

    // تست عدم دسترسی مشتری به مسیر مدیریتی
    public function test_customer_cannot_access_admin_routes(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer)
            ->getJson('/api/admin/user')
            ->assertForbidden();
    }

    // تست عدم دسترسی کاربر بدون نقش به مسیر مدیریتی
    public function test_user_without_admin_role_cannot_access_admin_routes(): void
    {
        User::create([
            'full_name' => 'کاربر عادی',
            'phone_number' => '09222222222',
            'password' => '12345678',
            'is_active' => true,
        ]);

        $user = User::where(
            'phone_number',
            '09222222222'
        )->first();

        $this->actingAs($user)
            ->getJson('/api/admin/user')
            ->assertForbidden();
    }

    // تست خروج مشتری
    public function test_user_can_logout(): void
    {
        $this->createCustomer();

        $login = $this->postJson('/api/login', [
            'phone_number' => '09123456789',
            'password' => '12345678',
        ]);

        $token = $login->json('token');

        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => 1,
        ]);
    }

    // تست خروج مدیر
    public function test_admin_can_logout(): void
    {
        $admin = $this->createAdmin();

        $login = $this->postJson('/api/login', [
            'phone_number' => '09111111111',
            'password' => '12345678',
        ]);

        $token = $login->json('token');

        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $admin->id,
        ]);
    }
}
