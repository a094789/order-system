<?php

namespace App\Exceptions;

use RuntimeException;

/** 學校 SSO 登入失敗；訊息會直接顯示在登入頁 */
class SsoLoginException extends RuntimeException {}
