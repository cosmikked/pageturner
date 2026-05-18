<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\AuditTrailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        $limit = $validated['limit'] ?? 25;
        $categories = Category::query()->withCount('books')->orderBy('id', 'desc')->paginate($limit)->withQueryString();
        return view('admin.categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        Gate::authorize('create', Category::class);

        return view('admin.categories.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', Category::class);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
        ]);

        $category = Category::create($validated);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Category '{$category->name}' created.");
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $category = Category::findOrFail($id);

        Gate::authorize('update', $category);

        return redirect()->route('admin.categories.edit', $category);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $category = Category::findOrFail($id);

        Gate::authorize('update', $category);

        return view('admin.categories.edit', compact('category'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $category = Category::findOrFail($id);

        Gate::authorize('update', $category);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
        ]);

        $category->update($validated);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Category '{$category->name}' updated.");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id, AuditTrailService $auditTrailService)
    {
        $category = Category::findOrFail($id);

        Gate::authorize('delete', $category);

        $oldValues = [
            'name' => $category->name,
            'description' => $category->description,
        ];

        $category->delete();

        $auditTrailService->record(
            'admin_resource_deleted',
            $category,
            $oldValues,
            [],
            ['resource' => 'category'],
            ['critical', 'catalog'],
            request()->user(),
        );

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Category '{$category->name}' deleted.");
    }
}
