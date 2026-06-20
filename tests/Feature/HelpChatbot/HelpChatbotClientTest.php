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
    public function guest_can_fetch_public_active_faq_payload(): void
    {
        $category = ChatbotHelpCategory::query()->create([
            'name' => 'Konsultan',
            'slug' => 'konsultan',
            'sort_order' => 10,
            'is_active' => true,
        ]);

        ChatbotHelpQuestion::query()->create([
            'chatbot_help_category_id' => $category->id,
            'question' => 'Bagaimana cara melihat konsultan?',
            'answer' => 'Buka daftar expert untuk melihat konsultan yang tersedia.',
            'steps' => ['Buka halaman expert', 'Pilih kategori yang sesuai'],
            'cta_label' => 'Lihat expert',
            'cta_route_name' => 'experts.index',
            'sort_order' => 10,
            'is_active' => true,
        ]);

        $this
            ->getJson(route('help-chatbot.index'))
            ->assertOk()
            ->assertJsonPath('categories.0.name', 'Konsultan')
            ->assertJsonPath('categories.0.questions.0.question', 'Bagaimana cara melihat konsultan?');
    }

    #[Test]
    public function authenticated_user_can_fetch_public_active_faq_payload(): void
    {
        $user = $this->user();
        $category = ChatbotHelpCategory::query()->create([
            'name' => 'Akun',
            'slug' => 'akun',
            'sort_order' => 10,
            'is_active' => true,
        ]);

        ChatbotHelpQuestion::query()->create([
            'chatbot_help_category_id' => $category->id,
            'question' => 'Bagaimana cara login?',
            'answer' => 'Gunakan menu login untuk masuk ke akun Anda.',
            'steps' => ['Klik login', 'Isi email dan password'],
            'sort_order' => 10,
            'is_active' => true,
        ]);

        $this
            ->actingAs($user)
            ->getJson(route('help-chatbot.index'))
            ->assertOk()
            ->assertJsonPath('categories.0.name', 'Akun')
            ->assertJsonPath('categories.0.questions.0.question', 'Bagaimana cara login?');
    }

    #[Test]
    public function inactive_category_and_question_do_not_appear(): void
    {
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
            ->getJson(route('help-chatbot.index'))
            ->assertOk()
            ->assertJsonPath('categories.0.name', 'Pemesanan')
            ->assertJsonPath('categories.0.questions.0.question', 'Bagaimana cara memesan?')
            ->assertJsonPath('categories.0.questions.0.cta.routeName', 'experts.index')
            ->assertJsonMissing(['question' => 'Pertanyaan inactive'])
            ->assertJsonMissing(['name' => 'Hidden']);
    }

    #[Test]
    public function public_payload_does_not_expose_admin_metadata(): void
    {
        $admin = $this->admin();
        $category = ChatbotHelpCategory::query()->create([
            'name' => 'Pembayaran',
            'slug' => 'pembayaran',
            'description' => 'Panduan publik pembayaran',
            'sort_order' => 10,
            'is_active' => true,
        ]);

        ChatbotHelpQuestion::query()->create([
            'chatbot_help_category_id' => $category->id,
            'question' => 'Bagaimana cara pembayaran?',
            'answer' => 'Pembayaran dilakukan lewat Midtrans Snap.',
            'steps' => ['Selesaikan pemesanan', 'Ikuti instruksi pembayaran'],
            'sort_order' => 10,
            'is_active' => true,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $response = $this
            ->getJson(route('help-chatbot.index'))
            ->assertOk();

        $categoryPayload = $response->json('categories.0');
        $questionPayload = $response->json('categories.0.questions.0');

        $this->assertArrayNotHasKey('sortOrder', $categoryPayload);
        $this->assertArrayNotHasKey('isActive', $categoryPayload);
        $this->assertArrayNotHasKey('created_by', $questionPayload);
        $this->assertArrayNotHasKey('updated_by', $questionPayload);
        $this->assertArrayNotHasKey('sortOrder', $questionPayload);
        $this->assertArrayNotHasKey('isActive', $questionPayload);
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
