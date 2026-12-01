<?php

use App\Enums\Status;

test('a status may only move forward', function (Status $current, array $allowed) {
    $reachable = array_filter(Status::cases(), fn (Status $next) => $current->canTransitionTo($next));

    expect(array_values($reachable))->toBe($allowed);
})->with([
    'pending' => [Status::PENDING, [Status::QUEUED, Status::PROCESSING, Status::SUCCEEDED, Status::FAILED]],
    'queued' => [Status::QUEUED, [Status::PROCESSING, Status::SUCCEEDED, Status::FAILED]],
    'processing' => [Status::PROCESSING, [Status::SUCCEEDED, Status::FAILED]],
    'succeeded' => [Status::SUCCEEDED, []],
    'failed' => [Status::FAILED, []],
]);
