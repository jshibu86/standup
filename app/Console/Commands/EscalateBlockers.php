<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:escalate-blockers')]
#[Description('Command description')]
class EscalateBlockers extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
    }
}
