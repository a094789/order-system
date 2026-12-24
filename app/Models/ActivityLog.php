<?php

namespace App\Models;

use App\Support\ActivityText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id','user_name','user_email',
        'action','subject_type','subject_id',
        'description','properties','ip_address',
    ];

    protected $casts = ['properties' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, $model, array $dirty = [], array $original = [], ?string $label = null): void
    {
        $user = auth()->user();
        if (!$user) return;

        $type = class_basename($model);
        $typeNames = [
            'Restaurant'       => '餐廳',
            'MenuItem'         => '菜單項目',
            'DailySchedule'    => '訂單',
            'User'             => '用戶',
            'Order'            => '點餐',
            'WalletTransaction'=> '錢包交易',
            'SsoException'     => '登入例外',
            'SsoRequest'       => '使用申請',
        ];
        $actionNames = ['create' => '新增', 'update' => '修改', 'delete' => '刪除'];

        $typeName   = $typeNames[$type] ?? $type;
        $actionName = $label ?? $actionNames[$action] ?? $action;

        $changes = [];
        foreach (array_diff(array_keys($dirty), ['updated_at', 'created_at', 'balance']) as $field) {
            $secret = in_array($field, ActivityText::SECRETS, true);
            $store = fn ($value) => $secret ? (blank($value) ? null : '（不記錄內容）') : static::storableValue($value);
            $changes[$field] = ['old' => $store($original[$field] ?? null), 'new' => $store($dirty[$field])];
        }

        $desc = match ($type) {
            'Order' => ActivityText::order($action, static::placeOf($model->dailySchedule), (string) $model->total_amount, $changes,
                $model->user_id === $user->id ? null : $model->user?->name),
            'WalletTransaction' => ActivityText::wallet($model->user?->name, $model->amount, $model->note),
            default => $actionName.$typeName.'：'.static::identify($type, $model),
        };
        if ($action === 'update' && $type !== 'Order' && ($detail = ActivityText::changes($type, $changes)) !== '') {
            $desc .= '，'.$detail;
        }

        static::create([
            'user_id'      => $user->id,
            'user_name'    => $user->name,
            'user_email'   => $user->email,
            'action'       => $action,
            'subject_type' => $type,
            'subject_id'   => $model->id ?? null,
            'description'  => mb_substr($desc, 0, 500),
            'properties'   => !empty($changes) ? $changes : null,
            'ip_address'   => Request::ip(),
        ]);
    }

    private static function placeOf(?DailySchedule $schedule): string
    {
        return ActivityText::place($schedule?->restaurant?->name, $schedule?->date?->format('m/d'));
    }

    private static function identify(string $type, $model): string
    {
        return match ($type) {
            'MenuItem' => $model->name.($model->restaurant ? '（'.$model->restaurant->name.'）' : ''),
            'DailySchedule' => $model->number.' '.static::placeOf($model),
            'SsoException' => $model->account.($model->note ? '（'.$model->note.'）' : ''),
            'SsoRequest' => $model->account.' '.$model->name,
            default => $model->name ?? '#'.$model->id,
        };
    }

    /** properties 欄位存的值：列舉存原始值，JSON 字串解回陣列 */
    protected static function storableValue(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }
        if (is_string($value) && str_starts_with($value, '[')) {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : $value;
        }

        return $value;
    }
}
