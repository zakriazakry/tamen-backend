<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'label_ar',
        'updated_by',
    ];

    /**
     * Settings the panel knows about, in display order.
     *
     * @var array<string, array{type: string, group: string, label_ar: string, default: mixed}>
     */
    public const DEFINITIONS = [
        'monthly_target' => [
            'type' => 'float',
            'group' => 'dashboard',
            'label_ar' => 'الهدف الشهري للإيرادات',
            'default' => 200000,
        ],
        'default_currency' => [
            'type' => 'string',
            'group' => 'general',
            'label_ar' => 'العملة الافتراضية',
            'default' => 'LYD',
        ],
        'support_email' => [
            'type' => 'string',
            'group' => 'general',
            'label_ar' => 'البريد الإلكتروني للدعم',
            'default' => 'support@tamen.ly',
        ],
        'support_phone' => [
            'type' => 'string',
            'group' => 'general',
            'label_ar' => 'هاتف الدعم',
            'default' => '',
        ],
        'auto_issue_policies' => [
            'type' => 'bool',
            'group' => 'policies',
            'label_ar' => 'إصدار الوثائق تلقائياً بعد الدفع',
            'default' => false,
        ],
        'policy_expiry_warning_days' => [
            'type' => 'int',
            'group' => 'policies',
            'label_ar' => 'تنبيه قبل انتهاء الوثيقة (أيام)',
            'default' => 30,
        ],
        'claims_sla_days' => [
            'type' => 'int',
            'group' => 'claims',
            'label_ar' => 'مدة مراجعة المطالبة (أيام)',
            'default' => 7,
        ],
        'wallet_max_batch_quantity' => [
            'type' => 'int',
            'group' => 'wallet',
            'label_ar' => 'الحد الأقصى لعدد كروت التعبئة في الدفعة',
            'default' => 1000,
        ],
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('key', $key)->first();

        if (! $setting) {
            return $default ?? static::DEFINITIONS[$key]['default'] ?? null;
        }

        return static::cast($setting->value, $setting->type);
    }

    public static function put(string $key, mixed $value, ?int $updatedBy = null): self
    {
        $definition = static::DEFINITIONS[$key] ?? null;
        $type = $definition['type'] ?? (is_bool($value) ? 'bool' : (is_array($value) ? 'json' : 'string'));

        return static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => static::serialize($value, $type),
                'type' => $type,
                'group' => $definition['group'] ?? 'general',
                'label_ar' => $definition['label_ar'] ?? null,
                'updated_by' => $updatedBy,
            ],
        );
    }

    private static function cast(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'int' => (int) $value,
            'float' => (float) $value,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($value, true),
            default => $value,
        };
    }

    private static function serialize(mixed $value, string $type): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'bool' => $value ? '1' : '0',
            'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }
}
