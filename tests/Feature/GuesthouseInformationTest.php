<?php

use App\Models\GuesthouseProfile;
use App\Models\GuesthouseDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('guesthouse information stores a logo and links and retains the logo on later edits', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $details = [
        'name' => 'Taaona', 'currency' => 'USD', 'vat_rate' => 15,
        'website' => 'https://example.com', 'privacy_policy' => 'https://example.com/privacy',
        'logo' => UploadedFile::fake()->image('logo.png'),
    ];

    $this->actingAs($user)->post('/guesthouse', $details)->assertRedirect();
    $profile = GuesthouseProfile::where('user_id', $user->id)->firstOrFail()->details;
    Storage::disk('public')->assertExists($profile['logo_path']);
    expect($profile['website'])->toBe('https://example.com')
        ->and($profile['privacy_policy'])->toBe('https://example.com/privacy');

    unset($details['logo']);
    $this->actingAs($user)->post('/guesthouse', $details)->assertRedirect();
    expect(GuesthouseProfile::where('user_id', $user->id)->firstOrFail()->details['logo_path'])->toBe($profile['logo_path']);
});

test('a new receipt retains the saved logo in its guesthouse snapshot', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $this->actingAs($user)->post('/guesthouse', [
        'name' => 'Taaona', 'currency' => 'USD', 'vat_rate' => 0,
        'logo' => UploadedFile::fake()->image('logo.png'),
    ])->assertSessionHasNoErrors();

    $logo = GuesthouseProfile::where('user_id', $user->id)->firstOrFail()->details['logo_path'];
    $this->actingAs($user)->post('/documents', [
        'type' => 'receipt', 'guest_name' => 'Guest', 'status' => 'Paid', 'include_payment_details' => false,
        'items' => [['name' => 'Room', 'quantity' => 1, 'price' => 100]],
    ])->assertSessionHasNoErrors();
    expect(GuesthouseDocument::where('user_id', $user->id)->firstOrFail()->details['profile']['logo_path'])->toBe($logo);
    expect(GuesthouseDocument::where('user_id', $user->id)->firstOrFail()->details['include_payment_details'])->toBeFalse();
});
