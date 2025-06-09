<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Validator;

//インポート

/**
 * 月度文字列のリクエストデータ検査処理クラス。
 *
 * @category Validator
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 * @version  Rev 25.6.9  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 川﨑
 */
class FiscalMonthStringValidator extends WebApiValidator
{
    /** 取り扱う年の下限 */
    const MIN_YEAR = 1900;
    /** 取り扱う年の上限 */
    const MAX_YEAR = 2999;

    /** @var bool 必須検査を実施するか否か */
    private $isRequired;
    /** @var int 最小年 */
    private $minYear;
    /** @var int 最大年 */
    private $maxYear;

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

        //日付妥当性検査（※yyyy/MMフォーマット固定）
        $date = date_create_immutable($value . '/01');
        if ($date === false || $value !== $date->format('Y/m')) {
            return getAspitMessage(CODE_VALIDATE_NOT_A_DATE, $this->name);
        }

        //最小年・最大年チェック
        $year = $date->format('Y');
        if ($year < $this->minYear || $year > $this->maxYear) {
            return getAspitMessage(CODE_VALIDATE_OUT_OF_YEAR_RANGE, $this->name, $this->minYear, $this->maxYear);
        }

        //OK
        return '';
    }
}
