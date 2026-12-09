<?php

namespace App\Http\Controllers;

use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories)
    {
    }

    public function index(): JsonResponse
    {
        return $this->success(
            CategoryResource::collection($this->categories->list())->resolve(),
            'OK'
        );
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->categories->create($request->validated());

        return $this->success(
            (new CategoryResource($category))->resolve(),
            'Created',
            201
        );
    }
}