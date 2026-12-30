<?php

namespace App\Services;

use App\Models\Participant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function recordParticipantPayment(Participant $participant, float $amount, array $gatewayPayload = []): Participant
    {
        return DB::transaction(function () use ($participant, $amount, $gatewayPayload): Participant {
            $locked = Participant::query()->whereKey($participant->id)->lockForUpdate()->firstOrFail();

            $newPaid = (float) $locked->amount_paid + $amount;
            $due = (float) $locked->amount_due;

            $status = 'unpaid';
            if ($newPaid >= $due && $due > 0) {
                $status = 'paid';
            } elseif ($newPaid > 0) {
                $status = 'partial';
            }

            $locked->update([
                'amount_paid' => $newPaid,
                'payment_status' => $status,
            ]);

            $locked->transactions()->create([
                'mosque_id' => $locked->mosque_id,
                'type' => 'payment',
                'amount' => $amount,
                'payment_status' => $status,
                'reference_no' => $gatewayPayload['reference_no'] ?? null,
                'gateway_provider' => $gatewayPayload['gateway_provider'] ?? 'manual',
                'gateway_payload' => $gatewayPayload,
                'created_by' => Auth::id(),
            ]);

            return $locked->refresh();
        });
    }
}
