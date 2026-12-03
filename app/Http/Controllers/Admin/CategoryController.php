<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\CategoryInUseException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    public function __construct(private CategoryService $categories)
    {
    }

    public function index()
    {
        Gate::authorize('viewAny', Category::class);

        // withCount: количество опросов (без удалённых) одним запросом, без N+1
        $items = Category::withCount('polls')->orderBy('title')->orderBy('id')->get();

        return view('admin.categories.index', ['categories' => $items]);
    }

    public function create()
    {
        Gate::authorize('create', Category::class);

        return view('admin.categories.form', ['category' => new Category()]);
    }

    public function store(CategoryRequest $request)
    {
        $this->categories->create($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Категория создана.');
    }

    public function edit(Category $category)
    {
        Gate::authorize('update', $category);

        return view('admin.categories.form', ['category' => $category]);
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $this->categories->update($category, $request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Категория обновлена.');
    }

    public function destroy(Category $category)
    {
        Gate::authorize('delete', $category);

        try {
            $this->categories->delete($category);
        } catch (CategoryInUseException $e) {
            return redirect()->route('admin.categories.index')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.categories.index')->with('success', 'Категория удалена.');
    }
}