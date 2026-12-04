<?php

namespace App\Http\Requests\Web;

use App\Http\Requests\Report\ReportSummaryRequest;

// نفس قواعد الـ API، بس برسائل مترجمة للويب
class ReportRequest extends ReportSummaryRequest
{
    use TranslatesWebValidation;
}