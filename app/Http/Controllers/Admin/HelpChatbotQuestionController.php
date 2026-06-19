<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreChatbotHelpQuestionRequest;
use App\Http\Requests\Admin\UpdateChatbotHelpQuestionRequest;
use App\Models\ChatbotHelpQuestion;
use Illuminate\Http\RedirectResponse;

final class HelpChatbotQuestionController extends Controller
{
    public function store(StoreChatbotHelpQuestionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['steps'] = array_values($data['steps'] ?? []);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $data['is_active'] ?? true;
        $data['created_by'] = $request->user()?->id;
        $data['updated_by'] = $request->user()?->id;

        ChatbotHelpQuestion::query()->create($data);

        return back()->with('success', 'Pertanyaan chatbot berhasil dibuat.');
    }

    public function update(UpdateChatbotHelpQuestionRequest $request, ChatbotHelpQuestion $question): RedirectResponse
    {
        $data = $request->validated();
        $data['steps'] = array_values($data['steps'] ?? []);
        $data['sort_order'] = $data['sort_order'] ?? $question->sort_order;

        if (! array_key_exists('is_active', $data)) {
            $data['is_active'] = $question->is_active;
        }

        $data['updated_by'] = $request->user()?->id;

        $question->update($data);

        return back()->with('success', 'Pertanyaan chatbot berhasil diperbarui.');
    }

    public function toggle(ChatbotHelpQuestion $question): RedirectResponse
    {
        $question->update(['is_active' => ! $question->is_active]);

        return back()->with('success', 'Status pertanyaan chatbot berhasil diperbarui.');
    }

    public function destroy(ChatbotHelpQuestion $question): RedirectResponse
    {
        $question->update(['is_active' => false]);

        return back()->with('success', 'Pertanyaan chatbot dinonaktifkan.');
    }
}
