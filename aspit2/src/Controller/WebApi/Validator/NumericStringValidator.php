<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Validator;

//インポート

/**
 * 0埋め数値文字列のリクエストデータ検査処理クラス。
 *
 * @category Validator
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
class NumericStringValidator extends WebApiValidator
{
    /** @var bool 必須検査を実施するか否か */
    private $isRequired;
    /** @var int 最大長 */
    private $maxLength;

    /**
     * コンストラクタ。
     *
     * @param string        $name       検査対象の名前
     * @param bool          $isRequired 必須検査を実施するか否か
     * @param int           $maxLength  最大長
     * @param callable|null $validator  カスタムバリデータ
     */
    public function __construct(string $name, bool $isRequired, int $maxLength = 0, callable $validator = null)
    {
        $this->name = $name;
        $this->isRequired = $isRequired;
        $this->maxLength = $maxLength;
        $this->customValidator = $validator;
    }

    /**
     * データ検査処理。
     *
     * @param string $value データ
     * @return string 検査エラーメッセージ。正常時は空（''）を返却する。
     */
    protected function validateValue(string $value): string
    {
        //必須検査
        if ($value === '') {
            if ($this->isRequired) {
                //未入力はエラー
                return getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, $this->name);
            } else {
                //未入力は正常
                return '';
            }
        }

        // 数字文字列検査
        if (!preg_match('/^[0-9]+$/', $value)) {
            return getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, $this->name);
        }

        if ($this->maxLength > 0) {
            // 最大長検査
            if (strlen($value) > $this->maxLength) {
                return getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, $this->name, "半角数字{$this->maxLength}文字");
            }
        }

        //OK
        return '';
    }
}
