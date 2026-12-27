<?php

namespace Tests\Feature;

use App\Models\RentalIntegrationTransfer;
use App\Models\RentalIntegrationTransferLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RentalIntegrationStockTest extends TestCase
{
    use RefreshDatabase;

    private function makeWarehouseUser(): array
    {
        $divisionId = DB::table('divisis')->insertGetId([
            'name' => 'Gudang Test',
            'logo' => 'test.png',
            'kode' => 'TST',
            'inv_format' => 'TST',
            'no_rek' => '-',
            'email' => 'gudang-test@example.test',
            'phone' => '081234567890',
            'alamat' => 'Test',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::create([
            'divisi_id' => $divisionId,
            'name' => 'Gudang Test',
            'email' => 'gudang-test@example.test',
            'password' => Hash::make('secret'),
            'phone' => '081234567890',
        ]);

        $role = Role::firstOrCreate(['name' => 'gudang', 'guard_name' => 'web']);
        $user->assignRole($role);

        return [$user, $divisionId];
    }

    private function makeStock(int $divisionId, int $accessoryStock = 10, bool $external = false): array
    {
        $accessoryId = DB::table('accessories')->insertGetId([
            'divisi_id' => $divisionId,
            'name' => 'Kabel Test',
            'price' => '10000',
            'capital_price' => '5000',
            'code_acces' => 'ACC-TEST-'.uniqid(),
            'stok' => $accessoryStock,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $itemId = DB::table('items')->insertGetId([
            'itemcategory_id' => 1,
            'divisi_id' => $divisionId,
            'name' => 'Kamera Test',
            'price' => '100000',
            'capital_price' => '50000',
            'no_seri' => 'SERIAL-'.uniqid(),
            'status' => 0,
            'is_external' => $external,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $serial = DB::table('items')->where('id', $itemId)->value('no_seri');

        $itemInId = DB::table('item_ins')->insertGetId([
            'itemcategory_id' => 1,
            'divisi_id' => $divisionId,
            'name' => 'Kamera Test',
            'price' => '100000',
            'capital_price' => '50000',
            'no_seri' => $serial,
            'kode_msk' => null,
            'ppn' => null,
            'status' => 0,
            'is_external' => $external,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$accessoryId, $itemId, $itemInId, $serial];
    }

    private function makeTransfer(int $divisionId, string $direction, string $status, array $stock): RentalIntegrationTransfer
    {
        [$accessoryId, $itemId, $itemInId, $serial] = $stock;
        $transfer = RentalIntegrationTransfer::create([
            'transfer_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'direction' => $direction,
            'requester_system' => $direction === 'incoming' ? 'rentaladhijasa' : 'penjualan',
            'provider_system' => $direction === 'incoming' ? 'penjualan' : 'rentaladhijasa',
            'status' => $status,
            'source_division_id' => $divisionId,
            'destination_division_id' => $divisionId,
            'metadata' => [],
        ]);

        $transfer->lines()->createMany([
            [
                'item_type' => 'accessory',
                'remote_item_id' => $accessoryId,
                'integration_uuid' => (string) \Illuminate\Support\Str::uuid(),
                'accessories_id' => $accessoryId,
                'name' => 'Kabel Test',
                'quantity' => 3,
            ],
            [
                'item_type' => 'item',
                'remote_item_id' => $itemId,
                'integration_uuid' => (string) \Illuminate\Support\Str::uuid(),
                'item_id' => $itemId,
                'name' => 'Kamera Test',
                'serial_number' => $serial,
                'quantity' => 1,
            ],
        ]);

        return $transfer->load('lines');
    }

    public function test_approving_a_request_that_is_already_processed_is_blocked(): void
    {
        [$user, $divisionId] = $this->makeWarehouseUser();
        $stock = $this->makeStock($divisionId, 10);
        $transfer = $this->makeTransfer($divisionId, 'incoming', 'shipped', $stock);

        $this->actingAs($user, 'web')
            ->patch('/gudang/integrasi-rental/'.$transfer->id.'/approve')
            ->assertStatus(409);

        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 10]);
        $this->assertDatabaseHas('items', ['id' => $stock[1], 'is_external' => 0]);
        $this->assertDatabaseHas('item_ins', ['id' => $stock[2], 'is_external' => 0]);
    }

    public function test_approving_a_rental_request_decrements_accessories_and_holds_item(): void
    {
        [$user, $divisionId] = $this->makeWarehouseUser();
        $stock = $this->makeStock($divisionId);
        $transfer = $this->makeTransfer($divisionId, 'incoming', 'pending', $stock);
        config([
            'services.rental_integration.shared_secret' => 'test-secret',
            'services.rental_integration.rental_url' => 'https://rental.example.test',
        ]);
        Http::fake(['*' => Http::response(['status' => 'shipped'], 200)]);

        $this->actingAs($user, 'web')
            ->patch('/gudang/integrasi-rental/'.$transfer->id.'/approve')
            ->assertStatus(302);

        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 7]);
        $this->assertDatabaseHas('items', ['id' => $stock[1], 'is_external' => 1]);
        $this->assertDatabaseHas('item_ins', ['id' => $stock[2], 'is_external' => 1]);
        $this->assertDatabaseHas('rental_integration_transfers', [
            'id' => $transfer->id,
            'status' => 'shipped',
        ]);
    }

    public function test_rental_return_callback_restores_provider_stock_once(): void
    {
        [$user, $divisionId] = $this->makeWarehouseUser();
        $stock = $this->makeStock($divisionId, 0, true);
        $transfer = $this->makeTransfer($divisionId, 'outgoing', 'return_requested', $stock);
        config(['services.rental_integration.shared_secret' => 'test-secret']);

        $payload = ['status' => 'return_accepted'];
        $this->withHeader('X-Integration-Key', 'test-secret')
            ->patchJson('/api/integration/v1/transfers/'.$transfer->transfer_uuid.'/status', $payload)
            ->assertOk();

        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 3]);
        $this->assertDatabaseHas('items', ['id' => $stock[1], 'is_external' => 0]);
        $this->assertDatabaseHas('item_ins', ['id' => $stock[2], 'is_external' => 0]);

        $this->withHeader('X-Integration-Key', 'test-secret')
            ->patchJson('/api/integration/v1/transfers/'.$transfer->transfer_uuid.'/status', $payload)
            ->assertOk();

        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 3]);
    }

    public function test_receiving_and_returning_a_rental_transfer_moves_local_stock_both_ways(): void
    {
        [$user, $divisionId] = $this->makeWarehouseUser();
        $stock = $this->makeStock($divisionId, 2, true);
        $transfer = $this->makeTransfer($divisionId, 'outgoing', 'shipped', $stock);
        config([
            'services.rental_integration.shared_secret' => 'test-secret',
            'services.rental_integration.rental_url' => 'https://rental.example.test',
        ]);
        Http::fake(['*' => Http::response(['status' => 'ok'], 200)]);

        $this->actingAs($user, 'web')
            ->patch('/gudang/integrasi-rental/'.$transfer->id.'/receive')
            ->assertStatus(302);

        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 5]);
        $this->assertDatabaseHas('items', ['id' => $stock[1], 'is_external' => 0]);
        $this->assertDatabaseHas('item_ins', ['id' => $stock[2], 'is_external' => 0]);

        $this->actingAs($user, 'web')
            ->patch('/gudang/integrasi-rental/'.$transfer->id.'/return')
            ->assertStatus(302);

        // The requester records the return request. Stock moves after provider confirmation.
        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 5]);
        $this->withHeader('X-Integration-Key', 'test-secret')
            ->patchJson('/api/integration/v1/transfers/'.$transfer->transfer_uuid.'/status', ['status' => 'return_accepted'])
            ->assertOk();

        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 2]);
        $this->assertDatabaseHas('items', ['id' => $stock[1], 'is_external' => 1]);
        $this->assertDatabaseHas('item_ins', ['id' => $stock[2], 'is_external' => 1]);
        $this->assertDatabaseHas('rental_integration_transfers', [
            'id' => $transfer->id,
            'status' => 'return_accepted',
        ]);
    }
}
