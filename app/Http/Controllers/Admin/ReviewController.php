<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\AuditTrailService;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $reviews = Review::all();
        return view('admin.reviews.index', compact('reviews'));
    }



    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Review $review, AuditTrailService $auditTrailService)
    {
        $oldValues = [
            'rating' => $review->rating,
            'comment' => $review->comment,
            'book_id' => $review->book_id,
            'customer_id' => $review->customer_id,
        ];

        $review->delete();

        $auditTrailService->record(
            'review_moderated',
            $review,
            $oldValues,
            [],
            ['action' => 'deleted'],
            ['reviews'],
            request()->user(),
        );

        return redirect()->back()->with('success', 'Review successfully.');
    }
}
