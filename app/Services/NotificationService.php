<?php

namespace App\Services;

use App\Models\ActivityHistory;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Policy;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Request;

class NotificationService
{
    public function notify(User $user, string $type, string $title, string $body, ?string $relatedType = null, ?int $relatedId = null): Notification
    {
        return Notification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'is_read' => false,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
        ]);
    }

    public function activity(User $user, string $type, string $title, string $body): ActivityHistory
    {
        return ActivityHistory::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
        ]);
    }

    public function vehicleAdded(User $user, Vehicle $vehicle): void
    {
        $this->notify($user, 'vehicle_added', 'تمت إضافة مركبة', "تم إضافة المركبة {$vehicle->display_name} إلى حسابك بنجاح.", 'vehicle', $vehicle->id);
        $this->activity($user, 'vehicle_added', 'إضافة مركبة', "تمت إضافة المركبة {$vehicle->display_name}.");
    }

    public function policyIssued(User $user, Policy $policy): void
    {
        $this->notify($user, 'policy_issued', 'تم إصدار وثيقة تأمين جديدة', "تم إصدار وثيقة التأمين للمركبة {$policy->vehicle?->display_name}.", 'policy', $policy->id);
        $this->activity($user, 'policy_issued', 'إصدار تأمين', "تم إصدار وثيقة تأمين لمركبة {$policy->vehicle?->display_name}.");
        $this->activity($user, 'payment', 'دفع فاتورة', "تمت عملية الدفع للفاتورة {$policy->invoice?->invoice_number}.");
    }

    public function policyRevoked(User $user, Policy $policy): void
    {
        $this->notify($user, 'policy_revoked', 'تم إبطال وثيقة التأمين', "تم إبطال وثيقة التأمين {$policy->policy_number}.", 'policy', $policy->id);
    }

    /**
     * Log an admin audit entry with before/after state.
     */
    public function audit(
        string $action,
        mixed $auditable = null,
        ?array $before = null,
        ?array $after = null,
        ?int $insuranceCompanyId = null,
        ?int $actorId = null,
    ): AuditLog {
        return AuditLog::create([
            'actor_type' => 'admin',
            'actor_id' => $actorId ?? auth('admin')->id(),
            'insurance_company_id' => $insuranceCompanyId,
            'action' => $action,
            'auditable_type' => $auditable ? get_class($auditable) : null,
            'auditable_id' => $auditable?->getKey(),
            'before' => $before,
            'after' => $after,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }
}