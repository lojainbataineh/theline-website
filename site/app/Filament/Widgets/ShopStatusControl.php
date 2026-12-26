<?php

namespace App\Filament\Widgets;

use App\Enums\ShopState;
use App\Models\ShopStatusChange;
use App\Models\User;
use App\Shop\ShopStatus;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Dashboard, for the owner and staff: the shop status (open, busy, paused) with the time left, the buttons to change
 * it, and the recent changes with who made them. It refreshes every few seconds, like the live orders screen.
 */
class ShopStatusControl extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.shop-status-control';

    public bool $busyOpen = false;

    public int $busyExtra = 20;

    public string $busyFor = '60';

    public function setOpen(): void
    {
        ShopStatus::change(ShopState::Open, $this->staff(), 'admin');
        $this->busyOpen = false;
    }

    public function pause(): void
    {
        ShopStatus::change(ShopState::Paused, $this->staff(), 'admin');
        $this->busyOpen = false;
    }

    public function openBusy(): void
    {
        $this->staff();
        $this->busyExtra = ShopStatus::current()->extraMinutes ?: 20;
        $this->busyOpen = true;
    }

    public function closeBusy(): void
    {
        $this->busyOpen = false;
    }

    public function saveBusy(): void
    {
        $user = $this->staff();
        $this->validate([
            'busyExtra' => ['required', 'integer', Rule::in(ShopStatus::EXTRA_MINUTES)],
            'busyFor' => ['required', Rule::in([...array_map('strval', ShopStatus::DURATIONS), 'off'])],
        ]);

        ShopStatus::change(ShopState::Busy, $user, 'admin', $this->busyExtra, $this->busyFor === 'off' ? null : (int) $this->busyFor);
        $this->busyOpen = false;
    }

    /**
     * @return array{status: ShopStatus, history: Collection<int, ShopStatusChange>}
     */
    protected function getViewData(): array
    {
        return [
            'status' => ShopStatus::current(),
            'history' => ShopStatusChange::with('user')->latest('id')->limit(5)->get(),
        ];
    }

    private function staff(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isStaff(), 403);

        return $user;
    }
}
