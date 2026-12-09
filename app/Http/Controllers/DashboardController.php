<?php

namespace App\Http\Controllers;

use App\Http\Requests\Web\ReportRequest;
use App\Services\ReportService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ReportService $reports)
    {
    }

    public function report(ReportRequest $request): View
    {
        $data = $request->validated();

        return view('dashboard.report', [
            'summary' => $this->reports->summary($data['from'] ?? null, $data['to'] ?? null),
            'topBooks' => $this->reports->topBooks($data['from'] ?? null, $data['to'] ?? null, ReportService::DEFAULT_LIMIT),
        ]);
    }
}