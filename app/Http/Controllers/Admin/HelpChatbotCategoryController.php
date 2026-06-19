<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreChatbotHelpCategoryRequest;
use App\Http\Requests\Admin\UpdateChatbotHelpCategoryRequest;
use App\Models\ChatbotHelpCategory;
use App\Models\ChatbotHelpQuestion;
use App\Support\ChatbotHelpCta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class HelpChatbotCategoryController extends Controller
{
    public function index(): Response
    {
        $categories = ChatbotHelpCategory::query()
            ->with(['questions' => fn ($query) => $query->ordered()])
            ->ordered()
            ->get()
            ->map(fn (ChatbotHelpCategory $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'sortOrder' => $category->sort_order,
                'isActive' => $category->is_active,
                'questions' => $category->questions->map(fn (ChatbotHelpQuestion $question): array => [
                    'id' => $question->id,
                    'categoryId' => $question->chatbot_help_category_id,
                    'question' => $question->question,
                    'answer' => $question->answer,
                    'steps' => $question->steps ?? [],
                    'ctaLabel' => $question->cta_label,
                    'ctaRouteName' => $question->cta_route_name,
                    'sortOrder' => $question->sort_order,
                    'isActive' => $question->is_active,
                ])->values(),
            ])->values();

        return Inertia::render('Admin/HelpChatbot/Index', [
            'categories' => $categories,
            'allowedCtaRoutes' => ChatbotHelpCta::allowedRoutes(),
        ]);
    }

    public function store(StoreChatbotHelpCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $data['is_active'] ?? true;

        ChatbotHelpCategory::query()->create($data);

        return back()->with('success', 'Kategori chatbot berhasil dibuat.');
    }

    public function update(UpdateChatbotHelpCategoryRequest $request, ChatbotHelpCategory $category): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);
        $data['sort_order'] = $data['sort_order'] ?? $category->sort_order;

        if (! array_key_exists('is_active', $data)) {
            $data['is_active'] = $category->is_active;
        }

        $category->update($data);

        return back()->with('success', 'Kategori chatbot berhasil diperbarui.');
    }

    public function toggle(ChatbotHelpCategory $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', 'Status kategori chatbot berhasil diperbarui.');
    }

    public function destroy(ChatbotHelpCategory $category): RedirectResponse
    {
        $category->update(['is_active' => false]);

        return back()->with('success', 'Kategori chatbot dinonaktifkan.');
    }
}
