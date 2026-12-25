<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests to login from home', function () {
    $this->get('/')->assertRedirect(route('login'));
});

it('redirects guests to login from payroll routes', function () {
    $this->get(route('payroll.workers'))->assertRedirect(route('login'));
    $this->get(route('payroll.weeks'))->assertRedirect(route('login'));
});

it('allows authenticated users to visit the work orders page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertOk();
});

it('disables public registration', function () {
    $this->get('/register')->assertNotFound();
});
