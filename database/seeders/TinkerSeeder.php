<?php

namespace Database\Seeders;

use App\Models\Observation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

class TinkerSeeder extends Seeder
{
    public function run(): void
    {
        // // Get the wicara therapist
        // $therapistWicara = \App\Models\Therapist::where('therapist_section', 'wicara')->first();
        // if (!$therapistWicara) {
        //     echo "ERROR: No wicara therapist found.\n";
        //     exit(1);
        // }
        // echo "Wicara therapist: " . $therapistWicara->therapist_name . " (" . $therapistWicara->id . ")\n";

        // // Create a second schedule for child 01m5ekjdsppzggkw8vg0s4e2hh in 'wicara'
        // $schedule2 = \App\Models\Schedule::create([
        //     'child_id'       => '01m60jez1jry7jkfx9db04f5aw',
        //     'therapist_id'   => '01m60jevxv4wyxt84dxzkv3740',
        //     'therapy_type'   => 'wicara',
        //     'day_of_week'    => 2,
        //     'start_time'     => '10:00:00',
        //     'end_time'       => '11:00:00',
        //     'total_meetings' => 4,
        //     'period_start'   => now()->startOfWeek()->toDateString(),
        //     'period_end'     => now()->addMonths(1)->toDateString(),
        //     'status'         => 'aktif',
        // ]);

        // // Log::info($schedule2->wasRecentlyCreated);
        // // exit;
        // echo "Schedule created: " . $schedule2->id . "\n";

        // // Create a session for it
        // $session2 = \App\Models\TherapySession::create([
        //     'schedule_id'    => $schedule2->id,
        //     'session_number' => 1,
        //     'session_date'   => now()->toDateString(),
        //     'status'         => 'present',
        // ]);
        // echo "Session created: " . $session2->id . "\n";

        // // Create a SOAP note for this session
        // // $soap = \App\Models\TherapySoap::create([
        // //     'therapy_session_id'  => $session2->id,
        // //     'performed_at'        => now(),
        // //     'therapy_diagnosis'   => 'Speech delay dan artikulasi',
        // //     'interventions'       => 'Oral motor exercise',
        // //     'subjective'          => 'Anak kooperatif',
        // //     'objective'           => 'Mampu meniru 3 fonem',
        // //     'assessment'          => 'Ada kemajuan artikulasi',
        // //     'plan'                => 'Lanjutkan latihan vokal',
        // //     'implementation'      => 'Skidipapap',
        // //     'advanced_assessment' => 'Ayayaa',
        // //     'advanced_plan'       => 'Yeyeye',
        // // ]);
        // // echo "SOAP created: " . $soap->id . "\n";
        // echo "Done! Child 01m5ekjdsppzggkw8vg0s4e2hh now has both okupasi + wicara SOAP notes.\n";

        Observation::create([
            'child_id' => '01m6fz3rafyg1tf122sk2vb4nj',
            'age_category' => 'balita',
            'status' => 'pending',
        ]);
    }
}
