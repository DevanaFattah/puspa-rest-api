<?php

namespace App\Http\Controllers\Owner_Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ResponseFormatter;
use App\Http\Requests\IndexChildRequest;
use App\Http\Resources\AdminResource;
use App\Http\Resources\ChildrenResource;
use App\Http\Resources\TherapistResource;
use App\Services\AdminService;
use App\Services\ChildService;
use App\Services\TherapistService;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    use ResponseFormatter;

    protected $adminService;
    protected $therapistService;
    protected $childService;


    public function __construct(
        AdminService     $adminService,
        TherapistService $therapistService,
        ChildService     $childService,
    )
    {
        $this->adminService = $adminService;
        $this->therapistService = $therapistService;
        $this->childService = $childService;
    }

    public function indexAdmin(): JsonResponse
    {
        $admins = $this->adminService->index();
        $response = AdminResource::collection($admins);

        return $this->successResponse($response, 'Daftar Semua Admin', 200);
    }

    public function indexTherapist(\Illuminate\Http\Request $request): JsonResponse
    {
        $section = $request->input('section') ?? $request->input('therapy_type');
        $therapists = $this->therapistService->index($section);
        $response = TherapistResource::collection($therapists);

        return $this->successResponse($response, 'Daftar Semua Terapis', 200);
    }

    public function therapistOptions(\Illuminate\Http\Request $request): JsonResponse
    {
        $section = $request->input('section') ?? $request->input('therapy_type');
        $therapists = $this->therapistService->index($section);

        $data = $therapists->map(function ($t) {
            return [
                'id' => $t->id,
                'therapist_name' => $t->therapist_name,
                'therapist_section' => $t->therapist_section,
                'status' => $t->user?->is_active ? 'Terverifikasi' : 'Tidak Terverifikasi',
            ];
        })->values();

        return $this->successResponse($data, 'Daftar Opsi Terapis', 200);
    }

    public function indexChild(IndexChildRequest $request): JsonResponse
    {
        $children = $this->childService->getAllChild($request->validated());
        $response = ChildrenResource::collection($children);

        return $this->successResponse($response, 'Daftar Semua Anak', 200);
    }
}
