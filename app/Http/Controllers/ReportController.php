<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\ReportSummaryRequest;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports)
    {
    }

    public function summary(ReportSummaryRequest $request): JsonResponse
    {
        $data = $request->validated();

        return $this->success($this->reports->summary($data['from'] ?? null, $data['to'] ?? null), 'OK');
    }
}