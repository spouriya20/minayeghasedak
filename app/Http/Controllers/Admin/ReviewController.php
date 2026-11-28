<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Support\Jalali;
use Illuminate\Http\Request;
 
class ReviewController extends Controller
{
    public function index()
    {
        $approvedReviews = Review::where('status', 'approved');
 
        $totalApproved = (clone $approvedReviews)->count();
        $averageRating = $totalApproved > 0 ? round((clone $approvedReviews)->avg('rating'), 2) : 0;
 
        $distribution = [];
        for ($star = 5; $star >= 1; $star--) {
            $count = (clone $approvedReviews)->where('rating', $star)->count();
            $distribution[$star] = [
                'count'   => $count,
                'percent' => $totalApproved > 0 ? round($count / $totalApproved * 100, 1) : 0,
            ];
        }
 
        $pendingCount  = Review::where('status', 'pending')->count();
        $rejectedCount = Review::where('status', 'rejected')->count();
 
        return view('admin.apps.app-ecommerce-manage-reviews', [
            'totalApproved' => $totalApproved,
            'averageRating' => $averageRating,
            'distribution'  => $distribution,
            'pendingCount'  => $pendingCount,
            'rejectedCount' => $rejectedCount,
        ]);
    }
 
    public function data()
    {
        $reviews = Review::with(['product', 'customer'])->orderByDesc('created_at')->get();
 
        $data = $reviews->map(function ($review) {
            return [
                'id'       => $review->id,
                'product'  => $review->product->name ?? 'محصول حذف‌شده',
                'customer' => $review->customer->name ?? 'مهمان',
                'comment'  => $review->comment,
                'rating'   => $review->rating,
                'date'     => Jalali::format($review->created_at, false),
                'status'   => $review->status,
            ];
        });
 
        return response()->json(['data' => $data]);
    }
 
    public function updateStatus(Request $request, Review $review)
    {
        $data = $request->validate([
            'status' => 'required|in:approved,rejected,pending',
        ]);
 
        $review->update(['status' => $data['status']]);
 
        return response()->json([
            'message' => 'وضعیت نظر به‌روزرسانی شد.',
            'status'  => $review->status,
        ]);
    }
}