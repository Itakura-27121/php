<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Kintai;

//インポート
use App\Common\Exception\AspitException;


/**
 * 勤怠共通結果返り値用クラス。
 *
 * @category Item
 * @version  Rev 18.2.14 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 */
class KintaiCommonResult
{

    /** @var string 結果コード。 ※Enum/KintaiCommonResultCode参照 */
    private $resultCode;
    /** @var string エラーコード。 */
    private $errorCode;
    /** @var string エラーメッセージ。 */
    private $errorMessage;


    /**
     * コンストラクタ。
     *
     * @param string              $resultCode
     * @param AspitException|null $e
     */
    public function __construct(string $resultCode, AspitException $e = null)
    {
        $this->resultCode = $resultCode;
        if ($e) {
            $this->errorCode = $e->getCode();
            $this->errorMessage = $e->getMessage();
        }
    }


    /**
     * @return string 結果コード ※Enum/KintaiCommonResultCode参照
     */
    public function getResultCode(): string
    {
        return $this->resultCode;
    }

    /**
     * @return string エラーコード
     */
    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * @return string エラーメッセージ
     */
    public function getErrorMessage(): string
    {
        return $this->errorMessage;
    }

}