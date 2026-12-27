<?php

namespace Tests\Feature\Clients;

use App\Enums\ClientType;
use App\Enums\ClientUserRole;
use App\Models\Client;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientManagersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function manager(): User
    {
        return tap(User::factory()->create())->assignRole('manager');
    }

    private function admin(): User
    {
        return tap(User::factory()->create())->assignRole('admin');
    }

    private function clientWithCreator(User $creator): Client
    {
        $client = Client::create(['name' => 'X', 'type' => ClientType::INDIVIDUAL->value, 'is_active' => true]);
        $client->managers()->attach($creator->id, ['role' => ClientUserRole::CREATOR->value]);
        return $client;
    }

    public function test_store_requires_owner(): void
    {
        $this->actingAs($this->manager())
            ->post(route('clients.store'), ['name' => 'X', 'type' => ClientType::INDIVIDUAL->value])
            ->assertSessionHasErrors('owner_id');
    }

    public function test_admin_cannot_be_owner(): void
    {
        $this->actingAs($this->manager())
            ->post(route('clients.store'), [
                'name' => 'X', 'type' => ClientType::INDIVIDUAL->value, 'owner_id' => $this->admin()->id,
            ])
            ->assertSessionHasErrors('owner_id');
    }

    public function test_creator_is_owner_when_self_selected(): void
    {
        $u = $this->manager();
        $this->actingAs($u)->post(route('clients.store'), [
            'name' => 'X', 'type' => ClientType::INDIVIDUAL->value, 'owner_id' => $u->id,
        ])->assertRedirect();

        $client = Client::first();
        $this->assertSame(1, $client->managers()->count());
        $this->assertSame(ClientUserRole::CREATOR->value, $client->managers->first()->pivot->role);
        $this->assertSame($u->id, $client->effectiveOwner()->id);
    }

    public function test_separate_owner_and_observer_dedupe(): void
    {
        $creator = $this->manager();
        $owner = $this->manager();
        $obs = $this->manager();

        $this->actingAs($creator)->post(route('clients.store'), [
            'name' => 'X', 'type' => ClientType::INDIVIDUAL->value,
            'owner_id' => $owner->id, 'observers' => [$obs->id, $owner->id],
        ])->assertRedirect();

        $client = Client::first();
        $this->assertSame(3, $client->managers()->count());
        $this->assertSame($owner->id, $client->effectiveOwner()->id);
    }

    public function test_observer_cannot_update(): void
    {
        $creator = $this->manager();
        $observer = $this->manager();
        $client = $this->clientWithCreator($creator);
        $client->managers()->attach($observer->id, ['role' => ClientUserRole::OBSERVER->value]);

        $this->actingAs($observer)
            ->put(route('clients.update', $client), ['name' => 'Y', 'type' => ClientType::INDIVIDUAL->value])
            ->assertForbidden();
    }

    public function test_visibility_only_for_managers_and_admin(): void
    {
        $creator = $this->manager();
        $stranger = $this->manager();
        $client = $this->clientWithCreator($creator);

        $this->actingAs($stranger)->get(route('clients.show', $client))->assertForbidden();
        $this->actingAs($creator)->get(route('clients.show', $client))->assertOk();
        $this->actingAs($this->admin())->get(route('clients.show', $client))->assertOk();
    }

    public function test_non_admin_cannot_change_creator(): void
    {
        $creator = $this->manager();
        $other = $this->manager();
        $client = $this->clientWithCreator($creator);

        $this->actingAs($creator)->put(route('clients.update', $client), [
            'name' => 'X', 'type' => ClientType::INDIVIDUAL->value,
            'managers' => [
                ['user_id' => $other->id, 'role' => 'creator'],
                ['user_id' => $creator->id, 'role' => 'observer'],
            ],
        ])->assertSessionHasErrors('managers');
    }

    public function test_destroy_with_children_forbidden(): void
    {
        $company = Client::create(['name' => 'C', 'type' => ClientType::LEGAL->value, 'is_active' => true]);
        Client::create(['name' => 'E', 'type' => ClientType::EMPLOYEE->value, 'parent_id' => $company->id, 'is_active' => true]);

        $this->actingAs($this->admin())->delete(route('clients.destroy', $company))->assertForbidden();
    }
}
