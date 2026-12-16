<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Publisher;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use DatabaseTransactions;

    // ==========================================
    // 1. HALAMAN LOGIN & REGISTER (INERTIA)
    // ==========================================

    public function test_halaman_login_dapat_ditampilkan(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Login')
        );
    }

    public function test_halaman_register_dapat_ditampilkan(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Register')
        );
    }

    // ==========================================
    // 2. LOGIN ACTION (SUKSES & GAGAL)
    // ==========================================

    public function test_member_dapat_login_dengan_kredensial_valid(): void
    {
        $member = Member::create([
            'name'     => 'Budi Member',
            'email'    => 'member@example.com',
            'address'  => 'Jl. Merdeka No. 1',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email'       => 'member@example.com',
            'password'    => 'password123',
            'isPublisher' => false,
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($member, 'member');
    }

    public function test_publisher_dapat_login_dengan_kredensial_valid(): void
    {
        $publisher = Publisher::create([
            'name'     => 'Gramedia Publisher',
            'email'    => 'publisher@example.com',
            'address'  => 'Jl. Palmerah',
            'phone'    => '08123456789',
            'website'  => 'https://publisher.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email'       => 'publisher@example.com',
            'password'    => 'password123',
            'isPublisher' => true,
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($publisher, 'publisher');
    }

    public function test_password_member_salah_gagal_login(): void
    {
        Member::create([
            'name'     => 'Budi Member',
            'email'    => 'member@example.com',
            'address'  => 'Jl. Merdeka No. 1',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email'       => 'member@example.com',
            'password'    => 'wrong_password',
            'isPublisher' => false,
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'Email atau password salah.',
        ]);
        $this->assertGuest('member');
    }

    public function test_password_publisher_salah_gagal_login(): void
    {
        Publisher::create([
            'name'     => 'Gramedia Publisher',
            'email'    => 'publisher@example.com',
            'address'  => 'Jl. Palmerah',
            'phone'    => '08123456789',
            'website'  => 'https://publisher.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email'       => 'publisher@example.com',
            'password'    => 'wrong_password',
            'isPublisher' => true,
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'Email atau password salah.',
        ]);
        $this->assertGuest('publisher');
    }

    public function test_email_tidak_terdaftar_gagal_login(): void
    {
        $responseMember = $this->from('/login')->post('/login', [
            'email'       => 'tidak_terdaftar_member@example.com',
            'password'    => 'password123',
            'isPublisher' => false,
        ]);

        $responseMember->assertRedirect('/login');
        $responseMember->assertSessionHasErrors([
            'email' => 'Email atau password salah.',
        ]);
        $this->assertGuest('member');

        $responsePublisher = $this->from('/login')->post('/login', [
            'email'       => 'tidak_terdaftar_publisher@example.com',
            'password'    => 'password123',
            'isPublisher' => true,
        ]);

        $responsePublisher->assertRedirect('/login');
        $responsePublisher->assertSessionHasErrors([
            'email' => 'Email atau password salah.',
        ]);
        $this->assertGuest('publisher');
    }

    public function test_member_tidak_dapat_login_sebagai_publisher_dan_sebaliknya(): void
    {
        Member::create([
            'name'     => 'Budi Member',
            'email'    => 'member@example.com',
            'address'  => 'Jl. Merdeka No. 1',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email'       => 'member@example.com',
            'password'    => 'password123',
            'isPublisher' => true,
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'Email atau password salah.',
        ]);
        $this->assertGuest('publisher');
        $this->assertGuest('member');
    }

    // ==========================================
    // 3. REGISTER ACTION (MEMBER & PUBLISHER)
    // ==========================================

    public function test_member_dapat_register(): void
    {
        $response = $this->post('/register', [
            'name'        => 'Siti Member',
            'email'       => 'siti@example.com',
            'address'     => 'Jl. Sudirman No. 10',
            'password'    => 'secret123',
            'isPublisher' => false,
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseHas('members', [
            'email' => 'siti@example.com',
            'name'  => 'Siti Member',
        ]);
        $this->assertAuthenticated('member');
    }

    public function test_publisher_dapat_register(): void
    {
        $response = $this->post('/register', [
            'name'        => 'Erlangga',
            'email'       => 'info@erlangga.co.id',
            'address'     => 'Jl. H. Baping',
            'phone'       => '0218717006',
            'website'     => 'https://erlangga.co.id',
            'password'    => 'secret123',
            'isPublisher' => true,
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseHas('publishers', [
            'email'   => 'info@erlangga.co.id',
            'name'    => 'Erlangga',
            'phone'   => '0218717006',
            'website' => 'https://erlangga.co.id',
        ]);
        $this->assertAuthenticated('publisher');
    }

    // ==========================================
    // 4. LOGOUT (MEMBER & PUBLISHER)
    // ==========================================

    public function test_member_dapat_logout(): void
    {
        $member = Member::create([
            'name'     => 'Budi Member',
            'email'    => 'member@example.com',
            'address'  => 'Jl. Merdeka No. 1',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($member, 'member')
            ->post('/logout', [
                'isPublisher' => false,
            ]);

        $response->assertRedirect('/login');
        $this->assertGuest('member');
    }

    public function test_publisher_dapat_logout(): void
    {
        $publisher = Publisher::create([
            'name'     => 'Gramedia Publisher',
            'email'    => 'publisher@example.com',
            'address'  => 'Jl. Palmerah',
            'phone'    => '08123456789',
            'website'  => 'https://publisher.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($publisher, 'publisher')
            ->post('/logout', [
                'isPublisher' => true,
            ]);

        $response->assertRedirect('/login');
        $this->assertGuest('publisher');
    }
}