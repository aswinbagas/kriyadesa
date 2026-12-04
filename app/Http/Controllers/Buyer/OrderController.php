<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\OrderItem;
use App\Models\ParentOrder;
use App\Models\Review;
use App\Models\SubOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = ParentOrder::where('buyer_id', $request->user()->id)
            ->with([
                'payment',
                'subOrders.store',
                'subOrders.items.product.images',
                'subOrders.items.review',
                'subOrders.dispute',
            ])
            ->latest()
            ->paginate(10);

        return view('buyer.orders', compact('orders'));
    }

    public function show(Request $request, SubOrder $subOrder): View
    {
        abort_if($subOrder->parentOrder->buyer_id !== $request->user()->id, 403);

        $subOrder->load([
            'parentOrder.payment',
            'store',
            'warehouseStaff',
            'items.product.images',
            'items.review',
            'dispute',
        ]);

        return view('buyer.order-detail', compact('subOrder'));
    }

    public function confirmReceived(Request $request, SubOrder $subOrder): RedirectResponse
    {
        abort_if($subOrder->parentOrder->buyer_id !== $request->user()->id, 403);

        if ($subOrder->status !== 'shipped') {
            return back()->with('error', 'Pesanan hanya dapat dikonfirmasi selesai jika berstatus Dalam Pengiriman.');
        }

        $subOrder->update([
            'status' => 'completed',
            'completed_at' => now(),
            'payout_status' => 'ready_to_payout',
        ]);

        return back()->with('success', 'Pesanan dikonfirmasi diterima! Dana akan diteruskan BUMDes ke pengrajin. Yuk beri ulasan!');
    }

    public function storeDispute(Request $request, SubOrder $subOrder): RedirectResponse
    {
        abort_if($subOrder->parentOrder->buyer_id !== $request->user()->id, 403);

        if ($subOrder->status !== 'shipped') {
            return back()->with('error', 'Komplain hanya dapat diajukan saat pesanan berstatus Dalam Pengiriman.');
        }

        if ($subOrder->dispute) {
            return back()->with('error', 'Komplain untuk pesanan ini sudah pernah diajukan.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'unboxing_video' => ['required', 'file', 'mimes:mp4,webm,mov,avi', 'max:51200'],
        ]);

        $videoPath = $request->file('unboxing_video')->store('disputes/videos', 'public');

        DB::transaction(function () use ($subOrder, $request, $validated, $videoPath) {
            Dispute::create([
                'sub_order_id' => $subOrder->id,
                'buyer_id' => $request->user()->id,
                'reason' => $validated['reason'],
                'unboxing_video_url' => 'storage/' . $videoPath,
                'status' => 'open',
            ]);

            $subOrder->update([
                'status' => 'disputed',
                'payout_status' => 'held',
            ]);
        });

        return back()->with('success', 'Komplain barang pecah beserta video unboxing berhasil dikirim. Dana pengrajin dibekukan sementara untuk peninjauan Admin BUMDes.');
    }

    public function storeReview(Request $request, OrderItem $orderItem): RedirectResponse
    {
        $subOrder = $orderItem->subOrder;
        abort_if($subOrder->parentOrder->buyer_id !== $request->user()->id, 403);

        if ($subOrder->status !== 'completed') {
            return back()->with('error', 'Ulasan hanya dapat diberikan setelah pesanan selesai.');
        }

        if ($orderItem->review) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk item ini.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $photoUrl = null;
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('reviews', 'public');
            $photoUrl = 'storage/' . $path;
        }

        Review::create([
            'order_item_id' => $orderItem->id,
            'buyer_id' => $request->user()->id,
            'store_id' => $subOrder->store_id,
            'product_id' => $orderItem->product_id,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'photo_url' => $photoUrl,
        ]);

        return back()->with('success', 'Terima kasih! Ulasan Anda berhasil disimpan.');
    }
}
