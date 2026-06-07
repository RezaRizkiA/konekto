<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Enums\AppointmentStatus;
use App\Http\Resources\Booking\BookingListResource;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final readonly class GetBookingIndexDataAction
{
    private const PER_PAGE = 10;

    public function __construct(
        private ExpirePendingPaymentAppointmentsAction $expirePendingPayments,
    ) {}

    /**
     * @param array{status?:string|null,search?:string|null,page?:int|null} $filters
     *
     * @return array<string, mixed>
     */
    public function handle(User $user, array $filters = []): array
    {
        $this->expirePendingPayments->handle();

        $status = $this->normalizeStatus($filters['status'] ?? null);
        $search = trim((string) ($filters['search'] ?? ''));

        $query = Appointment::query()
            ->forUser($user)
            ->with([
                'expert.user:id,name,avatar',
                'consultationPackage:id,name',
                'transaction' => fn ($query) => $query->select([
                    'transactions.id',
                    'transactions.appointment_id',
                    'transactions.payment_status',
                ]),
            ]);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $bookingId = $this->bookingIdFromSearch($search);

                if ($bookingId !== null) {
                    $query->orWhere('id', $bookingId);
                }

                $query
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('consultationPackage', fn (Builder $query) => $query
                        ->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('expert.user', fn (Builder $query) => $query
                        ->where('name', 'like', "%{$search}%"));
            });
        }

        $activeStatuses = collect([
            AppointmentStatus::PendingPayment,
            AppointmentStatus::PendingExpert,
            AppointmentStatus::Confirmed,
            AppointmentStatus::InProgress,
        ])->map->value->map(fn (string $status): string => "'{$status}'")->implode(',');
        $today = now()->toDateString();

        $paginator = $query
            ->orderByRaw("CASE WHEN status IN ({$activeStatuses}) AND appointment_date >= ? THEN 0 ELSE 1 END", [$today])
            ->orderByRaw("CASE WHEN status IN ({$activeStatuses}) AND appointment_date >= ? THEN appointment_date END ASC", [$today])
            ->orderByRaw("CASE WHEN status IN ({$activeStatuses}) AND appointment_date >= ? THEN start_time END ASC", [$today])
            ->orderByDesc('updated_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return [
            'bookings' => BookingListResource::collection($paginator->getCollection())->resolve(),
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
            'statusTabs' => $this->statusTabs(),
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
                'nextPageUrl' => $paginator->nextPageUrl(),
                'previousPageUrl' => $paginator->previousPageUrl(),
            ],
        ];
    }

    private function normalizeStatus(?string $status): string
    {
        $allowed = collect($this->statusTabs())->pluck('value')->all();

        return in_array($status, $allowed, true) ? $status : 'all';
    }

    private function bookingIdFromSearch(string $search): ?int
    {
        if (preg_match('/(?:BK-?)?0*(\d+)/i', $search, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * @return array<int, array{value:string,label:string}>
     */
    private function statusTabs(): array
    {
        return [
            ['value' => 'all', 'label' => 'Semua'],
            ['value' => AppointmentStatus::PendingPayment->value, 'label' => 'Menunggu Pembayaran'],
            ['value' => AppointmentStatus::PendingExpert->value, 'label' => 'Menunggu Expert'],
            ['value' => AppointmentStatus::Confirmed->value, 'label' => 'Terkonfirmasi'],
            ['value' => AppointmentStatus::Completed->value, 'label' => 'Selesai'],
            ['value' => AppointmentStatus::Cancelled->value, 'label' => 'Dibatalkan'],
            ['value' => AppointmentStatus::Expired->value, 'label' => 'Kedaluwarsa'],
        ];
    }
}
