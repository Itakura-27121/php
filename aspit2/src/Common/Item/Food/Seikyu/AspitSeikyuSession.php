<?php

declare(strict_types=1);

namespace App\Common\Item\Food\Seikyu;

// インポート
use App\Common\Item\AspitSession;
use App\Common\Enum\UserType;

/**
 * 請求書システムで管理するセッション情報
 *
 * セッションのキーの隠蔽目的
 *
 */
class AspitSeikyuSession extends AspitSession
{

    // 以下ゲッター

    /**
     * 作業ユーザ利用者区分の取得
     *
     * @return string 作業ユーザ利用者区分
     */
    public function workSeikyuUserType(): string
    {
        $tmpUserType = null;
        switch ($this->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                $tmpUserType = UserType::HONBU;
                break;
            default:
                $tmpUserType = $this->workUserType();
        }
        return $tmpUserType;
    }

    // 以下セッター

}
