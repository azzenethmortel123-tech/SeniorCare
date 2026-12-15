<?php

namespace App\Http\Controllers;

use App\Services\AssistantGuide;
use App\Services\AssistantKnowledge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Public chatbot answers and guided service/request data. */
class AssistantGuideController extends Controller
{
    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:500'],
        ]);

        // A signed-in senior gets links to the Senior Portal pages.
        return response()->json(AssistantKnowledge::answer($validated['question'], (bool) session('senior_id')));
    }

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
