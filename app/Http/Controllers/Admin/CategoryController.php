<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintPriority;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount(['complaints', 'complaints as open_count' => fn ($q) => $q->active()])->orderBy('name')->get(),
            'category' => new Category(['default_priority' => ComplaintPriority::Medium, 'sla_hours' => 72, 'icon' => 'bi-tag', 'is_active' => true]),
            'priorities' => ComplaintPriority::cases(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated() + ['is_active' => $request->boolean('is_active'), 'icon' => $request->input('icon') ?: 'bi-tag']);

        return redirect()->route('admin.categories.index')->with('success', __('app.flash.saved'));
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount(['complaints', 'complaints as open_count' => fn ($q) => $q->active()])->orderBy('name')->get(),
            'category' => $category,
            'priorities' => ComplaintPriority::cases(),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated() + ['is_active' => $request->boolean('is_active'), 'icon' => $request->input('icon') ?: 'bi-tag']);

        return redirect()->route('admin.categories.index')->with('success', __('app.flash.saved'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->complaints()->withTrashed()->exists()) {
            $category->update(['is_active' => false]);

            return back()->with('warning', __('app.flash.in_use_deactivated'));
        }

        $category->delete();

        return back()->with('success', __('app.flash.deleted'));
    }
}
