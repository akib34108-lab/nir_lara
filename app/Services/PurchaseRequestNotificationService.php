<?php

namespace App\Services;

use App\Models\PurchaseRequest;
use App\Models\User;
use App\Notifications\SystemNotification;

class PurchaseRequestNotificationService
{
    public function submitted(PurchaseRequest $purchaseRequest, int $actorId): void
    {
        $reviewers = User::permission(['purchase-request-approve', 'purchase-request-reject'])
            ->permission('purchase-request-list')
            ->where('id', '!=', $actorId)
            ->get()
            ->unique('id');

        foreach ($reviewers as $reviewer) {
            $reviewer->notify(new SystemNotification(
                'Purchase request submitted for review',
                'Purchase request '.$purchaseRequest->request_number.' is awaiting your review.',
                route('purchase-requests.show', $purchaseRequest, false)
            ));
        }
    }

    public function decided(PurchaseRequest $purchaseRequest, int $actorId, string $status): void
    {
        $requester = $purchaseRequest->requester()->firstOrFail();

        if ((int) $requester->getKey() === $actorId) {
            return;
        }

        $title = match ($status) {
            'Approved' => 'Purchase request approved',
            'Partially Approved' => 'Purchase request partially approved',
            'Rejected' => 'Purchase request rejected',
            default => throw new \InvalidArgumentException('Unsupported purchase request decision.'),
        };

        $requester->notify(new SystemNotification(
            $title,
            'Purchase request '.$purchaseRequest->request_number.' was '.strtolower($status).'.',
            route('purchase-requests.show', $purchaseRequest, false)
        ));
    }
}
