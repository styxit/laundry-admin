<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class FinishHangingJobs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'jobs:finish {--hours=24 : Active jobs older than $hours will be completed}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Finish hanging active jobs';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $hours = (int) $this->option('hours');

        // Determine cut-off time for which jobs to finish.
        $timelimit = Carbon::now()->subHours($hours);

        $this->info(sprintf(
            'Active jobs created before %s will now be completed.',
            $timelimit->toDateTimeString()
        ));

        dispatch_sync(
            new \App\Jobs\FinishHangingJobs($hours)
        );
    }
}
