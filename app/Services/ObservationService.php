<?php

namespace App\Services;

use App\Actions\Observation\AgreeToAssessmentAction;
use App\Actions\Observation\RescheduleObservationAction;
use App\Actions\Observation\SubmitObservationAction;
use App\Actions\Observation\TherapistOptionsAction;
use App\Models\Observation;
use App\Models\ObservationQuestion;
use App\Traits\ClearsCaches;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ObservationService
{
    use ClearsCaches;

    public const CACHE_TTL = 600;

    public function __construct(
        private SubmitObservationAction $submitObservationAction,
        private RescheduleObservationAction $rescheduleObservationAction,
        private AgreeToAssessmentAction $agreeToAssessmentAction,
        private TherapistOptionsAction $therapistOptionsAction,
    ) {}

    public function getObservations(array $filters = [])
    {
        $status = $filters['status'] ?? 'pending';
        $search = $filters['search'] ?? '';
        $date = $filters['date'] ?? '';

        $user = auth()->user();
        $isStaff = $user && ($user->can('access_admin') || $user->hasRole('owner') || $user->hasRole('manager'));
        $therapistId = null;
        if (!$isStaff && $user && ($user->hasRole('terapis') || $user->hasRole('asesor'))) {
            $therapistId = $user->therapist?->id;
        }

        if (!empty($search) || !empty($date) || !empty($therapistId)) {
            return $this->queryObservations($status, $search, $date, $therapistId);
        }

        $key = "observations_{$status}_all";
        return Cache::remember($key, self::CACHE_TTL, function () use ($status) {
            return $this->queryObservations($status, '', '', null);
        });
    }

    private function queryObservations(string $status, $search, $date, ?string $therapistId = null)
    {
        return Observation::with([
            'child:id,family_id,child_name,child_school,child_gender,child_birth_date',
            'child.family:id',
            'child.family.guardians:id,family_id,guardian_name,guardian_phone,guardian_type',
            'therapist:id,therapist_name'
        ])
            ->where('status', $status)
            ->when(!empty($therapistId), fn($q) => $q->where('therapist_id', $therapistId))
            ->when(!empty($search), fn($q) => $q->whereHas(
                'child',
                fn($c) => $c->where('child_name', 'like', "%{$search}%")
            ))
            ->when(!empty($date), fn($q) => $q->whereDate('scheduled_date', $date))
            ->when($status === 'pending', fn($q) => $q->orderBy('created_at', 'desc'))
            ->when($status === 'completed', fn($q) => $q->orderBy('scheduled_date', 'desc'))
            ->when(!in_array($status, ['pending', 'completed']), fn($q) => $q->orderBy('scheduled_date', 'asc'))
            ->get();
    }

    public function getQuestions(Observation $observation)
    {
        $key = "questions_{$observation->age_category}";

        return Cache::rememberForever($key, function () use ($observation) {
            return ObservationQuestion::where('age_category', $observation->age_category)->get();
        });
    }

    public function submit(Observation $observation, array $data): Observation
    {
        $result = $this->submitObservationAction->execute($observation, $data);
        $this->clearObservationCaches();
        return $result;
    }

    public function reschedule(Observation $observation, array $data): void
    {
        $this->rescheduleObservationAction->execute($observation, $data);
        $this->clearObservationCaches();
    }

    public function agreeToAssessment(Observation $observation, array $data): void
    {
        $this->agreeToAssessmentAction->execute($observation, $data);
        $this->clearObservationCaches();
    }

    public function therapistOptions(Observation $observation): Collection
    {
        return $this->therapistOptionsAction->execute($observation);
    }
}
