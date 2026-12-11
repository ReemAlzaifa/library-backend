<?php

namespace App\Http\Controllers;

use App\Http\Requests\Web\StoreCategoryRequest;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;

class WebCategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories)
    {
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->categories->create($request->validated());

        return redirect()->back()
            ->withInput()
            ->with('success', trans('dashboard.category_created'));
    }
}
