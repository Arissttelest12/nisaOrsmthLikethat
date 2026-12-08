<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seedPassword = config('app.seed_password');
        if ($seedPassword === null || $seedPassword === '') {
            $seedPassword = env('SEED_PASSWORD');
        }

        if (empty($seedPassword)) {
            if (app()->isProduction()) {
                throw new \RuntimeException('SEED_PASSWORD wajib diatur pada environment production.');
            }
            $seedPassword = 'SiAbon2026!';
        }

        // 1. Users
        $admin = User::firstOrCreate(
            ['email' => 'admin@siabon.id'],
            [
                'nama' => 'Hj. Karwati (Administrator)',
                'password' => Hash::make($seedPassword),
                'role' => 'administrator',
                'aktif' => true,
            ]
        );

        $manajer = User::firstOrCreate(
            ['email' => 'manajer@siabon.id'],
            [
                'nama' => 'Bpk. Rahmat Subagja (Manajer Operasional)',
                'password' => Hash::make($seedPassword),
                'role' => 'manajer',
                'aktif' => true,
            ]
        );

        $gudang = User::firstOrCreate(
            ['email' => 'gudang@siabon.id'],
            [
                'nama' => 'Ahmad Supriadi (Admin Gudang)',
                'password' => Hash::make($seedPassword),
                'role' => 'admin_gudang',
                'aktif' => true,
            ]
        );

        $produksi = User::firstOrCreate(
            ['email' => 'produksi@siabon.id'],
            [
                'nama' => 'Budi Santoso (Kepala Produksi)',
                'password' => Hash::make($seedPassword),
                'role' => 'kepala_produksi',
                'aktif' => true,
            ]
        );

        $distribusi = User::firstOrCreate(
            ['email' => 'distribusi@siabon.id'],
            [
                'nama' => 'Dedi Kurniawan (Staf Distribusi)',
                'password' => Hash::make($seedPassword),
                'role' => 'staf_distribusi',
                'aktif' => true,
            ]
        );

        // 2. Suppliers
        $sup1 = Supplier::firstOrCreate(
            ['nama_pemasok' => 'Peternakan Ayam Cianjur Berkah'],
            [
                'kontak' => '081234567890',
                'alamat' => 'Jl. Raya Sukabumi No. 45, Gekbrong, Cianjur',
                'status' => 'aktif',
            ]
        );

        $sup2 = Supplier::firstOrCreate(
            ['nama_pemasok' => 'Toko Rempah & Bumbu Sumber Rejeki'],
            [
                'kontak' => '082198765432',
                'alamat' => 'Pasar Induk Cianjur Blok B-12',
                'status' => 'aktif',
            ]
        );

        // 3. Raw Materials
        RawMaterial::firstOrCreate(
            ['nama_bahan' => 'Daging Ayam Fillet (Dada)'],
            [
                'satuan' => 'kg',
                'stok_saat_ini' => 250.00,
                'stok_minimum' => 50.00,
                'stok_maksimum' => 500.00,
            ]
        );

        RawMaterial::firstOrCreate(
            ['nama_bahan' => 'Bumbu Rempah Racik Khas Karwati'],
            [
                'satuan' => 'kg',
                'stok_saat_ini' => 60.00,
                'stok_minimum' => 15.00,
                'stok_maksimum' => 150.00,
            ]
        );

        RawMaterial::firstOrCreate(
            ['nama_bahan' => 'Minyak Goreng Kelapa Sawit'],
            [
                'satuan' => 'liter',
                'stok_saat_ini' => 80.00,
                'stok_minimum' => 20.00,
                'stok_maksimum' => 200.00,
            ]
        );

        // 4. Products and Variants
        $prod1 = Product::firstOrCreate(
            ['nama_produk' => 'Abon Ayam Asli Cianjur (Original)'],
            [
                'kategori' => 'abon',
                'deskripsi' => 'Abon ayam gurih manis renyah dengan resep tradisional otentik sejak 1991.',
            ]
        );

        ProductVariant::firstOrCreate(
            ['sku' => 'ABN-AYM-100G'],
            [
                'product_id' => $prod1->id,
                'ukuran_kemasan' => '100g',
                'harga_jual' => 30000.00,
                'stok_saat_ini' => 120.00,
                'stok_minimum' => 20.00,
                'stok_maksimum' => 300.00,
            ]
        );

        ProductVariant::firstOrCreate(
            ['sku' => 'ABN-AYM-250G'],
            [
                'product_id' => $prod1->id,
                'ukuran_kemasan' => '250g',
                'harga_jual' => 60000.00,
                'stok_saat_ini' => 80.00,
                'stok_minimum' => 15.00,
                'stok_maksimum' => 200.00,
            ]
        );

        ProductVariant::firstOrCreate(
            ['sku' => 'ABN-AYM-500G'],
            [
                'product_id' => $prod1->id,
                'ukuran_kemasan' => '500g',
                'harga_jual' => 100000.00,
                'stok_saat_ini' => 40.00,
                'stok_minimum' => 10.00,
                'stok_maksimum' => 100.00,
            ]
        );

        $prod2 = Product::firstOrCreate(
            ['nama_produk' => 'Abon Ayam Pedas Manis Special'],
            [
                'kategori' => 'abon',
                'deskripsi' => 'Abon ayam dengan rasa pedas menggigit cabe pilihan dan rempah alami aromatik.',
            ]
        );

        ProductVariant::firstOrCreate(
            ['sku' => 'ABN-PDS-100G'],
            [
                'product_id' => $prod2->id,
                'ukuran_kemasan' => '100g',
                'harga_jual' => 32000.00,
                'stok_saat_ini' => 95.00,
                'stok_minimum' => 20.00,
                'stok_maksimum' => 300.00,
            ]
        );

        ProductVariant::firstOrCreate(
            ['sku' => 'ABN-PDS-250G'],
            [
                'product_id' => $prod2->id,
                'ukuran_kemasan' => '250g',
                'harga_jual' => 64000.00,
                'stok_saat_ini' => 70.00,
                'stok_minimum' => 15.00,
                'stok_maksimum' => 200.00,
            ]
        );

        ProductVariant::firstOrCreate(
            ['sku' => 'ABN-PDS-500G'],
            [
                'product_id' => $prod2->id,
                'ukuran_kemasan' => '500g',
                'harga_jual' => 105000.00,
                'stok_saat_ini' => 30.00,
                'stok_minimum' => 10.00,
                'stok_maksimum' => 100.00,
            ]
        );

        // 5. Customers
        Customer::firstOrCreate(
            ['nama_pelanggan' => 'Toko Oleh-Oleh Sinar Rasa Cianjur'],
            [
                'tipe_pelanggan' => 'toko_oleh_oleh',
                'alamat' => 'Jl. Dr. Muwardi No. 88, Cianjur',
                'kontak' => '08561234567',
            ]
        );

        Customer::firstOrCreate(
            ['nama_pelanggan' => 'Minimarket Sumber Sejahtera Cipanas'],
            [
                'tipe_pelanggan' => 'minimarket',
                'alamat' => 'Jl. Raya Cipanas No. 12, Cipanas',
                'kontak' => '08172345678',
            ]
        );

        Customer::firstOrCreate(
            ['nama_pelanggan' => 'Distributor Abon Priangan Bandung'],
            [
                'tipe_pelanggan' => 'distributor',
                'alamat' => 'Kawasan Pergudangan Soekarno-Hatta Kav. 7, Bandung',
                'kontak' => '08139988776',
            ]
        );

        Customer::firstOrCreate(
            ['nama_pelanggan' => 'Ibu Hj. Siti Nurjanah'],
            [
                'tipe_pelanggan' => 'retail_langsung',
                'alamat' => 'Perumahan Cianjur Indah Regency Blok C-3',
                'kontak' => '08781122334',
            ]
        );

        $this->call(DemoTransactionSeeder::class);
    }
}
