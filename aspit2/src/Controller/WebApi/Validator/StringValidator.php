<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Validator;

use Exception;

/**
 * 半角文字列のリクエストデータ検査処理クラス。
 *
 * @category Validator
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 * @method validator(string $value)
 */
class StringValidator extends WebApiValidator
{
    /** @var string 検査対象の名前 */
    private $name;
    /** @var bool 必須検査を実施するか否か */
    private $isRequired;
    /** @var int 最大長 */
    private $maxLength;
    /** @var callable|null カスタムバリデータ */
    private $validator;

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
        $this->validator = $validator;
    }

    /**
     * リクエストデータ検査処理。
     *
     * @param array $requestData リクエストデータ
     * @return string 検査エラーメッセージ。正常時は空（''）を返却する。
     */
    public function validate(array $requestData): string
    {
        //値の取り出し
        $value = array_key_exists($this->name, $requestData) ? $requestData[$this->name] : '';

        if ($this->isRequired) {
            //必須検査
            if ($value === '') {
                return getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, $this->name);
            }
        }

        if ($this->maxLength > 0) {
            // 最大長検査
            if (strlen($value) > $this->maxLength) {
                return getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, $this->name, "半角{$this->maxLength}文字");
            }
        }

        if ($this->validator !== null) {
            //カスタムバリデータ
            try {
                $message = $this->validator($value);
                if ($message > '') {
                    return $message;
                }
            } catch (Exception $e) {
                return $e->getMessage();
            }
        }

        //OK
        return '';
    }
}
