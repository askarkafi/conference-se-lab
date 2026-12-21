<?php

namespace App\Modules\Notification\Application;

use Illuminate\Support\Facades\DB;

class InboxDelivery
{
    public function deliver(int $notice): void
    {
        // Synthetic pilot destination: the recipient's private inbox.
        DB::table('decision_notifications')->where('id', $notice)->update([
            'state' => 'delivered', 'delivered_at' => now(), 'updated_at' => now(),
        ]);
    }
    public function deliverProgram(int $notice): void
    {
        DB::table('program_notifications')->where('id',$notice)->update(['state'=>'delivered','delivered_at'=>now()]);
    }
}
