<?php

namespace App\Exceptions;

/** 身分沒問題，但單位沒有開放；教職員可以改走「申請使用」 */
class SsoUnitNotAllowedException extends SsoLoginException
{
    public function __construct(public readonly bool $canApply, public readonly ?string $unit)
    {
        parent::__construct('你的單位沒有開放使用訂餐系統，需要使用請聯絡管理員。');
    }
}
