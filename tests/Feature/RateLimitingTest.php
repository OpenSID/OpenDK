<?php

/*
 * File ini bagian dari:
 *
 * OpenDK
 *
 * Aplikasi dan source code ini dirilis berdasarkan lisensi GPL V3
 *
 * Hak Cipta 2017 - 2025 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 *
 * Dengan ini diberikan izin, secara gratis, kepada siapa pun yang mendapatkan salinan
 * dari perangkat lunak ini dan file dokumentasi terkait ("Aplikasi Ini"), untuk diperlakukan
 * tanpa batasan, termasuk hak untuk menggunakan, menyalin, mengubah dan/atau mendistribusikan,
 * asal tunduk pada syarat berikut:
 *
 * Pemberitahuan hak cipta di atas dan pemberitahuan izin ini harus disertakan dalam
 * setiap salinan atau bagian penting Aplikasi Ini. Barang siapa yang menghapus atau menghilangkan
 * pemberitahuan ini melanggar ketentuan lisensi Aplikasi Ini.
 *
 * PERANGKAT LUNAK INI DISEDIAKAN "SEBAGAIMANA ADANYA", TANPA JAMINAN APA PUN, BAIK TERSURAT MAUPUN
 * TERSIRAT. PENULIS ATAU PEMEGANG HAK CIPTA SAMA SEKALI TIDAK BERTANGGUNG JAWAB ATAS KLAIM, KERUSAKAN ATAU
 * KEWAJIBAN APAPUN ATAS PENGGUNAAN ATAU LAINNYA TERKAIT APLIKASI INI.
 *
 * @package    OpenDK
 * @author     Tim Pengembang OpenDesa
 * @copyright  Hak Cipta 2017 - 2025 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license    http://www.gnu.org/licenses/gpl.html    GPL V3
 * @link       https://github.com/OpenSID/opendk
 */

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(DatabaseTransactions::class);

beforeEach(function () {
    auth()->logout();
    Mail::fake();
});

test('login is throttled after too many failed attempts for the same email', function () {
    $user = User::factory()->create([
        'email' => 'login-throttle@example.com',
        'password' => Hash::make('password'),
        'status' => 1,
    ]);

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $response = $this->from(route('login'))->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
    }

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertStatus(429);
});

test('login rate limit keeps separate buckets for different emails on the same ip', function () {
    $throttledUser = User::factory()->create([
        'email' => 'login-throttle-a@example.com',
        'password' => Hash::make('password'),
        'status' => 1,
    ]);

    $otherUser = User::factory()->create([
        'email' => 'login-throttle-b@example.com',
        'password' => Hash::make('password'),
        'status' => 1,
    ]);

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->from(route('login'))->post(route('login'), [
            'email' => $throttledUser->email,
            'password' => 'wrong-password',
        ])->assertRedirect(route('login'));
    }

    $this->post(route('login'), [
        'email' => $throttledUser->email,
        'password' => 'wrong-password',
    ])->assertStatus(429);

    $this->from(route('login'))->post(route('login'), [
        'email' => $otherUser->email,
        'password' => 'wrong-password',
    ])->assertRedirect(route('login'));
});

test('otp request is throttled after too many attempts for the same identifier', function () {
    $user = User::factory()->create([
        'email' => 'otp-throttle@example.com',
        'name' => 'otp-throttle',
        'password' => Hash::make('password'),
        'status' => 1,
        'otp_enabled' => true,
        'otp_verified' => true,
        'otp_channel' => 'email',
    ]);

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $this->post(route('otp.request-login'), [
            'identifier' => $user->email,
        ])->assertRedirect(route('otp.verify-login'));
    }

    $this->post(route('otp.request-login'), [
        'identifier' => $user->email,
    ])->assertStatus(429);
});

test('otp request rate limit keeps separate buckets for different identifiers on the same ip', function () {
    $throttledUser = User::factory()->create([
        'email' => 'otp-throttle-a@example.com',
        'name' => 'otp-throttle-a',
        'password' => Hash::make('password'),
        'status' => 1,
        'otp_enabled' => true,
        'otp_verified' => true,
        'otp_channel' => 'email',
    ]);

    $otherUser = User::factory()->create([
        'email' => 'otp-throttle-b@example.com',
        'name' => 'otp-throttle-b',
        'password' => Hash::make('password'),
        'status' => 1,
        'otp_enabled' => true,
        'otp_verified' => true,
        'otp_channel' => 'email',
    ]);

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $this->post(route('otp.request-login'), [
            'identifier' => $throttledUser->email,
        ])->assertRedirect(route('otp.verify-login'));
    }

    $this->post(route('otp.request-login'), [
        'identifier' => $throttledUser->email,
    ])->assertStatus(429);

    $this->post(route('otp.request-login'), [
        'identifier' => $otherUser->email,
    ])->assertRedirect(route('otp.verify-login'));
});

