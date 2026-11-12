<?php

use App\Models\GuesthouseDocument;
use App\Models\User;

test('an owner can edit an invoice while keeping its original guesthouse and number', function () {
    $user = User::factory()->create();
    $document = GuesthouseDocument::create([
        'user_id' => $user->id, 'type' => 'invoice', 'guest_name' => 'Original', 'total' => 115,
        'details' => ['profile' => ['name' => 'Original guesthouse', 'vat_rate' => 15]],
    ]);
    $this->actingAs($user)->put("/documents/{$document->id}", [
        'type' => 'invoice', 'guest_name' => 'Updated', 'status' => 'Paid',
        'guest_address' => "123 Main Street\nCape Town", 'guest_vat_number' => 'VAT123',
        'include_payment_details' => false,
        'items' => [['name' => 'Room', 'quantity' => 2, 'price' => 200]],
    ])->assertSessionHasNoErrors();

    $document->refresh();
    expect($document->guest_name)->toBe('Updated')
        ->and($document->details['status'])->toBe('Paid')
        ->and($document->details['guest_address'])->toBe("123 Main Street\nCape Town")
        ->and($document->details['guest_vat_number'])->toBe('VAT123')
        ->and($document->details['profile']['name'])->toBe('Original guesthouse')
        ->and($document->total)->toBe('460.00');
});

test('a user cannot edit another users invoice', function () {
    $document = GuesthouseDocument::create([
        'user_id' => User::factory()->create()->id, 'type' => 'invoice', 'guest_name' => 'Guest', 'total' => 0,
        'details' => ['profile' => ['vat_rate' => 0]],
    ]);
    $this->actingAs(User::factory()->create())->put("/documents/{$document->id}", [])->assertNotFound();
});
