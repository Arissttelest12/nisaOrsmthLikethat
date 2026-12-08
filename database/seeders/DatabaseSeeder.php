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

        // 1. Users (5 roles)
        User::firstOrCreate(
            ['email' => 'admin@siabon.id'],
            [
                'nama' => 'Hj. Karwati (Administrator)',
                'password' => Hash::make($seedPassword),
                'role' => 'administrator',
                'aktif' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'manajer@siabon.id'],
            [
                'nama' => 'Bpk. Rahmat Subagja (Manajer Operasional)',
                'password' => Hash::make($seedPassword),
                'role' => 'manajer',
                'aktif' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'gudang@siabon.id'],
            [
                'nama' => 'Ahmad Supriadi (Admin Gudang)',
                'password' => Hash::make($seedPassword),
                'role' => 'admin_gudang',
                'aktif' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'produksi@siabon.id'],
            [
                'nama' => 'Budi Santoso (Kepala Produksi)',
                'password' => Hash::make($seedPassword),
                'role' => 'kepala_produksi',
                'aktif' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'distribusi@siabon.id'],
            [
                'nama' => 'Dedi Kurniawan (Staf Distribusi)',
                'password' => Hash::make($seedPassword),
                'role' => 'staf_distribusi',
                'aktif' => true,
            ]
        );

        // 2. Suppliers
        Supplier::firstOrCreate(
            ['nama_pemasok' => 'Peternakan Ayam Cianjur Berkah'],
            [
                'kontak' => '081234567890',
                'alamat' => 'Jl. Raya Sukabumi No. 45, Gekbrong, Cianjur',
                'status' => 'aktif',
            ]
        );

        Supplier::firstOrCreate(
            ['nama_pemasok' => 'RPH Sapi Priangan Mandiri'],
            [
                'kontak' => '081345678901',
                'alamat' => 'Jl. Raya Bandung Km 8, Karangtengah, Cianjur',
                'status' => 'aktif',
            ]
        );

        Supplier::firstOrCreate(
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
                'stok_saat_ini' => 350.00,
                'stok_minimum' => 50.00,
                'stok_maksimum' => 500.00,
            ]
        );

        RawMaterial::firstOrCreate(
            ['nama_bahan' => 'Daging Sapi Has Dalam'],
            [
                'satuan' => 'kg',
                'stok_saat_ini' => 220.00,
                'stok_minimum' => 30.00,
                'stok_maksimum' => 300.00,
            ]
        );

        RawMaterial::firstOrCreate(
            ['nama_bahan' => 'Bumbu Rempah Racik Khas Karwati'],
            [
                'satuan' => 'kg',
                'stok_saat_ini' => 140.00,
                'stok_minimum' => 15.00,
                'stok_maksimum' => 200.00,
            ]
        );

        RawMaterial::firstOrCreate(
            ['nama_bahan' => 'Minyak Goreng Kelapa Sawit'],
            [
                'satuan' => 'liter',
                'stok_saat_ini' => 120.00,
                'stok_minimum' => 25.00,
                'stok_maksimum' => 200.00,
            ]
        );

        RawMaterial::firstOrCreate(
            ['nama_bahan' => 'Gula Merah & Kelapa Parut'],
            [
                'satuan' => 'kg',
                'stok_saat_ini' => 95.00,
                'stok_minimum' => 20.00,
                'stok_maksimum' => 150.00,
            ]
        );

        // 4. Products and Variants (Abon & Gepuk, Ayam & Sapi, kemasan 100g / 250g / 500g)
        $catalog = [
            [
                'nama_produk' => 'Abon Ayam Asli Cianjur (Original)',
                'kategori' => 'abon',
                'deskripsi' => 'Abon ayam gurih manis renyah dengan resep tradisional otentik sejak 1991.',
                'variants' => [
                    ['sku' => 'ABN-AYM-100G', 'ukuran' => '100g', 'harga' => 30000.00, 'stok' => 120, 'min' => 20, 'max' => 300],
                    ['sku' => 'ABN-AYM-250G', 'ukuran' => '250g', 'harga' => 60000.00, 'stok' => 80, 'min' => 15, 'max' => 200],
                    ['sku' => 'ABN-AYM-500G', 'ukuran' => '500g', 'harga' => 100000.00, 'stok' => 45, 'min' => 10, 'max' => 120],
                ],
            ],
            [
                'nama_produk' => 'Abon Ayam Pedas Manis Special',
                'kategori' => 'abon',
                'deskripsi' => 'Abon ayam dengan rasa pedas menggigit cabe pilihan dan rempah alami aromatik.',
                'variants' => [
                    ['sku' => 'ABN-PDS-100G', 'ukuran' => '100g', 'harga' => 32000.00, 'stok' => 95, 'min' => 20, 'max' => 300],
                    ['sku' => 'ABN-PDS-250G', 'ukuran' => '250g', 'harga' => 64000.00, 'stok' => 70, 'min' => 15, 'max' => 200],
                    ['sku' => 'ABN-PDS-500G', 'ukuran' => '500g', 'harga' => 105000.00, 'stok' => 35, 'min' => 10, 'max' => 120],
                ],
            ],
            [
                'nama_produk' => 'Abon Sapi Asli Cianjur',
                'kategori' => 'abon',
                'deskripsi' => 'Abon daging sapi pilihan berserat halus dengan bumbu rempah tradisional Karwati.',
                'variants' => [
                    ['sku' => 'ABN-SPI-100G', 'ukuran' => '100g', 'harga' => 38000.00, 'stok' => 90, 'min' => 20, 'max' => 250],
                    ['sku' => 'ABN-SPI-250G', 'ukuran' => '250g', 'harga' => 80000.00, 'stok' => 60, 'min' => 15, 'max' => 180],
                    ['sku' => 'ABN-SPI-500G', 'ukuran' => '500g', 'harga' => 150000.00, 'stok' => 30, 'min' => 10, 'max' => 100],
                ],
            ],
            [
                'nama_produk' => 'Gepuk Ayam Gurih Cianjur',
                'kategori' => 'gepuk',
                'deskripsi' => 'Gepuk daging ayam empuk berbalut serundeng gurih khas Cianjur.',
                'variants' => [
                    ['sku' => 'GPK-AYM-100G', 'ukuran' => '100g', 'harga' => 28000.00, 'stok' => 85, 'min' => 20, 'max' => 250],
                    ['sku' => 'GPK-AYM-250G', 'ukuran' => '250g', 'harga' => 58000.00, 'stok' => 55, 'min' => 15, 'max' => 180],
                    ['sku' => 'GPK-AYM-500G', 'ukuran' => '500g', 'harga' => 105000.00, 'stok' => 28, 'min' => 10, 'max' => 100],
                ],
            ],
            [
                'nama_produk' => 'Gepuk Sapi Khas Cianjur',
                'kategori' => 'gepuk',
                'deskripsi' => 'Gepuk daging sapi has dalam dimasak perlahan dengan santan dan gula aren.',
                'variants' => [
                    ['sku' => 'GPK-SPI-100G', 'ukuran' => '100g', 'harga' => 40000.00, 'stok' => 75, 'min' => 15, 'max' => 220],
                    ['sku' => 'GPK-SPI-250G', 'ukuran' => '250g', 'harga' => 85000.00, 'stok' => 50, 'min' => 15, 'max' => 160],
                    ['sku' => 'GPK-SPI-500G', 'ukuran' => '500g', 'harga' => 160000.00, 'stok' => 25, 'min' => 10, 'max' => 100],
                ],
            ],
        ];

        foreach ($catalog as $item) {
            $product = Product::firstOrCreate(
                ['nama_produk' => $item['nama_produk']],
                [
                    'kategori' => $item['kategori'],
                    'deskripsi' => $item['deskripsi'],
                ]
            );

            foreach ($item['variants'] as $v) {
                ProductVariant::firstOrCreate(
                    ['sku' => $v['sku']],
                    [
                        'product_id' => $product->id,
                        'ukuran_kemasan' => $v['ukuran'],
                        'harga_jual' => $v['harga'],
                        'stok_saat_ini' => $v['stok'],
                        'stok_minimum' => $v['min'],
                        'stok_maksimum' => $v['max'],
                    ]
                );
            }
        }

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
