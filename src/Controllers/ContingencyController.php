<?php

declare(strict_types=1);

namespace SkyNet\Controllers;

use SkyNet\Core\Request;
use SkyNet\Core\View;
use SkyNet\Services\DataStore;
use SkyNet\Services\ContingencyService;

final class ContingencyController
{
    private ContingencyService $contingency;

    public function __construct()
    {
        $this->contingency = new ContingencyService();
    }

    public function index(Request $request): string
    {
        return $this->view();
    }

    public function reroute(Request $request): string
    {
        $from = strtoupper((string) $request->input('from', ''));
        $to   = strtoupper((string) $request->input('to', ''));
        $blocked = array_values(array_filter(array_map(
            'strtoupper',
            (array) ($_POST['blocked'] ?? [])
        )));

        $error = null;
        $result = null;
        if ($from === '' || $to === '') {
            $error = 'Select an origin and destination.';
        } elseif ($from === $to) {
            $error = 'Origin and destination must differ.';
        } elseif (in_array($from, $blocked, true) || in_array($to, $blocked, true)) {
            $error = 'Origin and destination cannot themselves be blocked.';
        } else {
            $result = $this->contingency->reroute($from, $to, $blocked);
            if ($result['routes'] === []) {
                $error = 'No alternative route avoids the blocked airports.';
            }
        }

        return $this->view([
            'result' => $result,
            'error'  => $error,
            'sel'    => ['from' => $from, 'to' => $to, 'blocked' => $blocked],
        ]);
    }

    private function view(array $extra = []): string
    {
        return (new View())->render('contingency', array_merge([
            'title'    => 'SkyNet — Contingency Planning',
            'airports' => DataStore::instance()->airports(),
        ], $extra), 'contingency');
    }
}
