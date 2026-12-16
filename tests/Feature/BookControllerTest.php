<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Publisher;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BookControllerTest extends TestCase
{
    use DatabaseTransactions;

    // SESUAIKAN dengan routes/web.php
    private const HOME = '/';
    private const LIST = '/book';
    private const UPLOAD = '/book/upload';
    private const STORE = '/book';
    private const DELETE = '/book/delete';   // id dikirim lewat body
    private const EDIT = '/book/';           // diikuti {id}

    // SESUAIKAN kolom di tiga helper berikut dengan migration
    private function publisher(): Publisher
    {
        return Publisher::forceCreate([
            'name' => 'Penerbit Uji',
            'email' => uniqid() . '@test.com',
            'password' => bcrypt('password'),
        ]);
    }

    private function bookData(array $override = []): array
    {
        return array_merge([
            'title' => 'Buku Uji',
            'price' => 50000,
        ], $override);
    }

    private function book(Publisher $publisher, array $override = []): Book
    {
        return Book::forceCreate($this->bookData(array_merge([
            'publisher_id' => $publisher->id,
            'published_date' => Carbon::today(),
        ], $override)));
    }

    private function loginPublisher(): Publisher
    {
        $publisher = $this->publisher();
        $this->actingAs($publisher, 'publisher');

        return $publisher;
    }

    public function test_tc01_home_menampilkan_semua_buku(): void
    {
        \Illuminate\Support\Facades\DB::table('books')->delete();

        $this->book($this->publisher());
        $this->book($this->publisher());

        $this->get(self::HOME)->assertOk()->assertInertia(fn(Assert $page) => $page
            ->component('Home')
            ->has('books', 2)
            ->has('books.0.publisher'));
    }

    public function test_tc02_home_tanpa_buku(): void
    {
        \Illuminate\Support\Facades\DB::table('books')->delete();

        $this->get(self::HOME)->assertOk()->assertInertia(fn(Assert $page) => $page
            ->component('Home')
            ->has('books', 0));
    }

    public function test_tc03_halaman_upload_tampil(): void
    {
        $this->loginPublisher();

        $this->get(self::UPLOAD)->assertOk()->assertInertia(fn(Assert $page) => $page
            ->component('BookUpload'));
    }

    public function test_tc04_hanya_menampilkan_buku_milik_publisher(): void
    {
        $publisher = $this->loginPublisher();
        $milikSendiri = $this->book($publisher);
        $this->book($this->publisher());

        $this->get(self::LIST)->assertOk()->assertInertia(fn(Assert $page) => $page
            ->component('Book')
            ->has('books', 1)
            ->where('books.0.id', $milikSendiri->id));
    }

    public function test_tc05_publisher_belum_memiliki_buku(): void
    {
        $this->loginPublisher();

        $this->get(self::LIST)->assertOk()->assertInertia(fn(Assert $page) => $page
            ->component('Book')
            ->has('books', 0));
    }

    public function test_tc06_tambah_buku_data_valid(): void
    {
        $this->loginPublisher();

        $this->post(self::STORE, $this->bookData())->assertRedirect('/book');

        $this->assertDatabaseHas('books', ['title' => 'Buku Uji']);
    }

    public function test_tc07_publisher_id_dan_tanggal_diisi_otomatis(): void
    {
        $publisher = $this->loginPublisher();
        $lain = $this->publisher();

        $this->post(self::STORE, $this->bookData([
            'publisher_id' => $lain->id,
            'published_date' => '2000-01-01',
        ]));

        $book = Book::firstOrFail();
        $this->assertEquals($publisher->id, $book->publisher_id);
        $this->assertTrue(Carbon::parse($book->published_date)->isToday());
    }

    public function test_tc08_tambah_buku_data_tidak_lengkap(): void
    {
        $this->loginPublisher();

        $this->post(self::STORE, [])->assertSessionHasErrors();

        $this->assertDatabaseCount('books', 0);
    }

    public function test_tc09_hapus_buku_belum_dibeli(): void
    {
        $book = $this->book($this->loginPublisher());

        $this->post(self::DELETE, ['id' => $book->id])->assertRedirect('/book');

        $this->assertNull(Book::find($book->id));
    }
    public function test_tc10_hapus_buku_sudah_dibeli(): void
    {
        $book = $this->book($this->loginPublisher());

        $memberId = \Illuminate\Support\Facades\DB::table('members')->insertGetId([
            'name' => 'Member Uji',
            'email' => uniqid() . '@test.com',
            'password' => bcrypt('password'),
        ]);
        \Illuminate\Support\Facades\DB::table('transaction')->insert([
            'member_id' => $memberId,
            'book_id' => $book->id,
        ]);

        $this->post(self::DELETE, ['id' => $book->id])->assertSessionHasErrors([
            'book' => 'Tidak dapat dihapus, Sudah ada yang membeli',
        ]);

        $this->assertNotNull(Book::find($book->id));
    }

    public function test_tc11_hapus_buku_tidak_ditemukan(): void
    {
        $this->loginPublisher();

        $this->post(self::DELETE, ['id' => 999])->assertNotFound();
    }

    public function test_tc12_form_edit_tampil(): void
    {
        $book = $this->book($this->loginPublisher());

        $this->get(self::EDIT . $book->id)->assertOk()->assertInertia(fn(Assert $page) => $page
            ->component('BookUpdate')
            ->where('book.id', $book->id));
    }

    public function test_tc13_form_edit_buku_tidak_ditemukan(): void
    {
        $this->loginPublisher();

        $this->get(self::EDIT . 999)->assertNotFound();
    }

    public function test_tc14_update_buku_data_valid(): void
    {
        $book = $this->book($this->loginPublisher());

        $this->post(self::EDIT . $book->id, ['title' => 'Judul Baru'])->assertRedirect('/book');

        $this->assertEquals('Judul Baru', $book->fresh()->title);
    }

    public function test_tc15_update_buku_tidak_ditemukan(): void
    {
        $this->loginPublisher();

        $this->post(self::EDIT . 999, ['title' => 'Judul Baru'])->assertNotFound();
    }

    public function test_tc16_edit_buku_publisher_lain_ditolak(): void
    {
        $book = $this->book($this->publisher());
        $this->loginPublisher();

        $this->post(self::EDIT . $book->id, ['title' => 'Diubah'])->assertForbidden();

        $this->assertEquals('Buku Uji', $book->fresh()->title);
    }

    public function test_tc17_hapus_buku_publisher_lain_ditolak(): void
    {
        $book = $this->book($this->publisher());
        $this->loginPublisher();

        $this->post(self::DELETE, ['id' => $book->id])->assertForbidden();

        $this->assertNotNull(Book::find($book->id));
    }

    public function test_tc18_tamu_diarahkan_ke_login(): void
    {
        // SESUAIKAN tujuan redirect jika halaman login publisher berbeda
        $this->get(self::LIST)->assertRedirect();
    }
}
