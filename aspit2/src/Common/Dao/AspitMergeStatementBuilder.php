<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao;

// 売上日報、売上日報入力機能におけるAPI対応の件（s-1422）で追加予定のクラスでまだリリース対象外
////インポート
//use App\Common\Exception\AspitDatabaseArgumentException;
//
///**
// * MERGE文を構築するユーティリティクラス
// *
// * @category Utility
// * @version  Rev YY.M.D   V2A9-1229 売上日報、売上日報入力機能におけるAPI対応の件（s-1422） by 吉村
// */
//class AspitMergeStatementBuilder
//{
//    /** @var string テーブル名 */
//    private $tableName;
//    /** @var array 項目とパラメータのリスト */
//    private $columnAndParameterList;
//    /** @var ParameterInfoList パラメータ情報アイテム */
//    private $parameterInfoList;
//
//    /**
//     * コンストラクタ。
//     *
//     * @param string $tableName テーブル名
//     */
//    public function __construct(string $tableName)
//    {
//        $this->tableName = $tableName;
//        $this->columnAndParameterList = [];
//        $this->parameterInfoList = new ParameterInfoList();
//    }
//
//
//    /**
//     * ブールデータ型の値をパラメータにバインドする。
//     *
//     * @param string $columnName 項目名
//     * @param string $parameter  パラメータ名
//     * @param bool   $value      パラメータにバインドする値
//     * @param bool   $isKey      キー項目の場合true
//     */
//    public function addBoolColumn(string $columnName, string $parameter, bool $value, bool $isKey = false)
//    {
//        $this->parameterInfoList->addBoolValue($parameter, $value);
//        $this->columnAndParameterList[] = [$columnName, $parameter, $isKey, false];
//    }
//
//    /**
//     * 文字列データ型の値をパラメータにバインドする。
//     *
//     * @param string $columnName 項目名
//     * @param string $parameter  パラメータ名
//     * @param string $value      パラメータにバインドする値
//     * @param bool   $isKey      キー項目の場合true
//     */
//    public function addStrColumn(string $columnName, string $parameter, string $value, bool $isKey = false)
//    {
//        $this->parameterInfoList->addStrValue($parameter, $value);
//        $this->columnAndParameterList[] = [$columnName, $parameter, $isKey, false];
//    }
//
//    /**
//     * 整数データ型の値をパラメータにバインドする。
//     *
//     * @param string $columnName 項目名
//     * @param string $parameter  パラメータ名
//     * @param mixed  $value      パラメータにバインドする値
//     * @param bool   $isKey      キー項目の場合true
//     * @throws AspitDatabaseArgumentException $valueがintの範囲（±約900京）内の整数でない場合
//     */
//    public function addIntColumn(string $columnName, string $parameter, $value, bool $isKey = false)
//    {
//        $this->parameterInfoList->addIntValue($parameter, $value);
//        $this->columnAndParameterList[] = [$columnName, $parameter, $isKey, false];
//    }
//
//    /**
//     * 項目とパラメータ名とパラメータ値を紐づける（小数を含む数値データ型の値）。
//     *
//     * @param string $columnName 項目名
//     * @param string $parameter  パラメータ名
//     * @param string $value      パラメータにバインドする値
//     * @param bool   $isKey      キー項目の場合true
//     * @throws AspitDatabaseArgumentException $valueが数値でない場合
//     */
//    public function addDecColumn(string $columnName, string $parameter, string $value, bool $isKey = false)
//    {
//        $this->parameterInfoList->addDecValue($parameter, $value);
//        $this->columnAndParameterList[] = [$columnName, $parameter, $isKey, false];
//    }
//
//    /**
//     * パラメータ値ではなく、式を項目と紐づける。
//     *
//     * ほぼ[更新日時]専用の項目
//     *
//     * @param string $columnName 項目名
//     * @param string $formula    式
//     */
//    public function addFormulaColumn(string $columnName, string $formula, bool $isKey = false)
//    {
//        $this->columnAndParameterList[] = [$columnName, $formula, $isKey, true];
//    }
//
//
//    /**
//     * MERGE文のSQLを構築する。
//     *
//     * @return string MERGE文のSQL
//     */
//    public function buildSql(): string
//    {
//        $tableName = $this->tableName;
//        $selectList = [];
//        $conditionList = [];
//        $updateList = [];
//        $insertColumns = [];
//        $insertValues = [];
//        foreach ($this->columnAndParameterList as $columnAndParameter) {
//            list($columnName, $parameter, $isKey, $isFormula) = $columnAndParameter;
//            if ($isFormula) {
//                $selectList[] = "$parameter AS $columnName";
//            } else {
//                $selectList[] = ":$parameter AS $columnName";
//            }
//            if ($isKey) {
//                $conditionList[] = "TMP.$columnName = $tableName.$columnName";
//            } else {
//                $updateList[] = "$columnName = TMP.$columnName";
//            }
//            $insertColumns[] = $columnName;
//            $insertValues[] = "TMP.$columnName";
//        }
//
//        //SQLの組み立て
//        return 'MERGE INTO ' . $tableName . ' USING '
//            . '(SELECT ' . implode(',', $selectList) . ') AS TMP'
//            . ' ON ' . implode(' AND ', $conditionList)
//            . ' WHEN MATCHED THEN'
//            . ' UPDATE SET ' . implode(', ', $updateList)
//            . ' WHEN NOT MATCHED THEN'
//            . ' INSERT (' . implode(', ', $insertColumns) . ')'
//            . ' VALUES (' . implode(', ', $insertValues) . ');';
//    }
//
//    /**
//     * 内部保持しているParameterInfoListの取得処理。
//     *
//     * @return ParameterInfoList パラメータ情報アイテム
//     */
//    public function getParameterInfoList(): ParameterInfoList
//    {
//        return $this->parameterInfoList;
//    }
//}
