<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests to login from home', function () {
    $this->get('/')->assertRedirect(route('login'));
});

it('redirects guests to login from parkers and payroll routes', function () {
    $this->get(route('parkers.store'))->assertRedirect(route('login'));
    $this->get(route('payroll.workers'))->assertRedirect(route('login'));
    $this->get(route('payroll.weeks'))->assertRedirect(route('login'));
    $this->get(route('payroll.pending'))->assertRedirect(route('login'));
});

it('allows authenticated users to visit the dashboard and work orders page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('Resumen general');

    $this->actingAs($user)
        ->get(route('parkers.store'))
        ->assertOk()
        ->assertSee("Parker's Job Store");
});

it('disables public registration', function () {
    $this->get('/register')->assertNotFound();
});
