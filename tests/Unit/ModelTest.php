<?php

namespace Tests\Unit;

use App\Models\Book;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\TestCase;

class ModelTest extends TestCase
{
    public function test_ut01_book_memiliki_relasi_publisher(): void
    {
        $relasi = (new Book())->publisher();

        $this->assertInstanceOf(BelongsTo::class, $relasi);
        $this->assertSame('publisher_id', $relasi->getForeignKeyName());
    }

    public function test_ut02_transaction_memiliki_relasi_book(): void
    {
        $relasi = (new Transaction())->book();

        $this->assertInstanceOf(BelongsTo::class, $relasi);
        $this->assertSame('book_id', $relasi->getForeignKeyName());
    }

    public function test_ut03_transaction_memakai_tabel_transaction(): void
    {
        $this->assertSame('transaction', (new Transaction())->getTable());
    }

    public function test_ut04_kolom_book_boleh_diisi(): void
    {
        foreach (['title', 'price', 'publisher_id', 'published_date'] as $kolom) {
            $this->assertTrue((new Book())->isFillable($kolom), $kolom);
        }
    }

    public function test_ut05_kolom_transaction_boleh_diisi(): void
    {
        foreach (['id', 'member_id', 'book_id'] as $kolom) {
            $this->assertTrue((new Transaction())->isFillable($kolom), $kolom);
        }
    }
}