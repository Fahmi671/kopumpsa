<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupplierAccessTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::create([
            'username' => $role,
            'password' => 'test-password',
            'role' => $role,
        ]);
    }

    private function supplier(): Supplier
    {
        return Supplier::create([
            'supplier_name' => 'Test Supplier',
            'contact_person' => 'Test Contact',
            'phone_number' => '0123456789',
            'email' => 'private@example.test',
            'address' => 'Private test address',
            'status' => 'Active',
        ]);
    }

    public function test_guest_direct_urls_redirect_to_login(): void
    {
        $supplier = $this->supplier();
        $this->get('/suppliers')->assertRedirect('/');
        $this->get("/suppliers/{$supplier->supplier_id}/details")->assertRedirect('/');
        $this->getJson("/suppliers/{$supplier->supplier_id}/details")->assertUnauthorized();
        $this->postJson('/suppliers', [])->assertUnauthorized();
    }

    public function test_staff_can_view_list_but_not_full_details_or_write(): void
    {
        $supplier = $this->supplier();
        $id = $supplier->supplier_id;
        $this->actingAs($this->userWithRole('staff'));

        $page = $this->get('/suppliers')->assertOk()
            ->assertViewHas('canManageSuppliers', false)
            ->assertDontSee('private@example.test')
            ->assertDontSee('Private test address')
            ->assertDontSee('id="addSupplier"', false);

        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $this->getJson("/suppliers/{$id}/details")->assertForbidden();
        $this->postJson('/suppliers', [])->assertForbidden();
        $this->putJson("/suppliers/{$id}", [])->assertForbidden();
        $this->deleteJson("/suppliers/{$id}")->assertForbidden();
        $this->assertDatabaseHas('suppliers', ['supplier_id' => $id]);
    }

    public function test_admin_can_manage_suppliers_and_logout_blocks_access(): void
    {
        $this->actingAs($this->userWithRole('admin'));
        $this->get('/suppliers')->assertOk()->assertViewHas('canManageSuppliers', true);

        $payload = [
            'name' => 'New Supplier',
            'contact' => 'Test Contact',
            'phone' => '0123456789',
            'email' => 'test@example.test',
            'address' => 'Test address',
            'status' => 'Active',
            'products' => [],
        ];

        $id = $this->postJson('/suppliers', $payload)->assertCreated()->json('supplier.id');
        $this->getJson("/suppliers/{$id}/details")->assertOk();
        $payload['name'] = 'Updated Supplier';
        $this->putJson("/suppliers/{$id}", $payload)->assertOk();
        $this->assertDatabaseHas('suppliers', ['supplier_id' => $id, 'supplier_name' => 'Updated Supplier']);
        $this->deleteJson("/suppliers/{$id}")->assertOk();
        $this->assertDatabaseMissing('suppliers', ['supplier_id' => $id]);

        $this->post('/logout')->assertRedirect('/');
        $this->get('/suppliers')->assertRedirect('/');
    }

    public function test_new_users_default_to_staff(): void
    {
        DB::table('users')->insert([
            'username' => 'new_user',
            'password' => 'unused-test-value',
        ]);

        $this->assertDatabaseHas('users', ['username' => 'new_user', 'role' => 'staff']);
    }
}
