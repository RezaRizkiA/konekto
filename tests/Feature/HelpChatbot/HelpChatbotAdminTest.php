<?php

namespace Tests\Feature\HelpChatbot;

use App\Models\ChatbotHelpCategory;
use App\Models\ChatbotHelpQuestion;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class HelpChatbotAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        Config::set('scout.driver', 'null');
    }

    #[Test]
    public function admin_can_create_category_and_question(): void
    {
        $admin = $this->admin();

        $this
            ->actingAs($admin)
            ->post(route('admin.help-chatbot.categories.store'), [
                'name' => 'Pembayaran',
                'slug' => 'pembayaran',
                'description' => 'Panduan pembayaran',
                'sort_order' => 10,
                'is_active' => true,
            ])
            ->assertRedirect();

        $category = ChatbotHelpCategory::query()->where('slug', 'pembayaran')->firstOrFail();

        $this
            ->actingAs($admin)
            ->post(route('admin.help-chatbot.questions.store'), [
                'chatbot_help_category_id' => $category->id,
                'question' => 'Bagaimana cara bayar?',
                'answer' => 'Gunakan Midtrans Snap.',
                'steps' => ['Buka booking', 'Lanjutkan pembayaran'],
                'cta_label' => 'Lihat booking',
                'cta_route_name' => 'user.appointments.index',
                'sort_order' => 10,
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('chatbot_help_questions', [
            'chatbot_help_category_id' => $category->id,
            'question' => 'Bagaimana cara bayar?',
            'cta_route_name' => 'user.appointments.index',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
            'is_active' => true,
        ]);
    }

    #[Test]
    public function admin_cta_must_use_allowlisted_internal_route_without_params(): void
    {
        $category = ChatbotHelpCategory::query()->create([
            'name' => 'Pemesanan',
            'slug' => 'pemesanan',
        ]);

        $payload = [
            'chatbot_help_category_id' => $category->id,
            'question' => 'Buka checkout?',
            'answer' => 'Route dengan parameter tidak masuk MVP.',
            'steps' => ['Buka booking'],
            'cta_label' => 'Checkout',
            'cta_route_name' => 'bookings.checkout',
            'sort_order' => 10,
            'is_active' => true,
        ];

        $this
            ->actingAs($this->admin())
            ->post(route('admin.help-chatbot.questions.store'), $payload)
            ->assertSessionHasErrors('cta_route_name');

        $this
            ->actingAs($this->admin())
            ->post(route('admin.help-chatbot.questions.store'), $payload + [
                'cta_route_params' => ['appointment' => 1],
            ])
            ->assertSessionHasErrors(['cta_route_name', 'cta_route_params']);

        $this
            ->actingAs($this->admin())
            ->post(route('admin.help-chatbot.questions.store'), [
                ...$payload,
                'cta_label' => 'Buka URL',
                'cta_route_name' => 'https://example.com/help',
            ])
            ->assertSessionHasErrors('cta_route_name');

        $this
            ->actingAs($this->admin())
            ->post(route('admin.help-chatbot.questions.store'), [
                ...$payload,
                'cta_route_name' => 'experts.index',
                'cta_url' => 'https://example.com/help',
            ])
            ->assertSessionHasErrors('cta_url');
    }

    #[Test]
    public function delete_routes_only_mark_content_inactive(): void
    {
        $category = ChatbotHelpCategory::query()->create([
            'name' => 'Sesi',
            'slug' => 'sesi',
            'is_active' => true,
        ]);

        $question = ChatbotHelpQuestion::query()->create([
            'chatbot_help_category_id' => $category->id,
            'question' => 'Di mana link sesi?',
            'answer' => 'Buka booking.',
            'is_active' => true,
        ]);

        $this
            ->actingAs($this->admin())
            ->delete(route('admin.help-chatbot.questions.destroy', $question))
            ->assertRedirect();

        $this
            ->actingAs($this->admin())
            ->delete(route('admin.help-chatbot.categories.destroy', $category))
            ->assertRedirect();

        $this->assertDatabaseHas('chatbot_help_questions', [
            'id' => $question->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('chatbot_help_categories', [
            'id' => $category->id,
            'is_active' => false,
        ]);
    }

    #[Test]
    public function non_admin_cannot_manage_help_chatbot_content(): void
    {
        $user = User::factory()->create();
        $user->assignRole('user');

        $this
            ->actingAs($user)
            ->post(route('admin.help-chatbot.categories.store'), [
                'name' => 'Akun',
            ])
            ->assertForbidden();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }
}
