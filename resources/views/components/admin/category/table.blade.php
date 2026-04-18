@props(['categories'])

<div>
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table">
            <thead>
                <tr class="text-xs tracking-wider font-bold text-base-content border-b border-base-300 bg-gray-100">
                    <th class="font-bold">ID</th>
                    <th class="font-bold">CATEGORY NAME</th>
                    <th class="font-bold">DESCRIPTION</th>
                    <th class="font-bold">BOOKS</th>
                    <th class="font-bold">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                    <tr class="border-b border-base-200 last:border-0 hover:bg-base-200/50">
                        <td class="text-base-content/50 text-sm font-mono">
                            #{{ str_pad((string) $category->id, 3, '0', STR_PAD_LEFT) }}</td>
                        <td class="font-semibold text-sm">{{ $category->name }}</td>
                        <td class="text-sm text-base-content/60 max-w-xs">{{ $category->description }}</td>
                        <td class="text-sm">{{ $category->books_count ?? 0 }}</td>
                        <td>
                            <div class="flex gap-1">
                                <a href="{{ route('admin.categories.edit', $category) }}"
                                    class="btn btn-xs btn-ghost">Edit</a>
                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST"
                                    onsubmit="return confirm(@js('Delete category ' . $category->name . '?'));">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-error">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-10 text-base-content/40">No categories found.</td>
                    </tr>
                @endforelse
            </tbody>
            @if(method_exists($categories, 'total'))
                <tfoot>
                    <tr class="bg-gray-50 border-t border-base-300">
                        <td colspan="5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between py-3 px-4">
                                <p class="text-sm text-base-content/60">
                                    @if($categories->total() > 0)
                                        Showing <span class="font-medium">{{ $categories->firstItem() }}</span> to
                                        <span class="font-medium">{{ $categories->lastItem() }}</span> of
                                        <span class="font-medium">{{ $categories->total() }}</span> categories
                                    @else
                                        Showing 0 categories
                                    @endif
                                </p>
                                <div>
                                    {{ $categories->links() }}
                                </div>
                            </div>
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>