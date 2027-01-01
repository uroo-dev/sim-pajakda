<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PembayaranSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_payments_use_the_super_admin_as_a_valid_cashier(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::whereHas('role', fn ($query) => $query->where('kode_role', 'SUPER_ADMIN'))
            ->firstOrFail();

        $this->assertGreaterThan(0, Pembayaran::count());
        $this->assertSame(0, Pembayaran::where('kasir_id', '!=', $superAdmin->id)->count());
    }
}
