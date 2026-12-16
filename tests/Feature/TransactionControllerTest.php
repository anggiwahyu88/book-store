<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TransactionControllerTest extends TestCase
{
    use DatabaseTransactions;

    // Sesuai routes/web.php
    private const KOLEKSI = '/koleksi';
    private const SUKSES = '/transaction/succses';

    private function memberId(): int
    {
        return DB::table('members')->insertGetId([
            'name' => 'Member Uji',
            'email' => uniqid('', true) . '@test.com',
            'password' => bcrypt('password'),
        ]);
    }

    private function loginMember(): int
    {
        $id = $this->memberId();
        $this->actingAs(Member::findOrFail($id), 'member');

        return $id;
    }

    private function bookId(): int
    {
        $publisherId = DB::table('publishers')->insertGetId([
            'name' => 'Penerbit Uji',
            'email' => uniqid('', true) . '@test.com',
            'password' => bcrypt('password'),
        ]);

        return DB::table('books')->insertGetId([
            'title' => 'Buku Uji',
            'publisher_id' => $publisherId,
            'price' => 50000,
        ]);
    }

    private function transaksi(int $memberId, int $bookId): int
    {
        return DB::table('transaction')->insertGetId([
            'member_id' => $memberId,
            'book_id' => $bookId,
        ]);
    }

    private function jumlahTransaksi(int $memberId): int
    {
        return DB::table('transaction')->where('member_id', $memberId)->count();
    }

    private function orderId(): int
    {
        return random_int(1_000_000, 999_999_999);
    }

    public function test_tc01_menampilkan_koleksi_member(): void
    {
        $memberId = $this->loginMember();
        $this->transaksi($memberId, $this->bookId());

        $this->get(self::KOLEKSI)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Koleksi')
            ->has('transactions', 1)
            ->has('transactions.0.book.publisher'));
    }

    public function test_tc02_koleksi_kosong(): void
    {
        $this->loginMember();

        $this->get(self::KOLEKSI)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Koleksi')
            ->has('transactions', 0));
    }

    public function test_tc03_transaksi_member_lain_tidak_tampil(): void
    {
        $this->transaksi($this->memberId(), $this->bookId());
        $memberId = $this->loginMember();
        $milikSendiri = $this->transaksi($memberId, $this->bookId());

        $this->get(self::KOLEKSI)->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 1)
            ->where('transactions.0.id', $milikSendiri));
    }

    public function test_tc04_tamu_tidak_bisa_membuka_koleksi(): void
    {
        $this->get(self::KOLEKSI)->assertRedirect();
    }

    public function test_tc05_mencatat_transaksi_valid(): void
    {
        $memberId = $this->loginMember();
        $bookId = $this->bookId();

        $this->postJson(self::SUKSES, ['id_book' => $bookId, 'order_id' => $this->orderId()])
            ->assertOk()
            ->assertJson(['succses' => true]);

        $this->assertDatabaseHas('transaction', ['member_id' => $memberId, 'book_id' => $bookId]);
    }

    public function test_tc06_member_id_dari_input_diabaikan(): void
    {
        $lain = $this->memberId();
        $memberId = $this->loginMember();

        $this->postJson(self::SUKSES, [
            'id_book' => $this->bookId(),
            'order_id' => $this->orderId(),
            'member_id' => $lain,
        ]);

        $this->assertSame(1, $this->jumlahTransaksi($memberId));
        $this->assertSame(0, $this->jumlahTransaksi($lain));
    }

    public function test_tc07_id_book_kosong(): void
    {
        $memberId = $this->loginMember();

        $this->postJson(self::SUKSES, ['order_id' => $this->orderId()])->assertStatus(422);

        $this->assertSame(0, $this->jumlahTransaksi($memberId));
    }

    public function test_tc08_buku_tidak_ditemukan(): void
    {
        $memberId = $this->loginMember();

        $this->postJson(self::SUKSES, ['id_book' => 999999999, 'order_id' => $this->orderId()])
            ->assertStatus(422);

        $this->assertSame(0, $this->jumlahTransaksi($memberId));
    }

    public function test_tc09_order_id_sudah_dipakai(): void
    {
        $memberId = $this->loginMember();
        $orderId = $this->orderId();

        $this->postJson(self::SUKSES, ['id_book' => $this->bookId(), 'order_id' => $orderId]);
        $this->postJson(self::SUKSES, ['id_book' => $this->bookId(), 'order_id' => $orderId])
            ->assertStatus(422);

        $this->assertSame(1, $this->jumlahTransaksi($memberId));
    }

    public function test_tc10_buku_sudah_dimiliki(): void
    {
        $memberId = $this->loginMember();
        $bookId = $this->bookId();
        $this->transaksi($memberId, $bookId);

        $this->postJson(self::SUKSES, ['id_book' => $bookId, 'order_id' => $this->orderId()])
            ->assertStatus(422);

        $this->assertSame(1, $this->jumlahTransaksi($memberId));
    }

    public function test_tc11_tamu_tidak_bisa_mencatat_transaksi(): void
    {
        $bookId = $this->bookId();

        $this->postJson(self::SUKSES, ['id_book' => $bookId, 'order_id' => $this->orderId()])
            ->assertUnauthorized();

        $this->assertDatabaseMissing('transaction', ['book_id' => $bookId]);
    }
}