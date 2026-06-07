<?php

declare(strict_types=1);

namespace SkyNet\Controllers;

use SkyNet\Core\Request;
use SkyNet\Core\View;
use SkyNet\Services\DataStore;

final class DashboardController
{
    public function index(Request $request): string
    {
        $store = DataStore::instance();
        return (new View())->render('dashboard', [
            'title'      => 'SkyNet — Command Centre',
            'airports'   => $store->airports(),
            'flights'    => $store->flights(),
            'passengers' => $store->passengers(),
        ], 'dashboard');
    }
}
