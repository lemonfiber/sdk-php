<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Scripts\GeneratedSource;
use Lemonfiber\Sdk\Scripts\GoingAway;
use Lemonfiber\Sdk\Scripts\References;
use Lemonfiber\Sdk\Scripts\ShapePlan;

it('names each field the contract marks as going away, with what the contract says of it', function (): void {
    $lines = (new GoingAway())->lines([
        'Invitation' => ['properties' => [
            'decline' => ['type' => 'string', 'deprecated' => true, 'description' => "Where they can decline it.\n\nThe page behind `link` replaces it. */"],
            'link' => ['type' => 'string', 'description' => 'The personal link.'],
            'hours' => ['type' => 'integer', 'deprecated' => false],
        ]],
        'Linked' => ['enum' => ['made']],
        'Policy' => ['properties' => ['asking' => ['deprecated' => true]]],
    ]);

    expect($lines)->toBe(
        " * `decline` of `Invitation` is going away. Where they can decline it. The page behind `link` replaces it. * /\n"
        . " * `asking` of `Policy` is going away.\n"
        . " *\n",
    );
});

it('says nothing where no field is going away', function (): void {
    expect((new GoingAway())->lines(['Invitation' => ['properties' => ['link' => ['type' => 'string'], 'odd' => true]]]))->toBe('');
});

it('is written above the shapes of the class naming them, for a kind and for the shapes kinds share', function (): void {
    $going = ['type' => 'object', 'properties' => ['decline' => ['type' => 'string', 'deprecated' => true, 'description' => 'Replaced by `link`.']]];
    $kind = ['$defs' => ['Invitation' => $going], 'properties' => ['data' => ['$ref' => '#/$defs/Invitation']]];

    $own = (new GeneratedSource('', 1, new ShapePlan(['InvitationEnvelope' => $kind], [])))->envelopeClass('invitation', 'Invitation', $kind);
    $shared = (new GeneratedSource('', 1, new ShapePlan(['InvitationEnvelope' => $kind, 'OfferEnvelope' => $kind], [])))->shapesClass();

    expect($own)->toContain(" *\n * `decline` of `Invitation` is going away. Replaced by `link`.\n *\n * @phpstan-type Invitation array{decline?: string}\n")
        ->and($shared)->toContain(" *\n * `decline` of `Invitation` is going away. Replaced by `link`.\n *\n * @phpstan-type Invitation array{decline?: string}\n");
});

it('constrains nothing beside a reference', function (): void {
    expect((new References())->besideAReference(['$ref' => '#/$defs/Linked', 'deprecated' => true], ''))->toBe([]);
});
