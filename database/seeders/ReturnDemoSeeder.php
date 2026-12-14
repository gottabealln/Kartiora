<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\ReturnRequest;
use Illuminate\Database\Seeder;

class ReturnDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Mark 2 recent orders per active vendor as delivered (within 7-day window) so Return/Replace is testable
        $vendorIds = Order::query()->distinct()->pluck('vendor_id')->all();

        foreach ($vendorIds as $vid) {
            $orders = Order::where('vendor_id', $vid)->orderByDesc('id')->limit(2)->get();
            foreach ($orders as $idx => $ord) {
                if (strtolower((string) $ord->status) !== 'delivered') {
                    $ord->status = 'delivered';
                    $ord->save();
                }

                // Seed 1 sample return/replace request per vendor on the second order (leaving the first order open to test submitting a fresh request!)
                if ($idx === 1 && !ReturnRequest::where('vendor_id', $vid)->where('order_id', $ord->id)->exists()) {
                    ReturnRequest::create([
                        'vendor_id'    => $vid,
                        'order_id'     => $ord->id,
                        'order_code'   => $ord->order_code,
                        'buyer_id'     => $ord->buyer_id,
                        'buyer_name'   => $ord->buyer_name ?: 'Aarav Sharma',
                        'buyer_email'  => $ord->buyer_email ?: 'buyer@smartb.com',
                        'buyer_phone'  => $ord->buyer_phone ?: '+91 98765 43210',
                        'request_type' => 'replace',
                        'reason'       => 'Wrong item / size / color received',
                        'details'      => 'Received size L instead of size M. Unopened tag intact, attached unboxing video and photo.',
                        'photo_path'   => 'https://images.unsplash.com/photo-1523381210434-271e8be1f52b?auto=format&fit=crop&w=800&q=80',
                        'video_path'   => 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
                        'status'       => 'received_by_seller',
                        'seller_note'  => 'Delivery partner returned the item to our warehouse. Ready to dispatch replacement.',
                    ]);
                }
            }
        }
    }
}
