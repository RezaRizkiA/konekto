<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\AppointmentDeliverable;
use App\Models\AppointmentOutcome;
use App\Models\AppointmentSessionArtifact;
use App\Models\Expert;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AppointmentAuditLogger;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class AppointmentOutcomeAuditTest extends TestCase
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
    public function assigned_expert_can_publish_outcome_for_completed_booking(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment();
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->postJson(route('expert.appointments.outcome.publish', $appointment), [
                'summary' => 'Sesi membahas strategi validasi pasar dan prioritas eksperimen minggu ini.',
                'recommendations' => 'Mulai dari interview pelanggan dan ukur conversion intent.',
                'action_items' => [
                    'Susun daftar 10 calon pelanggan',
                    'Kirim rangkuman hasil interview ke expert',
                ],
                'follow_up_notes' => 'Pertimbangkan sesi follow-up setelah eksperimen pertama.',
            ])
            ->assertOk()
            ->assertJsonPath('outcome.id', fn ($id): bool => is_int($id));

        $this->assertSame(1, AppointmentOutcome::query()->count());
        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $appointment->id,
            'event_type' => AppointmentAuditLogger::OUTCOME_PUBLISHED,
            'actor_role' => 'expert',
        ]);

        $this
            ->actingAs($user)
            ->get(route('user.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.outcome.summary', 'Sesi membahas strategi validasi pasar dan prioritas eksperimen minggu ini.')
                ->where('booking.outcome.actionItems.0', 'Susun daftar 10 calon pelanggan')
                ->where('booking.activityTimeline.0.eventType', AppointmentAuditLogger::OUTCOME_PUBLISHED)
            );
    }

    #[Test]
    public function assigned_expert_can_update_session_artifacts_for_completed_booking(): void
    {
        [$appointment, , $expert] = $this->createPaidAppointment();
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->putJson(route('expert.appointments.session-artifacts.update', $appointment), [
                'expert_notes' => 'User siap melanjutkan validasi dengan interview pelanggan.',
                'recording_url' => 'https://example.test/recordings/session-1',
                'transcript_url' => 'https://example.test/transcripts/session-1',
                'ai_notes_status' => 'ready',
            ])
            ->assertOk()
            ->assertJsonPath('sessionArtifact.id', fn ($id): bool => is_int($id));

        $this->assertSame(1, AppointmentSessionArtifact::query()->count());
        $this->assertDatabaseHas('appointment_session_artifacts', [
            'appointment_id' => $appointment->id,
            'ai_notes_status' => 'ready',
        ]);
        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $appointment->id,
            'event_type' => AppointmentAuditLogger::SESSION_ARTIFACTS_UPDATED,
            'actor_role' => 'expert',
        ]);
    }

    #[Test]
    public function outcome_management_requires_assigned_expert_and_completed_booking(): void
    {
        [$appointment, $user] = $this->createPaidAppointment(status: AppointmentStatus::Confirmed);
        $otherExpert = Expert::factory()->approved()->create();
        $otherExpert->user->assignRole('expert');

        $payload = [
            'summary' => 'Ringkasan konsultasi yang cukup panjang untuk validasi.',
        ];

        $this
            ->actingAs($user)
            ->postJson(route('expert.appointments.outcome.publish', $appointment), $payload)
            ->assertForbidden();

        $this
            ->actingAs($otherExpert->user)
            ->postJson(route('expert.appointments.outcome.publish', $appointment), $payload)
            ->assertForbidden();

        $appointment->expert->user->assignRole('expert');

        $this
            ->actingAs($appointment->expert->user)
            ->postJson(route('expert.appointments.outcome.publish', $appointment), $payload)
            ->assertUnprocessable()
            ->assertSee('Outcome hanya bisa dipublikasikan setelah sesi selesai.');
    }

    #[Test]
    public function expert_can_upload_deliverable_and_user_can_download_it(): void
    {
        Storage::fake('local');
        [$appointment, $user, $expert] = $this->createPaidAppointment();
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->postJson(route('bookings.deliverables.store', $appointment), [
                'file' => UploadedFile::fake()->create('summary.pdf', 128, 'application/pdf'),
            ])
            ->assertCreated()
            ->assertSessionHas('success', 'Deliverable berhasil diupload.')
            ->assertJsonPath('deliverable.name', 'summary.pdf');

        $deliverable = AppointmentDeliverable::query()->firstOrFail();

        Storage::disk('local')->assertExists($deliverable->path);
        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $appointment->id,
            'event_type' => AppointmentAuditLogger::DELIVERABLE_UPLOADED,
            'actor_role' => 'expert',
        ]);

        $this
            ->actingAs($user)
            ->get(route('bookings.deliverables.download', [$appointment, $deliverable]))
            ->assertOk();
    }

    #[Test]
    public function admin_can_manage_deliverables_without_managing_expert_outcome(): void
    {
        Storage::fake('local');
        [$appointment] = $this->createPaidAppointment();
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this
            ->actingAs($admin)
            ->get(route('admin.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.canManageOutcome', false)
                ->where('booking.canManageDeliverables', true)
            );

        $this
            ->actingAs($admin)
            ->postJson(route('bookings.deliverables.store', $appointment), [
                'file' => UploadedFile::fake()->create('admin-summary.pdf', 128, 'application/pdf'),
            ])
            ->assertCreated();

        $deliverable = AppointmentDeliverable::query()->firstOrFail();

        $this
            ->actingAs($admin)
            ->deleteJson(route('bookings.deliverables.destroy', [$appointment, $deliverable]))
            ->assertNoContent()
            ->assertSessionHas('success', 'Deliverable berhasil dihapus.');

        $this->assertDatabaseMissing('appointment_deliverables', [
            'id' => $deliverable->id,
        ]);
    }

    #[Test]
    public function user_can_review_completed_booking_and_activity_records_it(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.review.store', $appointment), [
                'rating' => 5,
                'comment' => 'Sesi sangat membantu dan actionable.',
                'is_anonymous' => false,
            ])
            ->assertOk()
            ->assertJsonPath('review.id', fn ($id): bool => is_int($id));

        $this->assertSame(1, Review::query()->count());
        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $appointment->id,
            'event_type' => AppointmentAuditLogger::REVIEW_SUBMITTED,
            'actor_role' => 'user',
        ]);

        $this
            ->actingAs($user)
            ->get(route('user.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.outcome.review.rating', 5)
                ->where('booking.canSubmitReview', true)
            );
    }

    /**
     * @return array{0: Appointment, 1: User, 2: Expert}
     */
    private function createPaidAppointment(AppointmentStatus $status = AppointmentStatus::Completed): array
    {
        $user = User::factory()->create();
        $user->assignRole('user');
        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'appointment_date' => now()->subDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => $status,
            'completed_at' => $status === AppointmentStatus::Completed ? now()->subHour() : null,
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
}
