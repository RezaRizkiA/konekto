<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Actions\Bookings\ExpirePendingPaymentAppointmentsAction;
use App\Enums\AppointmentStatus;
use App\Http\Resources\Expert\ExpertAppointmentListResource;
use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final readonly class GetExpertAppointmentIndexDataAction
{
    private const PER_PAGE = 10;

    public function __construct(
        private ExpirePendingPaymentAppointmentsAction $expirePendingPayments,
    ) {}

    /**
     * @param array{status?:string|null,search?:string|null,sort?:string|null,date?:string|null,view?:string|null,calendar_view?:string|null,anchor_date?:string|null,page?:int|null} $filters
     *
     * @return array<string, mixed>
     */
    public function handle(User $user, array $filters = []): array
    {
        $this->expirePendingPayments->handle();

        $expert = $user->expert;
        abort_unless($expert !== null, 403);

        $status = $this->normalizeStatus($filters['status'] ?? null);
        $search = trim((string) ($filters['search'] ?? ''));
        $sort = $this->normalizeSort($filters['sort'] ?? null);
        $date = $this->normalizeDate($filters['date'] ?? null);
        $view = $this->normalizeView($filters['view'] ?? null);
        $calendarView = $this->normalizeCalendarView($filters['calendar_view'] ?? null);
        $anchorDate = $this->normalizeDate($filters['anchor_date'] ?? null) ?? now()->toDateString();
        $calendarRange = $this->calendarRange($calendarView, $anchorDate);

        $query = $this->baseQuery($expert->id);
        $this->applySharedFilters($query, $status, $search);

        if ($date !== null) {
            $query->whereDate('appointment_date', $date);
        }

        $activeStatuses = collect([
            AppointmentStatus::PendingExpert,
            AppointmentStatus::Confirmed,
            AppointmentStatus::InProgress,
        ])->map->value->map(fn (string $status): string => "'{$status}'")->implode(',');
        $today = now()->toDateString();

        $this->applySort($query, $sort, $activeStatuses, $today);

        $calendarQuery = $this->baseQuery($expert->id);
        $this->applySharedFilters($calendarQuery, $status, $search);
        $calendarEvents = collect();

        if ($view === 'calendar') {
            $calendarEvents = $calendarQuery
                ->whereBetween('appointment_date', [$calendarRange['start'], $calendarRange['end']])
                ->orderBy('appointment_date')
                ->orderBy('start_time')
                ->get();
        }

        $paginator = $query
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return [
            'bookings' => ExpertAppointmentListResource::collection($paginator->getCollection())->resolve(),
            'calendarEvents' => ExpertAppointmentListResource::collection($calendarEvents)->resolve(),
            'filters' => [
                'status' => $status,
                'search' => $search,
                'sort' => $sort,
                'date' => $date,
                'view' => $view,
                'calendarView' => $calendarView,
                'anchorDate' => $anchorDate,
            ],
            'calendarRange' => $calendarRange,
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

    private function baseQuery(int $expertId): Builder
    {
        return Appointment::query()
            ->forExpert($expertId)
            ->with([
                'user:id,name,avatar',
                'consultationPackage:id,name',
                'transaction' => fn ($query) => $query->select([
                    'transactions.id',
                    'transactions.appointment_id',
                    'transactions.payment_status',
                ]),
            ]);
    }

    private function applySharedFilters(Builder $query, string $status, string $search): void
    {
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search === '') {
            return;
        }

        $query->where(function (Builder $query) use ($search): void {
            $bookingId = $this->bookingIdFromSearch($search);

            if ($bookingId !== null) {
                $query->orWhere('id', $bookingId);
            }

            $query
                ->orWhere('title', 'like', "%{$search}%")
                ->orWhereHas('consultationPackage', fn (Builder $query) => $query
                    ->where('name', 'like', "%{$search}%"))
                ->orWhereHas('user', fn (Builder $query) => $query
                    ->where('name', 'like', "%{$search}%"));
        });
    }

    private function normalizeStatus(?string $status): string
    {
        $allowed = collect($this->statusTabs())->pluck('value')->all();

        return in_array($status, $allowed, true) ? $status : 'all';
    }

    private function normalizeSort(?string $sort): string
    {
        $allowed = [
            'schedule_asc',
            'updated_desc',
            'date_desc',
            'date_asc',
        ];

        return in_array($sort, $allowed, true) ? $sort : 'schedule_asc';
    }

    private function normalizeView(?string $view): string
    {
        $allowed = [
            'card',
            'table',
            'calendar',
        ];

        return in_array($view, $allowed, true) ? $view : 'card';
    }

    private function normalizeCalendarView(?string $view): string
    {
        $allowed = [
            'month',
            'week',
            'day',
        ];

        return in_array($view, $allowed, true) ? $view : 'month';
    }

    private function normalizeDate(?string $date): ?string
    {
        if ($date === null || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches) !== 1) {
            return null;
        }

        if (! checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            return null;
        }

        return $date;
    }

    /**
     * @return array{start:string,end:string}
     */
    private function calendarRange(string $calendarView, string $anchorDate): array
    {
        $anchor = CarbonImmutable::createFromFormat('Y-m-d', $anchorDate);

        if ($calendarView === 'day') {
            return [
                'start' => $anchor->toDateString(),
                'end' => $anchor->toDateString(),
            ];
        }

        if ($calendarView === 'week') {
            return [
                'start' => $anchor->startOfWeek()->toDateString(),
                'end' => $anchor->endOfWeek()->toDateString(),
            ];
        }

        return [
            'start' => $anchor->startOfMonth()->toDateString(),
            'end' => $anchor->endOfMonth()->toDateString(),
        ];
    }

    private function applySort(Builder $query, string $sort, string $activeStatuses, string $today): void
    {
        if ($sort === 'updated_desc') {
            $query->orderByDesc('updated_at');

            return;
        }

        if ($sort === 'date_desc') {
            $query
                ->orderByDesc('appointment_date')
                ->orderByDesc('start_time')
                ->orderByDesc('updated_at');

            return;
        }

        if ($sort === 'date_asc') {
            $query
                ->orderBy('appointment_date')
                ->orderBy('start_time')
                ->orderByDesc('updated_at');

            return;
        }

        $query
            ->orderByRaw("CASE WHEN status IN ({$activeStatuses}) AND appointment_date >= ? THEN 0 ELSE 1 END", [$today])
            ->orderByRaw("CASE WHEN status IN ({$activeStatuses}) AND appointment_date >= ? THEN appointment_date END ASC", [$today])
            ->orderByRaw("CASE WHEN status IN ({$activeStatuses}) AND appointment_date >= ? THEN start_time END ASC", [$today])
            ->orderByDesc('updated_at');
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
            ['value' => AppointmentStatus::PendingExpert->value, 'label' => 'Perlu Respons'],
            ['value' => AppointmentStatus::Confirmed->value, 'label' => 'Terkonfirmasi'],
            ['value' => AppointmentStatus::InProgress->value, 'label' => 'Berlangsung'],
            ['value' => AppointmentStatus::Completed->value, 'label' => 'Selesai'],
            ['value' => AppointmentStatus::Cancelled->value, 'label' => 'Dibatalkan'],
            ['value' => AppointmentStatus::Rejected->value, 'label' => 'Ditolak'],
            ['value' => AppointmentStatus::Expired->value, 'label' => 'Kedaluwarsa'],
        ];
    }
}
