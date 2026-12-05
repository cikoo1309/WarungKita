<?php

use App\Models\User;

it('mengirim header keamanan dasar pada halaman web', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

it('menambahkan HSTS hanya untuk request HTTPS', function () {
    $this->get('https://localhost/login')
        ->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

    $this->get('http://localhost/login')
        ->assertOk()
        ->assertHeaderMissing('Strict-Transport-Security');
});

it('mengalihkan tamu dari route sensitif ke login', function () {
    foreach ([
        route('reports.sales'),
        route('reports.finance'),
        route('expenses.index'),
        route('cash-sessions.index'),
        route('users.index'),
    ] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
});

it('menolak parameter periode laporan yang tidak valid tanpa error server', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('reports.sales', ['from' => 'bukan-tanggal', 'to' => '2026-12-05']))
        ->assertSessionHasErrors('from');

    $this->actingAs($admin)
        ->get(route('reports.finance', ['from' => '2026-12-05']))
        ->assertSessionHasErrors('to');

    $this->actingAs($admin)
        ->get(route('reports.purchases', ['period' => 'unknown']))
        ->assertSessionHasErrors('period');

    $this->actingAs($admin)
        ->get(route('expenses.index', ['from' => '2026-12-05', 'to' => '2026-12-01']))
        ->assertSessionHasErrors('to');
});

it('membatasi export dan aksi admin untuk kasir', function () {
    $cashier = User::factory()->cashier()->create();

    foreach ([
        route('reports.sales.export'),
        route('reports.finance.export'),
        route('expenses.store'),
        route('cash-sessions.store'),
        route('settings.edit'),
        route('activity-logs.index'),
    ] as $url) {
        $method = str_contains($url, '/expenses') || str_contains($url, '/cash-sessions')
            ? 'post'
            : 'get';

        $this->actingAs($cashier)->{$method}($url)->assertForbidden();
    }
});
