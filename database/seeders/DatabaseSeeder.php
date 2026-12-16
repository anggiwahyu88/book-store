<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('publishers')->updateOrInsert(['email' => 'publisher@test.com'], [
            'name' => 'Penerbit Nusantara',
            'address' => 'Jl. Merdeka No. 1, Madiun',
            'phone' => '081234567890',
            'website' => 'https://example.com',
            'password' => Hash::make('password'),
        ]);

        DB::table('members')->updateOrInsert(['email' => 'member@test.com'], [
            'name' => 'Budi Santoso',
            'address' => 'Jl. Pahlawan No. 10, Madiun',
            'password' => Hash::make('password'),
        ]);

        $publisherId = DB::table('publishers')->where('email', 'publisher@test.com')->value('id');
        $memberId = DB::table('members')->where('email', 'member@test.com')->value('id');

        $books = [
            ['title' => 'Belajar Laravel', 'price' => 75000],
            ['title' => 'Dasar Pengujian Perangkat Lunak', 'price' => 60000],
        ];

        foreach ($books as $book) {
            DB::table('books')->updateOrInsert(
                ['title' => $book['title'], 'publisher_id' => $publisherId],
                [
                    'price' => $book['price'],
                    'published_date' => now()->toDateString(),
                    'description' => 'Contoh deskripsi buku',
                    'thumbnail' => null,
                    'link_access' => null,
                ]
            );
        }

        // Buku pertama sudah dibeli (untuk uji gagal hapus), buku kedua belum
        DB::table('transaction')->updateOrInsert([
            'member_id' => $memberId,
            'book_id' => DB::table('books')->where('title', 'Belajar Laravel')->value('id'),
        ]);
    }
}