<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CashReceive;
use App\Models\Hotel;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Staff;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class LodgeQueryService
{
    public function getHotel(): ?Hotel
    {
        /** @var Staff|null $user */
        $user = Auth::user();
        if ($user && $user->hotelID !== null) {
            return Hotel::query()->find($user->hotelID);
        }

        return Hotel::query()->first();
    }

    /**
     * Get date window defaults for "today in-house" checks matching legacy logic.
     *
     * @return array{checkindate: string, checkoutdate: string, nowdatetime: string, todaydate: string}
     */
    public function todayWindow(): array
    {
        $now = Carbon::now('Africa/Nairobi');
        $checkindate = $now->toDateString();
        $checkoutdate = $now->copy()->addDay()->toDateString();

        return [
            'todaydate' => $checkindate,
            'checkindate' => $checkindate,
            'checkoutdate' => $checkoutdate,
            'nowdatetime' => $now->format('Y-m-d H:i:s'),
        ];
    }

    private function normalizeTime(?string $time, string $fallback): string
    {
        $t = trim((string) ($time ?: $fallback));
        if (strlen($t) === 5) {
            return $t.':00';
        }

        return $t;
    }

    private function normalizeDateTime(string $value, string $defaultTime): string
    {
        $trimmed = trim($value);
        if (strlen($trimmed) === 10) {
            return $trimmed.' '.$defaultTime;
        }
        if (strlen($trimmed) === 16) {
            return $trimmed.':00';
        }

        return $trimmed;
    }

    /**
     * Query confirmed bookings with Paid or Advance payments overlapping a date window.
     */
    public function getOccupiedBookings(
        ?string $checkindate = null,
        ?string $checkoutdate = null,
        ?string $nowdatetime = null
    ): Collection {
        $isCurrentInhouseQuery = ($checkindate === null && $checkoutdate === null && $nowdatetime === null);
        $hotel = $this->getHotel();

        $query = Booking::query()
            ->with(['guest', 'room.roomType', 'payment'])
            ->where('bookingstatus', 'confirm');

        if ($isCurrentInhouseQuery) {
            $now = Carbon::now('Africa/Nairobi');
            $todayStart = $now->copy()->startOfDay()->format('Y-m-d H:i:s');
            $tomorrowStart = $now->copy()->addDay()->startOfDay()->format('Y-m-d H:i:s');
            $nowHm = $now->format('H:i');
            $inHm = substr((string) ($hotel?->checkintime ?? '11:00'), 0, 5);
            $outHm = substr((string) ($hotel?->checkouttime ?? '10:00'), 0, 5);

            $inCutoff = ($nowHm >= $inHm) ? $tomorrowStart : $todayStart;
            $outCutoff = ($nowHm >= $outHm) ? $tomorrowStart : $todayStart;

            $query->where('checkindate', '<', $inCutoff)
                ->where('checkoutdate', '>=', $outCutoff);
        } else {
            $window = $this->todayWindow();
            $inTime = $this->normalizeTime($hotel?->checkintime, '11:00:00');
            $outTime = $this->normalizeTime($hotel?->checkouttime, '10:00:00');
            $start = $this->normalizeDateTime($checkindate ?? $window['checkindate'], $inTime);
            $end = $this->normalizeDateTime($checkoutdate ?? $window['checkoutdate'], $outTime);

            // Strict interval overlap: a guest checking out at 10:00 does NOT block a new check-in at 10:00.
            $query->where('checkindate', '<', $end)
                ->where('checkoutdate', '>', $start);
        }

        return $query
            ->whereHas('payment', function ($q) {
                $q->whereIn('paymentstatus', ['Paid', 'paid', 'Advance']);
            })
            ->orderByDesc('bookingID')
            ->get();
    }

    /**
     * Query confirmed future bookings with Paid or Advance payments whose check-in time has not yet arrived.
     */
    public function getComingInhouseBookings(): Collection
    {
        $hotel = $this->getHotel();
        $now = Carbon::now('Africa/Nairobi');
        $todayStart = $now->copy()->startOfDay()->format('Y-m-d H:i:s');
        $tomorrowStart = $now->copy()->addDay()->startOfDay()->format('Y-m-d H:i:s');
        $inHm = substr((string) ($hotel?->checkintime ?? '11:00'), 0, 5);
        $inCutoff = ($now->format('H:i') >= $inHm) ? $tomorrowStart : $todayStart;

        return Booking::query()
            ->with(['guest', 'room.roomType', 'payment.advances'])
            ->where('bookingstatus', 'confirm')
            ->where('checkindate', '>=', $inCutoff)
            ->whereHas('payment', function ($q) {
                $q->whereIn('paymentstatus', ['Paid', 'paid', 'Advance']);
            })
            ->orderBy('checkindate')
            ->get();
    }

    /**
     * Return IDs of rooms currently booked in the given window.
     *
     * @return array<int>
     */
    public function getBookedRoomIds(
        ?string $checkindate = null,
        ?string $checkoutdate = null,
        ?string $nowdatetime = null
    ): array {
        return $this->getOccupiedBookings($checkindate, $checkoutdate, $nowdatetime)
            ->pluck('roomID')
            ->unique()
            ->values()
            ->all();
    }

    public function getAvailableRooms(
        ?string $checkindate = null,
        ?string $checkoutdate = null,
        ?string $nowdatetime = null,
        ?int $roomtypeId = null,
        bool $activeOnly = false
    ): Collection {
        $bookedRoomIds = $this->getBookedRoomIds($checkindate, $checkoutdate, $nowdatetime);

        $query = Room::query()
            ->with('roomType')
            ->where('roomnumber', '!=', 'Default');

        if ($activeOnly) {
            $query->where('status', 'Active');
        }

        if ($roomtypeId !== null) {
            $query->where('roomtypeID', $roomtypeId);
        }

        if (! empty($bookedRoomIds)) {
            $query->whereNotIn('roomID', $bookedRoomIds);
        }

        return $query->get()
            ->sortBy(fn (Room $room) => [(float) ($room->roomType?->pricepernight ?? 0), (string) $room->roomnumber])
            ->values();
    }

    public function getBookedRooms(
        ?string $checkindate = null,
        ?string $checkoutdate = null,
        ?string $nowdatetime = null
    ): Collection {
        $bookedRoomIds = $this->getBookedRoomIds($checkindate, $checkoutdate, $nowdatetime);

        if (empty($bookedRoomIds)) {
            return new Collection;
        }

        return Room::query()
            ->with('roomType')
            ->where('roomnumber', '!=', 'Default')
            ->whereIn('roomID', $bookedRoomIds)
            ->get()
            ->sortBy(fn (Room $room) => [(float) ($room->roomType?->pricepernight ?? 0), (string) $room->roomnumber])
            ->values();
    }

    /**
     * Sidebar badge counters shared across all authenticated views.
     *
     * @return array<string, int>
     */
    public function getSidebarCounts(): array
    {
        $pendingBookingsCount = Booking::query()
            ->where('bookingstatus', 'pending')
            ->count();

        $waitingPaymentsCount = Payment::query()
            ->where('paymentstatus', 'Waiting')
            ->whereHas('booking', fn ($q) => $q->where('bookingstatus', 'confirm'))
            ->count();

        $inHouseCount = $this->getOccupiedBookings()->count();
        $comingInhouseCount = $this->getComingInhouseBookings()->count();
        $subscribersCount = Subscription::query()->count();
        $pendingHandoversCount = CashReceive::query()
            ->where('status', 'Pending')
            ->count();

        $notifications = [];

        if ($pendingBookingsCount > 0) {
            $notifications[] = [
                'id' => 'pending_bookings',
                'title' => 'Pending Bookings',
                'count' => $pendingBookingsCount,
                'description' => $pendingBookingsCount === 1
                    ? '1 guest booking is waiting for room confirmation.'
                    : "{$pendingBookingsCount} guest bookings are waiting for room confirmation.",
                'url' => route('bookings.index'),
                'icon' => 'la-calendar-check-o',
                'color' => '#d97706',
                'bg' => 'rgba(217, 119, 6, 0.12)',
            ];
        }

        if ($waitingPaymentsCount > 0) {
            $notifications[] = [
                'id' => 'waiting_payments',
                'title' => 'Waiting Payments',
                'count' => $waitingPaymentsCount,
                'description' => $waitingPaymentsCount === 1
                    ? '1 confirmed booking is waiting for payment collection.'
                    : "{$waitingPaymentsCount} confirmed bookings are waiting for payment collection.",
                'url' => route('payments.confirm'),
                'icon' => 'la-money',
                'color' => '#c81e2b',
                'bg' => 'rgba(200, 30, 43, 0.12)',
            ];
        }

        if ($comingInhouseCount > 0) {
            $notifications[] = [
                'id' => 'coming_inhouse',
                'title' => 'Coming In-House',
                'count' => $comingInhouseCount,
                'description' => $comingInhouseCount === 1
                    ? '1 confirmed & paid guest arrival is scheduled.'
                    : "{$comingInhouseCount} confirmed & paid guest arrivals are scheduled.",
                'url' => route('inhouse.coming'),
                'icon' => 'la-clock-o',
                'color' => '#2563eb',
                'bg' => 'rgba(37, 99, 235, 0.12)',
            ];
        }

        if ($pendingHandoversCount > 0 && Auth::user()?->canAccessReports()) {
            $notifications[] = [
                'id' => 'pending_handovers',
                'title' => 'Pending Daily Handovers',
                'count' => $pendingHandoversCount,
                'description' => $pendingHandoversCount === 1
                    ? '1 staff cash handover is awaiting approval.'
                    : "{$pendingHandoversCount} staff cash handovers are awaiting approval.",
                'url' => route('handovers.index'),
                'icon' => 'la-exchange',
                'color' => '#059669',
                'bg' => 'rgba(5, 150, 105, 0.12)',
            ];
        }

        $notificationBadgeCount = $pendingBookingsCount + $waitingPaymentsCount + (Auth::user()?->canAccessReports() ? $pendingHandoversCount : 0);

        return [
            'countBookingGuest' => $pendingBookingsCount,
            'countWaitingPayments' => $waitingPaymentsCount,
            'countInhouse' => $inHouseCount,
            'countComingInhouse' => $comingInhouseCount,
            'countSubscribers' => $subscribersCount,
            'notifications' => $notifications,
            'notificationBadgeCount' => $notificationBadgeCount,
        ];
    }

    /**
     * Full list of countries for Foreigner selection (matching legacy ajax.php).
     *
     * @return array<int, string>
     */
    public function getForeignCountries(): array
    {
        return [
            'Afghanistan', 'Albania', 'Algeria', 'American Samoa', 'Andorra', 'Angola', 'Anguilla',
            'Antarctica', 'Antigua and Barbuda', 'Argentina', 'Armenia', 'Aruba', 'Australia', 'Austria',
            'Azerbaijan', 'Bahamas', 'Bahrain', 'Bangladesh', 'Barbados', 'Belarus', 'Belgium', 'Belize',
            'Benin', 'Bermuda', 'Bhutan', 'Bolivia', 'Bosnia and Herzegowina', 'Botswana', 'Bouvet Island',
            'Brazil', 'British Indian Ocean Territory', 'Brunei Darussalam', 'Bulgaria', 'Burkina Faso',
            'Burundi', 'Cambodia', 'Cameroon', 'Canada', 'Cape Verde', 'Cayman Islands',
            'Central African Republic', 'Chad', 'Chile', 'China', 'Christmas Island',
            'Cocos (Keeling) Islands', 'Colombia', 'Comoros', 'Congo',
            'Congo, the Democratic Republic of the', 'Cook Islands', 'Costa Rica', 'Cote dIvoire',
            'Croatia (Hrvatska)', 'Cuba', 'Cyprus', 'Czech Republic', 'Denmark', 'Djibouti', 'Dominica',
            'Dominican Republic', 'East Timor', 'Ecuador', 'Egypt', 'El Salvador', 'Equatorial Guinea',
            'Eritrea', 'Estonia', 'Ethiopia', 'Falkland Islands (Malvinas)', 'Faroe Islands', 'Fiji',
            'Finland', 'France', 'France Metropolitan', 'French Guiana', 'French Polynesia',
            'French Southern Territories', 'Gabon', 'Gambia', 'Georgia', 'Germany', 'Ghana', 'Gibraltar',
            'Greece', 'Greenland', 'Grenada', 'Guadeloupe', 'Guam', 'Guatemala', 'Guinea', 'Guinea-Bissau',
            'Guyana', 'Haiti', 'Heard and Mc Donald Islands', 'Holy See (Vatican City State)', 'Honduras',
            'Hong Kong', 'Hungary', 'Iceland', 'India', 'Indonesia', 'Iran (Islamic Republic of)', 'Iraq',
            'Ireland', 'Israel', 'Italy', 'Jamaica', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya', 'Kiribati',
            'Korea, Democratic Peoples Republic of', 'Korea, Republic of', 'Kuwait', 'Kyrgyzstan',
            'Lao, Peoples Democratic Republic', 'Latvia', 'Lebanon', 'Lesotho', 'Liberia',
            'Libyan Arab Jamahiriya', 'Liechtenstein', 'Lithuania', 'Luxembourg', 'Macau',
            'Macedonia, The Former Yugoslav Republic of', 'Madagascar', 'Malawi', 'Malaysia', 'Maldives',
            'Mali', 'Malta', 'Marshall Islands', 'Martinique', 'Mauritania', 'Mauritius', 'Mayotte',
            'Mexico', 'Micronesia, Federated States of', 'Moldova, Republic of', 'Monaco', 'Mongolia',
            'Montserrat', 'Morocco', 'Mozambique', 'Myanmar', 'Namibia', 'Nauru', 'Nepal', 'Netherlands',
            'Netherlands Antilles', 'New Caledonia', 'New Zealand', 'Nicaragua', 'Niger', 'Nigeria', 'Niue',
            'Norfolk Island', 'Northern Mariana Islands', 'Norway', 'Oman', 'Pakistan', 'Palau', 'Panama',
            'Papua New Guinea', 'Paraguay', 'Peru', 'Philippines', 'Pitcairn', 'Poland', 'Portugal',
            'Puerto Rico', 'Qatar', 'Reunion', 'Romania', 'Russian Federation', 'Rwanda',
            'Saint Kitts and Nevis', 'Saint Lucia', 'Saint Vincent and the Grenadines', 'Samoa',
            'San Marino', 'Sao Tome and Principe', 'Saudi Arabia', 'Senegal', 'Seychelles', 'Sierra Leone',
            'Singapore', 'Slovakia (Slovak Republic)', 'Slovenia', 'Solomon Islands', 'Somalia',
            'South Africa', 'South Georgia and the South Sandwich Islands', 'Spain', 'Sri Lanka',
            'St. Helena', 'St. Pierre and Miquelon', 'Sudan', 'Suriname',
            'Svalbard and Jan Mayen Islands', 'Swaziland', 'Sweden', 'Switzerland', 'Syrian Arab Republic',
            'Taiwan, Province of China', 'Tajikistan', 'Thailand', 'Togo', 'Tokelau', 'Tonga',
            'Trinidad and Tobago', 'Tunisia', 'Turkey', 'Turkmenistan', 'Turks and Caicos Islands',
            'Tuvalu', 'Uganda', 'Ukraine', 'United Arab Emirates', 'United Kingdom', 'United States',
            'United States Minor Outlying Islands', 'Uruguay', 'Uzbekistan', 'Vanuatu', 'Venezuela',
            'Vietnam', 'Virgin Islands (British)', 'Virgin Islands (U.S.)', 'Wallis and Futuna Islands',
            'Western Sahara', 'Yemen', 'Yugoslavia', 'Zambia', 'Zimbabwe',
        ];
    }
}