test('2fa verification is throttled using the pending authentication session', function () {
    $user = User::factory()->create([
        'email' => '2fa-throttle@example.com',
        'password' => Hash::make('password'),
        'status' => 1,
        'two_fa_enabled' => true,
        'otp_verified' => true,
        'otp_channel' => 'email',
    ]);

    app(OtpService::class)->generateAndSave($user, 'email', $user->email, '2fa_login');

    session([
        'two-factor:auth' => [
            'id' => $user->id,
            'email' => $user->email,
        ],
    ]);

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->from(route('2fa.verify-login'))->post(route('2fa.verify-login'), [
            'otp' => '000000',
        ])->assertRedirect();
    }

    $this->post(route('2fa.verify-login'), [
        'otp' => '000000',
    ])->assertStatus(429);
});

test('otp request rate limit cannot be bypassed with spoofed proxy headers', function (string $header) {
    $user = User::factory()->create([
        'email' => 'otp-spoof@example.com',
        'name' => 'otp-spoof',
        'password' => Hash::make('password'),
        'status' => 1,
        'otp_enabled' => true,
        'otp_verified' => true,
        'otp_channel' => 'email',
    ]);

    // Tanpa TRUST_PROXIES, header proxy dari klien tidak boleh dipercaya:
    // mengganti nilainya di setiap request tidak boleh membuat bucket baru.
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $this->withHeader($header, "203.0.113.{$attempt}")
            ->post(route('otp.request-login'), ['identifier' => $user->email])
            ->assertRedirect(route('otp.verify-login'));
    }

    $this->withHeader($header, '203.0.113.99')
        ->post(route('otp.request-login'), ['identifier' => $user->email])
        ->assertStatus(429);
})->with(['X-Forwarded-For', 'X-Real-IP', 'CF-Connecting-IP']);

test('otp request rate limit uses the real client ip behind a trusted proxy', function () {
    // Request di tes berasal dari 127.0.0.1; anggap itu reverse proxy kita.
    config(['security.trusted_proxies' => '127.0.0.1']);

    $user = User::factory()->create([
        'email' => 'otp-proxy@example.com',
        'name' => 'otp-proxy',
        'password' => Hash::make('password'),
        'status' => 1,
        'otp_enabled' => true,
        'otp_verified' => true,
        'otp_channel' => 'email',
    ]);

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $this->withHeader('X-Forwarded-For', '198.51.100.1')
            ->post(route('otp.request-login'), ['identifier' => $user->email])
            ->assertRedirect(route('otp.verify-login'));
    }

    $this->withHeader('X-Forwarded-For', '198.51.100.1')
        ->post(route('otp.request-login'), ['identifier' => $user->email])
        ->assertStatus(429);

    // Klien lain di balik proxy yang sama punya bucket sendiri.
    $this->withHeader('X-Forwarded-For', '198.51.100.2')
        ->post(route('otp.request-login'), ['identifier' => $user->email])
        ->assertRedirect(route('otp.verify-login'));
});

test('trusted proxies wildcard is rejected so forwarded headers stay ignored', function () {
    config(['security.trusted_proxies' => '*']);

    $user = User::factory()->create([
        'email' => 'otp-wildcard@example.com',
        'name' => 'otp-wildcard',
        'password' => Hash::make('password'),
        'status' => 1,
        'otp_enabled' => true,
        'otp_verified' => true,
        'otp_channel' => 'email',
    ]);

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $this->withHeader('X-Forwarded-For', "203.0.113.{$attempt}")
            ->post(route('otp.request-login'), ['identifier' => $user->email])
            ->assertRedirect(route('otp.verify-login'));
    }

    $this->withHeader('X-Forwarded-For', '203.0.113.99')
        ->post(route('otp.request-login'), ['identifier' => $user->email])
        ->assertStatus(429);
});

test('otp request rate limit cannot be bypassed by rotating an unused email field', function () {
    $user = User::factory()->create([
        'email' => 'otp-email-rotate@example.com',
        'name' => 'otp-email-rotate',
        'password' => Hash::make('password'),
        'status' => 1,
        'otp_enabled' => true,
        'otp_verified' => true,
        'otp_channel' => 'email',
    ]);

    // Endpoint ini hanya memakai `identifier`; field `email` yang berganti-ganti
    // tidak boleh membuat bucket baru.
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $this->post(route('otp.request-login'), [
            'identifier' => $user->email,
            'email' => "acak{$attempt}@example.com",
        ])->assertRedirect(route('otp.verify-login'));
    }

    $this->post(route('otp.request-login'), [
        'identifier' => $user->email,
        'email' => 'acak99@example.com',
    ])->assertStatus(429);
});

