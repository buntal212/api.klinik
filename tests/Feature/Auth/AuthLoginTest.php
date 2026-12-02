<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('returns a bearer token when credentials are valid', function () {
    $user = User::factory()->create([
        'username' => 'sa',
        'password' => Hash::make('sasa0102'),
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'username' => 'sa',
        'password' => 'sasa0102',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.username', 'sa')
        ->assertJsonStructure(['access_token']);
});

test('returns 401 when profile endpoint has no bearer token', function () {
    $this->getJson('/api/v1/auth/user')
        ->assertUnauthorized();
});

test('returns the user profile when bearer token is valid', function () {
    $user = User::factory()->create([
        'username' => 'sa',
    ]);
    $token = $user->createToken('test-token')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/auth/user')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.username', 'sa');
});

test('removes the current bearer token when logout succeeds', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/auth/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Sesi berhasil diakhiri.');

    expect($user->tokens()->exists())->toBeFalse();
});
