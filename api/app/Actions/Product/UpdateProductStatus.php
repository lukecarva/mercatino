<?php

namespace App\Actions\Product;

use App\Models\Product;
use Illuminate\Validation\ValidationException;

class UpdateProductStatus
{
    /**
     * Allowed seller-driven transitions:
     *
     *  draft          → pending_review  (submit for moderation)
     *  draft          → paused / active are blocked until approved once
     *  rejected       → pending_review  (resubmit after editing)
     *  active         → paused
     *  paused         → active          (was already approved)
     *  pending_review → draft           (withdraw from moderation queue)
     *
     * Statuses 'sold' and 'rejected' are set only by the system / admin.
     */
    public function execute(Product $product, string $status): Product
    {
        $current = $product->status;

        // System-only statuses
        if (in_array($status, ['sold', 'rejected'])) {
            throw ValidationException::withMessages([
                'status' => ['Este status não pode ser definido manualmente.'],
            ]);
        }

        $allowed = match ($current) {
            'draft'          => ['pending_review'],
            'rejected'       => ['pending_review'],
            'pending_review' => ['draft'],
            'active'         => ['paused'],
            'paused'         => ['active'],
            default          => [],
        };

        if (!in_array($status, $allowed)) {
            throw ValidationException::withMessages([
                'status' => ["Transição de '{$current}' para '{$status}' não é permitida."],
            ]);
        }

        $update = ['status' => $status];

        // Clear rejection reason when resubmitting
        if ($status === 'pending_review') {
            $update['rejection_reason'] = null;
        }

        $product->update($update);

        return $product->fresh();
    }
}
