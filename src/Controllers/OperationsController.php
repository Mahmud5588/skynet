<?php

declare(strict_types=1);

namespace SkyNet\Controllers;

use SkyNet\Core\Request;
use SkyNet\Core\View;
use SkyNet\Core\Session;
use SkyNet\Services\OperationsService;
use SkyNet\Models\Passenger;

final class OperationsController
{
    private OperationsService $ops;

    public function __construct()
    {
        $this->ops = new OperationsService();
    }

    public function index(Request $request): string
    {
        return $this->view();
    }

    /* ----------------------------- check-in ------------------------------ */

    public function addCheckIn(Request $request): string
    {
        $name = (string) $request->input('name', '');
        $tier = (string) $request->input('tier', 'Economy');
        if ($name === '') {
            Session::flash('Passenger name is required for check-in.');
        } else {
            $tier = array_key_exists($tier, Passenger::TIERS) ? $tier : 'Economy';
            $pnr  = 'CHK' . str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
            $this->ops->addCheckIn(new Passenger($pnr, $name, $tier, '—', '—'));
            Session::flash("Checked in {$name} ({$tier}).");
        }
        return $this->redirect();
    }

    public function serveCheckIn(Request $request): string
    {
        $served = $this->ops->serveCheckIn();
        Session::flash($served
            ? "Now serving: {$served->name} — {$served->tier} priority."
            : 'Check-in queue is empty.');
        return $this->redirect();
    }

    /* ----------------------------- boarding ------------------------------ */

    public function addBoarding(Request $request): string
    {
        $name = (string) $request->input('name', '');
        if ($name === '') {
            Session::flash('Passenger name is required to join the gate.');
        } else {
            $pnr = 'BRD' . str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
            $this->ops->addBoarding(new Passenger($pnr, $name, 'Economy', '—', '—'));
            Session::flash("{$name} joined the boarding queue.");
        }
        return $this->redirect();
    }

    public function nextBoarding(Request $request): string
    {
        $next = $this->ops->nextBoarding();
        Session::flash($next ? "Boarding: {$next->name}." : 'Boarding queue is empty.');
        return $this->redirect();
    }

    /* ------------------------------- cargo ------------------------------- */

    public function loadCargo(Request $request): string
    {
        $label = (string) $request->input('container', '');
        if ($label === '') {
            Session::flash('Container ID is required.');
        } else {
            $this->ops->loadCargo($label);
            Session::flash("Loaded container {$label} onto the hold.");
        }
        return $this->redirect();
    }

    public function unloadCargo(Request $request): string
    {
        $top = $this->ops->unloadCargo();
        Session::flash($top ? "Unloaded container {$top}." : 'Cargo hold is empty.');
        return $this->redirect();
    }

    public function reset(Request $request): string
    {
        $this->ops->reset();
        Session::flash('All operational structures cleared.');
        return $this->redirect();
    }

    /* ------------------------------- render ------------------------------ */

    private function redirect(): string
    {
        header('Location: /operations');
        return '';
    }

    private function view(): string
    {
        return (new View())->render('operations', [
            'title'    => 'SkyNet — Terminal Operations',
            'checkin'  => $this->ops->checkInSnapshot(),
            'boarding' => $this->ops->boardingSnapshot(),
            'cargo'    => $this->ops->cargoSnapshot(),
            'flash'    => Session::flash(),
            'tiers'    => array_keys(Passenger::TIERS),
        ], 'operations');
    }
}
