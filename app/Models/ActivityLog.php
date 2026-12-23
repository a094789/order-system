<?php

namespace App\Models;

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

        if ($type === 'WalletTransaction') {
            $sign = $model->amount >= 0 ? '+' : '';
            $identifier = '：$'.$sign.number_format($model->amount, 0);
            if ($model->note) $identifier .= '（'.$model->note.'）';
        } elseif ($type === 'Order') {
            $scheduleInfo = '';
            if ($model->daily_schedule_id) {
                try {
                    $s = $model->dailySchedule()->with('restaurant')->first();
                    if ($s) $scheduleInfo = '（'.$s->restaurant->name.' '.$s->date->format('m/d').'）';
                } catch (\Throwable $e) {}
            }
            $identifier = '：#'.($model->id ?? '?').'（$'.number_format($model->total_amount ?? 0, 0).'）'.$scheduleInfo;
        } elseif ($type === 'MenuItem') {
            $identifier = '：'.$model->name;
            try {
                $r = $model->restaurant()->first();
                if ($r) $identifier .= '（'.$r->name.'）';
            } catch (\Throwable $e) {}
        } elseif ($type === 'DailySchedule') {
            try {
                $r = $model->restaurant()->first();
                $rName = $r ? $r->name : '?';
            } catch (\Throwable $e) { $rName = '?'; }
            $dateStr = $model->date ? $model->date->format('m/d') : '?';
            $identifier = '：'.($model->number ?? '#'.$model->id).' '.$rName.' '.$dateStr;
        } elseif ($type === 'SsoException') {
            $identifier = '：'.$model->account.($model->note ? '（'.$model->note.'）' : '');
        } elseif ($type === 'SsoRequest') {
            $identifier = '：'.$model->account.' '.$model->name;
        } elseif (isset($model->name)) {
            $identifier = '：'.$model->name;
        } else {
            $identifier = '：#'.($model->id ?? '?');
        }

        $desc = $actionName.$typeName.$identifier;

        $skip = ['updated_at','created_at','remember_token','password','balance'];

        if ($action === 'update' && !empty($dirty)) {
            $fields = array_diff(array_keys($dirty), $skip);
            if (!empty($fields)) {
                $parts = [];
                foreach ($fields as $field) {
                    if (array_key_exists($field, $original)) {
                        $oldVal = $original[$field];
                        $newVal = $dirty[$field];
                        $oldVal = static::displayValue($oldVal);
                        $newVal = static::displayValue($newVal);
                        $oldVal = mb_strlen((string)$oldVal) > 30 ? mb_substr((string)$oldVal, 0, 30).'…' : (string)$oldVal;
                        $newVal = mb_strlen((string)$newVal) > 30 ? mb_substr((string)$newVal, 0, 30).'…' : (string)$newVal;
                        $parts[] = $field.': '.$oldVal.' → '.$newVal;
                    } else {
                        $parts[] = $field;
                    }
                }
                $desc .= '（'.implode('、', $parts).'）';
            }
        }

        $skipForProps = ['updated_at','created_at','remember_token','password'];
        $changes = [];
        foreach (array_diff(array_keys($dirty), $skipForProps) as $field) {
            $changes[$field] = [
                'old' => static::storableValue($original[$field] ?? null),
                'new' => static::storableValue($dirty[$field]),
            ];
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

    /** 記錄說明用的文字：布林轉是／否，陣列（JSON 欄位）與列舉轉成可讀文字 */
    protected static function displayValue(mixed $value): string
    {
        $value = static::storableValue($value);

        return match (true) {
            is_bool($value) => $value ? '是' : '否',
            is_array($value) => $value === [] ? '[]' : implode('、', array_map('strval', $value)),
            default => (string) $value,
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