test('otp resend rate limit uses the pending login session, not the email field', function () {
    $user = User::factory()->create([
        'email' => 'otp-resend-rotate@example.com',
        'name' => 'otp-resend-rotate',
        'password' => Hash::make('password'),
        'status' => 1,
        'otp_enabled' => true,
        'otp_verified' => true,
        'otp_channel' => 'email',
    ]);

    session([
        'otp_login' => [
            'user_id' => $user->id,
            'sent_at' => now()->timestamp,
        ],
    ]);

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $response = $this->post(route('otp.resend'), [
            'purpose' => 'login',
            'email' => "acak{$attempt}@example.com",
        ]);

        expect($response->getStatusCode())->not->toBe(429);
    }

    $this->post(route('otp.resend'), [
        'purpose' => 'login',
        'email' => 'acak99@example.com',
    ])->assertStatus(429);
});

test('2fa verification rate limit cannot be bypassed by rotating an unused email field', function () {
    $user = User::factory()->create([
        'email' => '2fa-email-rotate@example.com',
        'password' => Hash::make('password'),
        'status' => 1,
        'two_fa_enabled' => true,
        'otp_verified' => true,
        'otp_channel' => 'email',
    ]);

    app(OtpService::class)->generateAndSave($user, 'email', $user->email, '2fa_login');

    session([
        'two-factor:auth' => [
            'id' => $user->id,
            'email' => $user->email,
        ],
    ]);

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->from(route('2fa.verify-login'))->post(route('2fa.verify-login'), [
            'otp' => '000000',
            'email' => "acak{$attempt}@example.com",
        ])->assertRedirect();
    }

    $this->post(route('2fa.verify-login'), [
        'otp' => '000000',
        'email' => 'acak99@example.com',
    ])->assertStatus(429);
});

test('otp request shares one bucket whether the account is named by email or by name', function () {
    $user = User::factory()->create([
        'email' => 'otp-name-email@example.com',
        'name' => 'otp-name-email',
        'password' => Hash::make('password'),
        'status' => 1,
        'otp_enabled' => true,
        'otp_verified' => true,
        'otp_channel' => 'email',
    ]);

    foreach ([$user->email, $user->name, $user->email] as $identifier) {
        $this->post(route('otp.request-login'), [
            'identifier' => $identifier,
        ])->assertRedirect(route('otp.verify-login'));
    }

    $this->post(route('otp.request-login'), [
        'identifier' => $user->name,
    ])->assertStatus(429);
});

test('login rate limit keeps plus-addressed emails in their own bucket', function () {
    $plusUser = User::factory()->create([
        'email' => 'login+tag@example.com',
        'password' => Hash::make('password'),
        'status' => 1,
    ]);

    $plainUser = User::factory()->create([
        'email' => 'logintag@example.com',
        'password' => Hash::make('password'),
        'status' => 1,
    ]);

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->from(route('login'))->post(route('login'), [
            'email' => $plusUser->email,
            'password' => 'wrong-password',
        ])->assertRedirect(route('login'));
    }

    $this->post(route('login'), [
        'email' => $plusUser->email,
        'password' => 'wrong-password',
    ])->assertStatus(429);

    $this->from(route('login'))->post(route('login'), [
        'email' => $plainUser->email,
        'password' => 'wrong-password',
    ])->assertRedirect(route('login'));
});

test('trusted proxies catch-all ranges are rejected so forwarded headers stay ignored', function (string $range) {
    config(['security.trusted_proxies' => $range]);

    $user = User::factory()->create([
        'email' => 'otp-catch-all-'.md5($range).'@example.com',
        'name' => 'otp-catch-all-'.md5($range),
        'password' => Hash::make('password'),
        'status' => 1,
        'otp_enabled' => true,
        'otp_verified' => true,
        'otp_channel' => 'email',
    ]);

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $this->withHeader('X-Forwarded-For', "203.0.113.{$attempt}")
            ->post(route('otp.request-login'), ['identifier' => $user->email])
            ->assertRedirect(route('otp.verify-login'));
    }

    $this->withHeader('X-Forwarded-For', '203.0.113.99')
        ->post(route('otp.request-login'), ['identifier' => $user->email])
        ->assertStatus(429);
})->with(['0.0.0.0/0', '::/0']);
