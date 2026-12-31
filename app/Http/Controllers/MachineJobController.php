<?php

namespace App\Http\Controllers;

use App\MachineJob;

class MachineJobController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show a machine job.
     *
     * @param  int  $id  The machine job id.
     * @return Response
     */
    public function show($id)
    {
        $job = MachineJob::with('states', 'machine')->findOrFail($id);

        return view(
            'machine_jobs.show',
            [
                'job' => $job,
                // The table of states shows one page at a time.
                'states' => $job->states()->paginate(15),
            ]
        );
    }
}
