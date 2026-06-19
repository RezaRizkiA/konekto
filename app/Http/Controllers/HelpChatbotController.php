<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\ChatbotHelpCategoryResource;
use App\Models\ChatbotHelpCategory;
use Illuminate\Http\JsonResponse;

final class HelpChatbotController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = ChatbotHelpCategory::query()
            ->active()
            ->whereHas('questions', fn ($query) => $query->active())
            ->with(['questions' => fn ($query) => $query->active()->ordered()])
            ->ordered()
            ->get();

        return response()->json([
            'categories' => ChatbotHelpCategoryResource::collection($categories)->resolve(),
        ]);
    }
}
