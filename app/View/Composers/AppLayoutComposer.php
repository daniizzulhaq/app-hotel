<?php

namespace App\View\Composers;

use App\Models\HotelSetting;
use App\Services\NotificationService;
use App\Support\Menu;
use Illuminate\View\View;

class AppLayoutComposer
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function compose(View $view): void
    {
        $user = auth()->user();

        $view->with([
            'hotel' => HotelSetting::current(),
            'menuGroups' => Menu::groupsFor($user),
            'bottomNav' => Menu::bottomNavFor($user),
            'notifications' => $this->notifications->for($user),
        ]);
    }
}
