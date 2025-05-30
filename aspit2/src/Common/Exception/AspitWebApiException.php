<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

//インポート

/**
 * WebAPI関連処理エラーの例外クラス。
 *
 * @category Exception
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
class AspitWebApiException extends AspitException
{
    /** @var string[] WebAPI応答用のメッセージリスト */
    private $messages;

    /**
     * コンストラクタ。
     *
     * @param string $message  スローする例外メッセージ。
     * @param array  $messages WebApiValidatorによるエラーメッセージ。
     */
    public function __construct(string $message, array $messages = [])
    {
        parent::__construct($message);
        if (empty($messages)) {
            $this->messages = [$message];
        } else {
            $this->messages = $messages;
        }
    }

    /**
     * WebAPI応答用のレスポンスボディを返却する処理。
     *
     * @return string WebAPI応答用のレスポンスボディ
     */
    public function getStringBody(): string
    {
        return json_encode(['messages' => $this->messages], JSON_UNESCAPED_UNICODE);
    }
}
