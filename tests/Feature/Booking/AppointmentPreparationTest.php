<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\AppointmentPreparation;
use App\Models\AppointmentPreparationDocument;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class AppointmentPreparationTest extends TestCase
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
    public function booking_owner_can_update_and_submit_preparation(): void
    {
        [$appointment, $user] = $this->createPaidAppointment(description: 'Initial booking brief.');

        $this
            ->actingAs($user)
            ->putJson(route('bookings.preparation.update', $appointment), [
                'brief' => 'Saya butuh validasi strategi peluncuran produk.',
                'goals' => 'Mendapatkan tiga prioritas eksekusi.',
                'context' => 'Produk sudah berjalan dan sedang masuk fase scale.',
                'questions_for_expert' => 'Apa risiko utama yang perlu diprioritaskan?',
                'constraints' => 'Budget terbatas dan timeline empat minggu.',
                'checklist' => [
                    'brief_reviewed' => true,
                    'questions_ready' => true,
                ],
                'submitted' => true,
            ])
            ->assertOk()
            ->assertJsonPath('preparation.submittedAt', fn (?string $value): bool => $value !== null);

        $this->assertDatabaseHas('appointment_preparations', [
            'appointment_id' => $appointment->id,
            'brief' => 'Saya butuh validasi strategi peluncuran produk.',
        ]);

        $this
            ->actingAs($user)
            ->get(route('user.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.preparation.brief', 'Saya butuh validasi strategi peluncuran produk.')
                ->where('booking.preparation.checklist.0.completed', true)
                ->where('booking.canEditPreparation', false)
                ->where('booking.preparationProgress.completed', 7)
            );
    }

    #[Test]
    public function expert_can_read_preparation_but_cannot_edit_it(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment(description: 'Initial booking brief.');
        $expert->user->assignRole('expert');

        $this
            ->actingAs($user)
            ->putJson(route('bookings.preparation.update', $appointment), [
                'brief' => 'Brief visible to assigned expert.',
                'goals' => 'Diskusi strategi.',
            ])
            ->assertOk();

        $this
            ->actingAs($expert->user)
            ->get(route('expert.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.preparation.brief', 'Brief visible to assigned expert.')
                ->where('booking.canEditPreparation', false)
            );

        $this
            ->actingAs($expert->user)
            ->putJson(route('bookings.preparation.update', $appointment), [
                'brief' => 'Expert should not edit this.',
            ])
            ->assertForbidden();
    }

    #[Test]
    public function submitted_preparation_cannot_be_modified_by_owner(): void
    {
        Storage::fake('local');
        [$appointment, $user] = $this->createPaidAppointment(description: 'Initial booking brief.');
        $preparation = AppointmentPreparation::query()->create([
            'appointment_id' => $appointment->id,
            'brief' => 'Submitted brief.',
            'goals' => 'Submitted goals.',
            'context' => 'Submitted context.',
            'questions_for_expert' => 'Submitted questions.',
            'constraints' => 'Submitted constraints.',
            'checklist' => [
                'brief_reviewed' => true,
            ],
            'submitted_at' => now(),
        ]);
        Storage::disk('local')->put('appointment-preparations/submitted-brief.pdf', 'submitted');
        $document = $preparation->documents()->create([
            'appointment_id' => $appointment->id,
            'uploaded_by_user_id' => $user->id,
            'disk' => 'local',
            'path' => 'appointment-preparations/submitted-brief.pdf',
            'original_name' => 'submitted-brief.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 9,
        ]);

        $this
            ->actingAs($user)
            ->putJson(route('bookings.preparation.update', $appointment), [
                'brief' => 'Should not be changed.',
            ])
            ->assertUnprocessable()
            ->assertSee('Preparation yang sudah disubmit tidak bisa diubah.');

        $this
            ->actingAs($user)
            ->postJson(route('bookings.preparation-documents.store', $appointment), [
                'file' => UploadedFile::fake()->create('new-brief.pdf', 64, 'application/pdf'),
            ])
            ->assertUnprocessable()
            ->assertSee('Preparation yang sudah disubmit tidak bisa diubah.');

        $this
            ->actingAs($user)
            ->deleteJson(route('bookings.preparation-documents.destroy', [
                'appointment' => $appointment,
                'document' => $document,
            ]))
            ->assertUnprocessable()
            ->assertSee('Preparation yang sudah disubmit tidak bisa diubah.');

        $this->assertDatabaseHas('appointment_preparations', [
            'appointment_id' => $appointment->id,
            'brief' => 'Submitted brief.',
        ]);
        $this->assertDatabaseHas('appointment_preparation_documents', [
            'id' => $document->id,
        ]);
        Storage::disk('local')->assertExists('appointment-preparations/submitted-brief.pdf');
    }

    #[Test]
    public function rich_text_preparation_is_sanitized_before_it_is_saved_and_rendered(): void
    {
        [$appointment, $user] = $this->createPaidAppointment(description: 'Initial booking brief.');

        $this
            ->actingAs($user)
            ->putJson(route('bookings.preparation.update', $appointment), [
                'brief' => '<h3 style="text-align: center;" onclick="alert(1)">Strategy</h3><script>alert(1)</script><p><strong>Launch</strong> plan</p>',
                'goals' => '<p>Goal <em>valid</em></p>',
                'context' => '<p style="text-align: justify;">Context</p>',
                'questions_for_expert' => '<p>Questions</p>',
                'constraints' => '<p>Constraints</p>',
                'checklist' => [
                    'brief_reviewed' => true,
                ],
            ])
            ->assertOk();

        $preparation = AppointmentPreparation::query()
            ->where('appointment_id', $appointment->id)
            ->firstOrFail();

        $this->assertStringContainsString('<strong>Launch</strong>', $preparation->brief);
        $this->assertStringContainsString('text-align: center;', $preparation->brief);
        $this->assertStringNotContainsString('<script', $preparation->brief);
        $this->assertStringNotContainsString('onclick', $preparation->brief);

        $this
            ->actingAs($user)
            ->get(route('user.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.preparation.brief', $preparation->brief)
            );
    }

    #[Test]
    public function pending_payment_booking_cannot_modify_preparation(): void
    {
        Storage::fake('local');
        [$appointment, $user] = $this->createPendingPaymentAppointment(description: 'Initial booking brief.');
        $preparation = AppointmentPreparation::query()->create([
            'appointment_id' => $appointment->id,
            'brief' => 'Existing brief.',
            'checklist' => [],
        ]);
        Storage::disk('local')->put('appointment-preparations/pending-brief.pdf', 'pending');
        $document = $preparation->documents()->create([
            'appointment_id' => $appointment->id,
            'uploaded_by_user_id' => $user->id,
            'disk' => 'local',
            'path' => 'appointment-preparations/pending-brief.pdf',
            'original_name' => 'pending-brief.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 7,
        ]);

        $this
            ->actingAs($user)
            ->get(route('user.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.status', AppointmentStatus::PendingPayment->value)
                ->where('booking.transaction.paymentStatus', PaymentStatus::Pending->value)
                ->where('booking.canEditPreparation', false)
            );

        $this
            ->actingAs($user)
            ->putJson(route('bookings.preparation.update', $appointment), [
                'brief' => 'Should not be saved.',
            ])
            ->assertForbidden()
            ->assertSee('Preparation tersedia setelah pembayaran berhasil.');

        $this
            ->actingAs($user)
            ->postJson(route('bookings.preparation-documents.store', $appointment), [
                'file' => UploadedFile::fake()->create('new-brief.pdf', 64, 'application/pdf'),
            ])
            ->assertForbidden()
            ->assertSee('Preparation tersedia setelah pembayaran berhasil.');

        $this
            ->actingAs($user)
            ->deleteJson(route('bookings.preparation-documents.destroy', [
                'appointment' => $appointment,
                'document' => $document,
            ]))
            ->assertForbidden()
            ->assertSee('Preparation tersedia setelah pembayaran berhasil.');

        $this->assertDatabaseHas('appointment_preparations', [
            'appointment_id' => $appointment->id,
            'brief' => 'Existing brief.',
        ]);
        $this->assertDatabaseHas('appointment_preparation_documents', [
            'id' => $document->id,
        ]);
        Storage::disk('local')->assertExists('appointment-preparations/pending-brief.pdf');
    }

    #[Test]
    public function owner_can_upload_download_and_delete_preparation_document(): void
    {
        Storage::fake('local');
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.preparation-documents.store', $appointment), [
                'file' => UploadedFile::fake()->create('brief.pdf', 128, 'application/pdf'),
            ])
            ->assertCreated()
            ->assertJsonPath('document.name', 'brief.pdf');

        $document = AppointmentPreparationDocument::query()->firstOrFail();

        Storage::disk('local')->assertExists($document->path);

        $this
            ->actingAs($user)
            ->get(route('bookings.preparation-documents.download', [
                'appointment' => $appointment,
                'document' => $document,
            ]))
            ->assertOk();

        $this
            ->actingAs($user)
            ->deleteJson(route('bookings.preparation-documents.destroy', [
                'appointment' => $appointment,
                'document' => $document,
            ]))
            ->assertNoContent();

        Storage::disk('local')->assertMissing($document->path);
        $this->assertDatabaseMissing('appointment_preparation_documents', [
            'id' => $document->id,
        ]);
    }

    #[Test]
    public function preparation_document_upload_validates_type_and_count(): void
    {
        Storage::fake('local');
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.preparation-documents.store', $appointment), [
                'file' => UploadedFile::fake()->create('script.exe', 32, 'application/octet-stream'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        for ($index = 1; $index <= 5; $index++) {
            $this
                ->actingAs($user)
                ->postJson(route('bookings.preparation-documents.store', $appointment), [
                    'file' => UploadedFile::fake()->create("brief-{$index}.pdf", 64, 'application/pdf'),
                ])
                ->assertCreated();
        }

        $this
            ->actingAs($user)
            ->postJson(route('bookings.preparation-documents.store', $appointment), [
                'file' => UploadedFile::fake()->create('extra.pdf', 64, 'application/pdf'),
            ])
            ->assertUnprocessable()
            ->assertSee('Maksimal 5 dokumen preparation untuk satu booking.');
    }

    /**
     * @return array{0: Appointment, 1: User, 2: Expert}
     */
    private function createPaidAppointment(?string $description = null): array
    {
        $user = User::factory()->create();
        $user->assignRole('user');
        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'description' => $description,
            'appointment_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingExpert,
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        Transaction::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'amount' => 504440,
            'platform_fee_percentage' => 0,
            'platform_fee_amount' => 0,
            'payment_gateway_fee' => 4440,
            'expert_earning' => 500000,
            'currency' => 'IDR',
            'payment_status' => PaymentStatus::Paid,
        ]);

        return [$appointment, $user, $expert];
    }

    /**
     * @return array{0: Appointment, 1: User, 2: Expert}
     */
    private function createPendingPaymentAppointment(?string $description = null): array
    {
        $user = User::factory()->create();
        $user->assignRole('user');
        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'description' => $description,
            'appointment_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingPayment,
            'payment_expires_at' => now()->addMinutes(15),
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        Transaction::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'amount' => 504440,
            'platform_fee_percentage' => 0,
            'platform_fee_amount' => 0,
            'payment_gateway_fee' => 4440,
            'expert_earning' => 500000,
            'currency' => 'IDR',
            'payment_status' => PaymentStatus::Pending,
            'expires_at' => now()->addMinutes(15),
        ]);

        return [$appointment, $user, $expert];
    }
}
