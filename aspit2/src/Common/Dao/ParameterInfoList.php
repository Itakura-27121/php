<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao;

//インポート
use App\Common\Exception\AspitDatabaseArgumentException;


/**
 * AspitStatement->bindParameterInfoList() 用のパラメータ情報アイテムクラス。
 *
 * 可変パラメータが多い場合に有用。
 *
 * @category Item
 * @version  Rev 19.3.20  サンプルプログラムの実装 新規作成 by 吉村
 */
class ParameterInfoList
{
    /** @var array パラメータ情報格納用。 */
    private $parameterInfoList = [];

    /**
     * コンストラクタ。
     */
    public function __construct()
    {
    }


    /**
     * ブールデータ型の値をパラメータにバインドする。
     *
     * @param string $parameter パラメータ名。
     * @param bool   $value     パラメータにバインドする値。
     */
    public function addBoolValue(string $parameter, bool $value)
    {
        $this->parameterInfoList[] = ['name' => $parameter, 'type' => AspitStatementForBatch::PARAM_TYPE_BIT, 'value' => $value];
    }

    /**
     * 文字列データ型の値をパラメータにバインドする。
     *
     * @param string $parameter パラメータ名。
     * @param string $value     パラメータにバインドする値。
     */
    public function addStrValue(string $parameter, string $value)
    {
        $this->parameterInfoList[] = ['name' => $parameter, 'type' => AspitStatementForBatch::PARAM_TYPE_NVARCHAR, 'value' => $value];
    }

    /**
     * 整数データ型の値をパラメータにバインドする。
     *
     * @param string $parameter パラメータ名。
     * @param mixed  $value     パラメータにバインドする値。
     * @throws AspitDatabaseArgumentException $valueがintの範囲（±約900京）内の整数でない場合
     */
    public function addIntValue(string $parameter, $value)
    {
        if (!is_int($value)) {
            if (!is_numeric($value)) {
                throw new AspitDatabaseArgumentException($value);
            }
            $intValue = (int)$value;
            if (is_float($value)) {
                $floatValue = $value;
            } else {
                $floatValue = (float)$value;
            }
            if ($floatValue < PHP_INT_MIN || $floatValue > PHP_INT_MAX || ($intValue > 0 && $floatValue < 0) || ($intValue < 0 && $floatValue > 0)) {
                //範囲外
                throw new AspitDatabaseArgumentException($value);
            }
            $diff = abs($floatValue - $intValue);
            if (($diff - floor($diff)) > 0) {
                //小数部アリ
                throw new AspitDatabaseArgumentException($value);
            }
        }
        $this->parameterInfoList[] = ['name' => $parameter, 'type' => AspitStatementForBatch::PARAM_TYPE_INT, 'value' => $value];
    }

    /**
     * 小数を含む数値データ型の値をパラメータにバインドする。
     *
     * ※小数を含む数値の場合、PDO::PARAM_STRが妥当。
     *
     * @param string $parameter パラメータ名。
     * @param string $value     パラメータにバインドする値。
     * @throws AspitDatabaseArgumentException $valueが数値でない場合
     */
    public function addDecValue(string $parameter, string $value)
    {
        if (!is_numeric($value)) {
            throw new AspitDatabaseArgumentException($value);
        }
        $this->parameterInfoList[] = ['name' => $parameter, 'type' => AspitStatementForBatch::PARAM_TYPE_DECIMAL, 'value' => $value];
    }

    /**
     * 格納しているパラメータ情報配列を返却する。
     *
     * @return array パラメータ情報配列
     */
    public function getParameterInfoList(): array
    {
        return $this->parameterInfoList;
    }
}