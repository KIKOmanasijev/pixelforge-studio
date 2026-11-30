<?php

namespace App\Console\Commands;

use App\Actions\SyncPendingGenerations as SyncPendingGenerationsAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pixelforge:sync-pending')]
#[Description('Poll Pixelforge for unfinished generations whose webhooks have not arrived')]
class SyncPendingGenerations extends Command
{
    public function handle(SyncPendingGenerationsAction $syncPendingGenerations): void
    {
        $this->info("Checked {$syncPendingGenerations->handle()} generations.");
    }
}
