<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\ExpertStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\AppointmentRescheduleRequest;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Payments\PlatformFeeCalculator;
use App\Support\AppointmentAuditLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class CreateBookingAction
{
    private const PAYMENT_GATEWAY_FEE_BASE = 4000.0;

    private const PAYMENT_GATEWAY_FEE_VAT_RATE = 11.0;

    public function __construct(
        private PlatformFeeCalculator $platformFeeCalculator,
    ) {}

    /**
     * @param array{
     *     consultation_package_id:int,
     *     skill_id:int,
     *     date:string,
     *     start_time:string,
     *     description?:string|null,
     *     pre_consultation_answers?:array|null
     * } $data
     */
    public function handle(User $user, Expert $expert, array $data): Appointment
    {
        return DB::transaction(function () use ($user, $expert, $data): Appointment {
            $lockedExpert = Expert::query()
                ->whereKey($expert->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedExpert->status === ExpertStatus::Approved, 404);

            $lockedExpert->loadMissing(['user:id,name', 'skills:id,sub_category_id']);

            // Validate that the skill belongs to the expert
            $selectedSkillId = $data['skill_id'] ?? $lockedExpert->skills->first()?->id;
            $selectedSkill = null;
            if ($selectedSkillId) {
                $selectedSkill = $lockedExpert->skills->firstWhere('id', (int) $selectedSkillId);
                if ($selectedSkill === null) {
                    throw ValidationException::withMessages([
                        'skill_id' => 'Keahlian/Topik yang dipilih tidak valid untuk expert ini.',
                    ]);
                }
            }

            $package = ConsultationPackage::query()
                ->where('id', $data['consultation_package_id'])
                ->where('expert_id', $lockedExpert->id)
                ->where('is_active', true)
                ->firstOrFail();

            if ($selectedSkill !== null && (int) $package->subcategory_id !== (int) $selectedSkill->sub_category_id) {
                throw ValidationException::withMessages([
                    'consultation_package_id' => 'Paket konsultasi tidak sesuai dengan topik yang dipilih.',
                ]);
            }

            $appointmentDate = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();
            $startTime = Carbon::createFromFormat('H:i', $data['start_time']);
            $durationMinutes = (int) ($package->duration_minutes ?? 60);
            $endTime = $startTime->copy()->addMinutes($durationMinutes);
            $paymentExpiresAt = now()->addMinutes((int) config('services.midtrans.payment_expiry_minutes', 15));

            $this->ensureStartsInFuture($appointmentDate, $startTime);
            $this->ensureWithinAvailability($lockedExpert, $appointmentDate, $startTime, $endTime);
            $this->ensureNoScheduleConflict($lockedExpert, $appointmentDate, $startTime, $endTime);

            $appointment = Appointment::create([
                'user_id' => $user->id,
                'expert_id' => $lockedExpert->id,
                'skill_id' => $selectedSkillId,
                'consultation_package_id' => $package->id,
                'package_snapshot' => [
                    'id' => $package->id,
                    'name' => $package->name,
                    'tier' => $package->tier->value,
                    'price' => $package->price,
                    'duration_minutes' => $package->duration_minutes,
                    'features' => $package->features,
                    'revisions_count' => $package->revisions_count ?? 0,
                    'deliverables' => $package->deliverables,
                    'follow_up_days' => $package->follow_up_days ?? 0,
                ],
                'type' => AppointmentType::Consultation,
                'title' => $package->name,
                'description' => $data['description'] ?? null,
                'appointment_date' => $appointmentDate->toDateString(),
                'start_time' => $startTime->format('H:i'),
                'end_time' => $endTime->format('H:i'),
                'duration_minutes' => $durationMinutes,
                'status' => AppointmentStatus::PendingPayment,
                'payment_expires_at' => $paymentExpiresAt,
                'notes' => "Paket: {$package->name}",
                'price' => $package->price,
                'currency' => 'IDR',
                'pre_consultation_answers' => $data['pre_consultation_answers'] ?? null,
            ]);

            $price = (float) $package->price;
            $platformFeeBreakdown = $this->platformFeeCalculator->breakdown($price);
            $platformFee = $platformFeeBreakdown['amount'];
            $paymentGatewayFeeVat = self::PAYMENT_GATEWAY_FEE_BASE * (self::PAYMENT_GATEWAY_FEE_VAT_RATE / 100);
            $paymentGatewayFee = self::PAYMENT_GATEWAY_FEE_BASE + $paymentGatewayFeeVat;

            Transaction::create([
                'appointment_id' => $appointment->id,
                'user_id' => $user->id,
                'expert_id' => $lockedExpert->id,
                'amount' => $price + $platformFee + $paymentGatewayFee,
                'platform_fee_percentage' => $platformFeeBreakdown['percentage'],
                'platform_fee_amount' => $platformFee,
                'payment_gateway_fee' => $paymentGatewayFee,
                'expert_earning' => $price,
                'currency' => 'IDR',
                'payment_status' => PaymentStatus::Pending,
                'expires_at' => $paymentExpiresAt,
                'metadata' => [
                    'payment_gateway_fee_base' => self::PAYMENT_GATEWAY_FEE_BASE,
                    'payment_gateway_fee_vat' => $paymentGatewayFeeVat,
                    'payment_gateway_fee_vat_rate' => self::PAYMENT_GATEWAY_FEE_VAT_RATE,
                ],
            ]);

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::BOOKING_CREATED,
                actor: $user,
                actorRole: 'user',
                metadata: [
                    'package' => $package->name,
                    'expert' => $lockedExpert->user?->name,
                    'price' => $package->price,
                ],
            );

            return $appointment;
        }, 3);
    }

    private function ensureStartsInFuture(Carbon $date, Carbon $startTime): void
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $appointmentStartsAt = Carbon::createFromFormat(
            'Y-m-d H:i',
            $date->toDateString().' '.$startTime->format('H:i'),
            $timezone,
        );

        if ($appointmentStartsAt->lessThanOrEqualTo(now($timezone))) {
            throw ValidationException::withMessages([
                'start_time' => 'Waktu booking harus lebih besar dari waktu saat ini.',
            ]);
        }
    }

    private function ensureWithinAvailability(Expert $expert, Carbon $date, Carbon $startTime, Carbon $endTime): void
    {
        $availability = $expert->availabilities()
            ->where('day_of_week', $date->dayOfWeek)
            ->where('is_available', true)
            ->get(['start_time', 'end_time'])
            ->first(function ($availability) use ($startTime, $endTime): bool {
                $availableStart = Carbon::parse($availability->start_time);
                $availableEnd = Carbon::parse($availability->end_time);

                return $startTime->gte($availableStart) && $endTime->lte($availableEnd);
            });

        if ($availability === null) {
            throw ValidationException::withMessages([
                'start_time' => 'Jadwal yang dipilih tidak tersedia untuk expert ini.',
            ]);
        }
    }

    private function ensureNoScheduleConflict(Expert $expert, Carbon $date, Carbon $startTime, Carbon $endTime): void
    {
        $hasConflict = Appointment::query()
            ->where('expert_id', $expert->id)
            ->whereDate('appointment_date', $date->toDateString())
            ->where(function ($query): void {
                $query
                    ->whereIn('status', [
                        AppointmentStatus::PendingExpert,
                        AppointmentStatus::Confirmed,
                        AppointmentStatus::InProgress,
                    ])
                    ->orWhere(function ($query): void {
                        $query
                            ->where('status', AppointmentStatus::PendingPayment)
                            ->where('payment_expires_at', '>', now());
                    });
            })
            ->where(function ($query) use ($startTime, $endTime): void {
                $query
                    ->where('start_time', '<', $endTime->format('H:i'))
                    ->where('end_time', '>', $startTime->format('H:i'));
            })
            ->exists();

        if ($hasConflict) {
            throw ValidationException::withMessages([
                'start_time' => 'Slot waktu ini sudah dibooking. Silakan pilih waktu lain.',
            ]);
        }

        $hasHeldRescheduleSlot = AppointmentRescheduleRequest::query()
            ->whereIn('status', ['pending_expert', 'pending_user'])
            ->whereDate('requested_appointment_date', $date->toDateString())
            ->where('requested_start_time', '<', $endTime->format('H:i'))
            ->where('requested_end_time', '>', $startTime->format('H:i'))
            ->whereHas('appointment', fn ($query) => $query->where('expert_id', $expert->id))
            ->exists();

        if ($hasHeldRescheduleSlot) {
            throw ValidationException::withMessages([
                'start_time' => 'Slot waktu ini sedang di-hold untuk reschedule. Silakan pilih waktu lain.',
            ]);
        }
    }
}
