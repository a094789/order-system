<?php

// 只翻譯登入、註冊、帳號安全頁面會用到的規則；其他規則沿用英文訊息
return [
    'confirmed' => ':attribute 與確認欄位不一致。',
    'current_password' => '密碼不正確。',
    'email' => ':attribute 格式不正確。',
    'lowercase' => ':attribute 必須是小寫。',
    'max' => [
        'string' => ':attribute 不可超過 :max 個字元。',
    ],
    'min' => [
        'string' => ':attribute 至少需要 :min 個字元。',
    ],
    'required' => '請輸入:attribute。',
    'string' => ':attribute 必須是文字。',
    'unique' => '這個:attribute 已經被使用。',

    'attributes' => [
        'name' => '姓名',
        'email' => '電子郵件',
        'password' => '密碼',
        'password_confirmation' => '確認密碼',
        'current_password' => '目前密碼',
        'code' => '驗證碼',
        'recovery_code' => '復原碼',
        'note' => '備註',
        'amount' => '金額',
        'price' => '價格',
        'description' => '說明',
        'phone' => '電話',
        'category' => '分類',
        'image' => '圖片',
        'menu_images' => '菜單圖片',
        'quantity' => '數量',
        'date' => '日期',
        'user_id' => '用戶',
        'schedule_id' => '訂單',
        'restaurant_id' => '餐廳',
        'order_start' => '開始時間',
        'order_deadline' => '截止時間',
        'lines' => '餐點',
    ],
];
