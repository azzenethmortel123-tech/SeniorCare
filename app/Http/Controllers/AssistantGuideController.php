<?php

namespace App\Http\Controllers;

use App\Services\AssistantGuide;
use Illuminate\Http\JsonResponse;

/** JSON for the chatbot's guided answers (services, requirements, the senior's own requests). */
class AssistantGuideController extends Controller
{
    public function services(): JsonResponse
    {
        return response()->json(['groups' => AssistantGuide::services()]);
    }

    public function service(string $slug): JsonResponse
    {
        $service = AssistantGuide::service($slug);

        return $service ? response()->json($service) : response()->json(['message' => 'Hindi makita ang service na ito.'], 404);
    }

    public function requests(): JsonResponse
    {
        $seniorId = (int) session('senior_id');
        if (!$seniorId) {
            return response()->json(['login' => true], 401);
        }

        return response()->json(AssistantGuide::requests($seniorId));
    }

    public function request(int $id): JsonResponse
    {
        $seniorId = (int) session('senior_id');
        if (!$seniorId) {
            return response()->json(['login' => true], 401);
        }
        $request = AssistantGuide::request($seniorId, $id);

        return $request ? response()->json($request) : response()->json(['message' => 'Hindi makita ang request na ito.'], 404);
    }
}
