<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Validator;

//インポート
use Exception;

/**
 * 日付文字列のリクエストデータ検査処理クラス。
 *
 * @category Validator
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 * @method validator(string $value)
 */
class DateStringValidator extends WebApiValidator
{
    /** 取り扱う年の下限 */
    const MIN_YEAR = 1900;
    /** 取り扱う年の上限 */
    const MAX_YEAR = 2999;

    /** @var string 検査対象の名前 */
    private $name;
    /** @var bool 必須検査を実施するか否か */
    private $isRequired;
    /** @var int 最小年 */
    private $minYear;
    /** @var int 最大年 */
    private $maxYear;
    /** @var callable|null カスタムバリデータ */
    private $validator;

    /**
     * コンストラクタ。
     *
     * @param string        $name       検査対象の名前
     * @param bool          $isRequired 必須検査を実施するか否か
     * @param int           $minYear    最小年
     * @param int           $maxYear    最大年
     * @param callable|null $validator  カスタムバリデータ
     */
    public function __construct(string $name, bool $isRequired, int $minYear = self::MIN_YEAR, int $maxYear = self::MAX_YEAR, callable $validator = null)
    {
        $this->name = $name;
        $this->isRequired = $isRequired;
        $this->minYear = $minYear;
        $this->maxYear = $maxYear;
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

        //日付妥当性検査（※yyyy/MM/ddフォーマット固定）
        $date = date_create_immutable($value);
        if ($value !== $date->format('Y/m/d')) {
            return getAspitMessage(CODE_VALIDATE_NOT_A_DATE, $this->name);
        }

        //最小年・最大年チェック
        $year = $date->format('y');
        if ($year < $this->minYear || $year > $this->maxYear) {
            return getAspitMessage(CODE_VALIDATE_OUT_OF_YEAR_RANGE, $this->name, $this->minYear, $this->maxYear);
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
