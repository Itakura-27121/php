<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao;

//インポート
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Item\AspitItem;
use PDOStatement;


/**
 * ZBatchSqlDao->insertBatchSql() 用のAspitStatement。
 *
 * 通常のAspitStatementと同じようにも使える。
 *
 * @category Item
 * @version  Rev 18.10.22 No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 */
class AspitStatementForBatch extends AspitStatement
{
    /** 2:Bit（BoolValueと対応） */
    public const PARAM_TYPE_BIT = 2;
    /** 5:Decimal（DecValueと対応） */
    public const PARAM_TYPE_DECIMAL = 5;
    /** 8:Int（IntValueと対応） */
    public const PARAM_TYPE_INT = 8;
    /** 12:NVarchar（StrValueと対応） */
    public const PARAM_TYPE_NVARCHAR = 12;

    /** @var string SQL格納用。 */
    private $sql = [];
    /** @var array パラメータ情報格納用。 */
    private $parameterInfoList = [];

    /**
     * コンストラクタ。
     *
     * @param PDOStatement $stmt プリペアドステートメント。
     * @param AspitItem    $info Aspit基盤情報。
     */
    public function __construct(PDOStatement $stmt, AspitItem $info)
    {
        //・AspitStatementのコンストラクタを呼ぶ
        parent::__construct($stmt, $info);
        $this->sql = $stmt->queryString;
    }


    /**
     * ブールデータ型の値をパラメータにバインドする。
     *
     * @param string $parameter パラメータ名。
     * @param bool   $value     パラメータにバインドする値。
     * @return bool 成否
     */
    public function bindBoolValue(string $parameter, bool $value): bool
    {
        $this->parameterInfoList[] = ['name' => $parameter, 'type' => self::PARAM_TYPE_BIT, 'value' => $value];
        return parent::bindBoolValue($parameter, $value);
    }

    /**
     * 文字列データ型の値をパラメータにバインドする。
     *
     * @param string $parameter パラメータ名。
     * @param string $value     パラメータにバインドする値。
     * @return bool 成否
     */
    public function bindStrValue(string $parameter, string $value): bool
    {
        $this->parameterInfoList[] = ['name' => $parameter, 'type' => self::PARAM_TYPE_NVARCHAR, 'value' => $value];
        return parent::bindStrValue($parameter, $value);
    }

    /**
     * 整数データ型の値をパラメータにバインドする。
     *
     * @param string $parameter パラメータ名。
     * @param mixed  $value     パラメータにバインドする値。
     * @return bool 成否
     * @throws AspitDatabaseArgumentException $valueがintの範囲（±約900京）内の整数でない場合
     */
    public function bindIntValue(string $parameter, $value): bool
    {
        $this->parameterInfoList[] = ['name' => $parameter, 'type' => self::PARAM_TYPE_INT, 'value' => $value];
        return parent::bindIntValue($parameter, $value);
    }

    /**
     * 小数を含む数値データ型の値をパラメータにバインドする。
     *
     * ※小数を含む数値の場合、PDO::PARAM_STRが妥当。
     *
     * @param string $parameter パラメータ名。
     * @param string $value     パラメータにバインドする値。
     * @return bool 成否
     * @throws AspitDatabaseArgumentException $valueが数値でない場合
     */
    public function bindDecValue(string $parameter, string $value): bool
    {
        $this->parameterInfoList[] = ['name' => $parameter, 'type' => self::PARAM_TYPE_DECIMAL, 'value' => $value];
        return parent::bindDecValue($parameter, $value);
    }

    /**
     * 格納SQLを元に、[Z_バッチ実行SQL].[SQL]格納用のSQL文字列を返却する。
     *
     * @return string [Z_バッチ実行SQL].[SQL]格納用のSQL文字列
     */
    public function getSql(): string
    {
        $sql = $this->sql;
        if ($this->parameterInfoList) {
            foreach ($this->parameterInfoList as $key => $parameterInfo) {
                $sql = str_replace(':' . $parameterInfo['name'], '@' . $parameterInfo['name'], $sql);
            }
        }
        return $sql;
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