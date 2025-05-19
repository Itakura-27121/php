<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Validator;

/**
 * 数値文字列のリクエストデータ検査処理クラス。
 *
 * @category Validator
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
class NumericValidator extends WebApiValidator
{
    /** @var string 検査対象の名前 */
    private $name;
    /** @var bool 必須検査を実施するか否か */
    private $isRequired;
    /** @var int 小数部桁数 */
    private $decDigit;
    /** @var int 最小値 */
    private $minValue;
    /** @var int 最大長 */
    private $maxValue;
    /** @var callable|null カスタムバリデータ */
    private $validator;

    /**
     * コンストラクタ。
     *
     * @param string        $name       検査対象の名前
     * @param bool          $isRequired 必須検査を実施するか否か
     * @param int           $decDigit   小数部桁数
     * @param int           $minValue   最小値
     * @param int           $maxValue   最大値
     * @param callable|null $validator  カスタムバリデータ
     */
    public function __construct(string $name, bool $isRequired, int $decDigit = 0, int $minValue = 0, int $maxValue = 0, callable $validator = null)
    {
        $this->name = $name;
        $this->isRequired = $isRequired;
        $this->decDigit = $decDigit;
        $this->minValue = $minValue;
        $this->maxValue = $maxValue;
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

        // 数値妥当性検査
        if (is_numeric($value)) {
            if (strlen($value) > $this->maxLength) {
                return getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, $this->name, "半角{$this->maxLength}文字");
            }
        }

        //小数部桁数チェック
        $strpos = strpos($value, '.');
        $decDigit = $strpos === false ? 0 : strlen($value) - $strpos - 1;
        if ($this->decDigit < $decDigit) {
            if ($this->decDigit === 0) {
                return getAspitMessage(CODE_VALIDATE_ILLEGAL_DECIMAL, $this->name);
            } else {
                return getAspitMessage(CODE_VALIDATE_OUT_OF_DEC_DIGIT, $this->name, $this->decDigit);
            }
        }

        //最小値チェック
        if ($value - $this->minValue < 0) {
            return getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, $this->name, $this->minValue);
        }

        //最小値チェック
        if ($value - $this->maxValue > 0) {
            return getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_VALUE, $this->name, $this->maxValue);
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
