<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $reviews = Review::where('customer_id', Auth::user()->id)->with('book')->latest()->get();
        return view('customer.reviews.index', compact('reviews'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Book $book)
    {
        Gate::authorize('create', [Review::class, $book]);

        $validated = $request->validate([
            'rating' => 'required|numeric|between:1,5',
            'comment' => 'required|string|max:1000'
        ]);

        $validated['customer_id'] = Auth::user()->id;
        $validated['book_id'] = $book->id;

        Review::create($validated);
        return redirect()->back()->with('success', 'Book reviewed successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Review $review)
    {
        $review->delete();
        return redirect()->back()->with('success', 'Review successfully.');
    }
}
