<?php

namespace Tests\Feature\HelpChatbot;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\ChatbotHelpCategory;
use App\Models\ChatbotHelpQuestion;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class HelpChatbotClientTest extends TestCase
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
    public function guest_cannot_access_client_help_chatbot(): void
    {
        $this
            ->get(route('help-chatbot.index'))
            ->assertRedirect(route('login'));
    }

    #[Test]
    public function user_can_fetch_only_active_help_content(): void
    {
        $user = $this->user();

        $activeCategory = ChatbotHelpCategory::query()->create([
            'name' => 'Pemesanan',
            'slug' => 'pemesanan',
            'sort_order' => 10,
            'is_active' => true,
        ]);

        $inactiveCategory = ChatbotHelpCategory::query()->create([
            'name' => 'Hidden',
            'slug' => 'hidden',
            'sort_order' => 20,
            'is_active' => false,
        ]);

        ChatbotHelpQuestion::query()->create([
            'chatbot_help_category_id' => $activeCategory->id,
            'question' => 'Bagaimana cara memesan?',
            'answer' => 'Pilih expert lalu lanjutkan booking.',
            'steps' => ['Buka expert', 'Pilih jadwal'],
            'cta_label' => 'Lihat expert',
            'cta_route_name' => 'experts.index',
            'sort_order' => 10,
            'is_active' => true,
        ]);

        ChatbotHelpQuestion::query()->create([
            'chatbot_help_category_id' => $activeCategory->id,
            'question' => 'Pertanyaan inactive',
            'answer' => 'Tidak boleh tampil.',
            'sort_order' => 20,
            'is_active' => false,
        ]);

        ChatbotHelpQuestion::query()->create([
            'chatbot_help_category_id' => $inactiveCategory->id,
            'question' => 'Kategori inactive',
            'answer' => 'Tidak boleh tampil.',
            'sort_order' => 10,
            'is_active' => true,
        ]);

        $this
            ->actingAs($user)
            ->getJson(route('help-chatbot.index'))
            ->assertOk()
            ->assertJsonPath('categories.0.name', 'Pemesanan')
            ->assertJsonPath('categories.0.questions.0.question', 'Bagaimana cara memesan?')
            ->assertJsonPath('categories.0.questions.0.cta.routeName', 'experts.index')
            ->assertJsonMissing(['question' => 'Pertanyaan inactive'])
            ->assertJsonMissing(['name' => 'Hidden']);
    }

    #[Test]
    public function non_user_roles_cannot_access_client_help_chatbot(): void
    {
        $admin = $this->admin();
        $expertUser = User::factory()->create();
        $expertUser->assignRole('expert');

        $this
            ->actingAs($admin)
            ->getJson(route('help-chatbot.index'))
            ->assertForbidden();

        $this
            ->actingAs($expertUser)
            ->getJson(route('help-chatbot.index'))
            ->assertForbidden();
    }

    #[Test]
    public function endpoint_does_not_read_or_mutate_booking_payment_state(): void
    {
        $user = $this->user();
        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Konsultasi',
            'appointment_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingPayment,
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        $transaction = Transaction::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'amount' => 500000,
            'platform_fee_percentage' => 0,
            'platform_fee_amount' => 0,
            'payment_gateway_fee' => 0,
            'expert_earning' => 500000,
            'currency' => 'IDR',
            'payment_status' => PaymentStatus::Pending,
        ]);

        $this
            ->actingAs($user)
            ->getJson(route('help-chatbot.index'))
            ->assertOk();

        $this->assertSame(AppointmentStatus::PendingPayment, $appointment->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $transaction->fresh()->payment_status);
    }

    private function user(): User
    {
        $user = User::factory()->create();
        $user->assignRole('user');

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }
}
