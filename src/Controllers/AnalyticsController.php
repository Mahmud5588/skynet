<?php

declare(strict_types=1);

namespace SkyNet\Controllers;

use SkyNet\Core\Request;
use SkyNet\Core\View;
use SkyNet\Services\AnalyticsService;

final class AnalyticsController
{
    private AnalyticsService $analytics;

    public function __construct()
    {
        $this->analytics = new AnalyticsService();
    }

    public function index(Request $request): string
    {
        return $this->view();
    }

    public function sort(Request $request): string
    {
        $field = (string) $request->input('field', 'departure');
        $field = in_array($field, ['departure', 'fuel', 'cost'], true) ? $field : 'departure';
        return $this->view(['sortResult' => $this->analytics->sortSchedule($field), 'sortField' => $field]);
    }

    public function search(Request $request): string
    {
        $pattern = (string) $request->input('pattern', '');
        $result = null;
        $error = null;
        if ($pattern === '') {
            $error = 'Enter a name or substring to search the manifest.';
        } else {
            $result = $this->analytics->searchManifest($pattern);
        }
        return $this->view(['searchResult' => $result, 'searchError' => $error, 'pattern' => $pattern]);
    }

    private function view(array $extra = []): string
    {
        return (new View())->render('analytics', array_merge([
            'title' => 'SkyNet — Analytics & Strings',
        ], $extra), 'analytics');
    }
}
