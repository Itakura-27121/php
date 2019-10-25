<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kintai;


//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\PersonalCostCriteria;


/**
 * 勤怠機能共通用のDAOクラス。
 *
 * 主にASPのfood\tb\common\vbs_kintai_data_update_shift.aspなどからI/Fを変更して移植。
 * Rev 18.2.13 ではまだ使用しない
 *
 * @category DataAccessObject
 * @version  Rev 18.2.13  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 */
class ShiftDao extends BaseKintaiDao
{
    /** 定数宣言  */
    /** 説明  */

    /** 変数宣言  */
    /** 説明  */

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    /**
     * シフトデータリストを取得する
     *
     * @param PersonalCostCriteria $criteria 検索条件
     *                                       ['CreateDateTime'      =>'作成日時',
     *                                       'AspitID'          =>'AspitID',
     *                                       'KigyoCode'        =>'企業CD',
     *                                       'ShainCode'        =>'社員CD',
     *                                       'Nengappi'         =>'年月日']
     * @return string 結果値　    0:処理終、
     *                                       10:「同一社員、年月日」でシフトがかぶる場合、更新不、
     *                                       20:勤怠締済みのため更新不可、
     *                                       21:勤怠データが無い場合、
     *                                       22:複数の応援データの時間範囲がかぶる場合、
     *                                       23:確認締済みのため更新不可、
     *                                       24:有休残日数不足、
     *                                       30:打刻反映不可（マージできない）、
     *                                       9:DBエラー、
     *                                       9999:その他エラー
     * @throws AspitException DBエラー発生時
     */
    public function UpdateShift(PersonalCostCriteria $criteria): string
    {
        if (true) {
            throw new AspitDatabaseUnexpectedException('今回はシフトは未実装');
        }
        //TODO:トランザクション開始

        //処理対象データ存在チェック
        if (!$this->selectExistsTargetData($criteria)) {
            $this->logger->error(sprintf('対象データが存在しないため処理不可：作成日時=%s, AspitID=%s', $criteria['CreateDateTime'], $criteria['AspitID']));
            return parent::KINTAI_COMMON_RESULT_CODE_ERROR_NO_DATA_KINTAI;
        }

        //シフトデータ重複チェック
        if (!$this->selectIsNotOverlapShift($criteria)) {
            $this->logger->error(sprintf('シフト重複エラーのため処理不可：作成日時=%s, AspitID=%s', $criteria['CreateDateTime'], $criteria['AspitID']));
            return parent::KINTAI_COMMON_RESULT_CODE_ERROR_KEY_DUPLICATE;
        }

        //処理対象企業リスト取得
        try {
            $targetKigyoList = $this->selectKigyoList($criteria);
        } catch (AspitException $e) {
            return parent::KINTAI_COMMON_RESULT_CODE_ERROR_DATABASE;
        }

        //▼▼▼▼▼▼▼▼▼▼ 企業ループ開始 ▼▼▼▼▼▼▼▼▼▼
        foreach ($targetKigyoList as $keyKigyo) {

            //処理対象社員リスト取得
            try {
                $targetShainList = $this->selectShainList($criteria, $keyKigyo["企業CD"]);
            } catch (AspitException $e) {
                return parent::KINTAI_COMMON_RESULT_CODE_ERROR_DATABASE;
            }
            //▽▽▽▽▽▽▽▽▽▽ 社員ループ開始 ▽▽▽▽▽▽▽▽▽▽
            foreach ($targetShainList as $keyShain) {

                //処理対象年月日リスト取得
                try {
                    $targetNengappiList = $this->selectNengappiList($criteria, $keyKigyo["企業CD"], $keyShain["社員CD"]);
                } catch (AspitException $e) {
                    return parent::KINTAI_COMMON_RESULT_CODE_ERROR_DATABASE;
                }

                //∵∵∵∵∵∵∵∵∵∵ 年月日ループ開始 ∵∵∵∵∵∵∵∵∵∵
                foreach ($targetNengappiList as $keyNengappi => $valueNengappi) {

                    //TODO:年月日情報設定

                    //TODO:ワークデータ登録処理実行
                    //対象データ取得
                    try {
                        $targetShiftDataList = $this->selectShiftDataList($criteria);
                    } catch (AspitException $e) {
                        return parent::KINTAI_COMMON_RESULT_CODE_ERROR_DATABASE;
                    }
                    $this->logger->debug('警告回避用：' . $targetShiftDataList);//TODO:消去予定メモ

                }
                //∴∴∴∴∴∴∴∴∴∴ 年月日ループ終了 ∴∴∴∴∴∴∴∴∴∴

            }
            //△△△△△△△△△△  社員ループ終了 △△△△△△△△△△

        }
        //▲▲▲▲▲▲▲▲▲▲ 企業ループ終了 ▲▲▲▲▲▲▲▲▲▲

        //TODO:トランザクション終了
        return parent::KINTAI_COMMON_RESULT_CODE_FINISH;
    }

    /**
     * 「WE_ｼﾌﾄﾃﾞｰﾀ更新F」リストデータ存在チェック処理。
     * @return bool
     * @param PersonalCostCriteria $criteria 検索条件
     *                                       ['CreateDateTime'      =>'作成日時',
     *                                       'AspitID'          =>'AspitID',
     *                                       'KigyoCode'        =>'企業CD',
     *                                       'ShainCode'        =>'社員CD',
     *                                       'Nengappi'         =>'年月日']
     * @throws AspitException DBエラー発生時
     */
    private function selectExistsTargetData(PersonalCostCriteria $criteria): bool
    {
        if (true) {
            throw new AspitDatabaseUnexpectedException('今回はシフトは未実装');
        }
        //SQL構築
        $sqlWhere = self::createSQLCriteriaWhereForWork($criteria); //共通Where句を取得
        $sql = <<<SQL
SELECT TOP 1 企業CD
  FROM [aspit].[dbo].[WE_ｼﾌﾄﾃﾞｰﾀ更新F] AS WE_ｼﾌﾄﾃﾞｰﾀ更新F
  WHERE 1 = 1
  {$sqlWhere}
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        self::createParameterCriteriaWhereForWork($stmt, $criteria); //共通W条件句のパラメータ追加
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * シフトデータ重複チェック。
     * @return bool 重複の場合 false
     * @param PersonalCostCriteria $criteria 検索条件
     *                                       ['CreateDateTime'      =>'作成日時',
     *                                       'AspitID'          =>'AspitID',
     *                                       'KigyoCode'        =>'企業CD',
     *                                       'ShainCode'        =>'社員CD',
     *                                       'Nengappi'         =>'年月日']
     * @throws AspitException DBエラー発生時
     */
    private function selectIsNotOverlapShift(PersonalCostCriteria $criteria): bool
    {
        if (true) {
            throw new AspitDatabaseUnexpectedException('今回はシフトは未実装');
        }

        //SQL構築
        $sqlWhere = self::createSQLCriteriaWhereForWork($criteria); //共通Where句を取得
        $sql = <<<SQL
SELECT DISTINCT 企業CD, 社員CD, 年月日, 出勤時間, 退勤時間
  FROM [aspit].[dbo].[WE_ｼﾌﾄﾃﾞｰﾀ更新F] AS WE_ｼﾌﾄﾃﾞｰﾀ更新F
  WHERE 1 = 1
  {$sqlWhere}
 ORDER BY 企業CD, 社員CD, 年月日, 出勤時間
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        self::createParameterCriteriaWhereForWork($stmt, $criteria); //共通W条件句のパラメータ追加
        //存在チェック

        try {
            $result = $stmt->selectArrayData();
            for ($idx = 0; $idx < count($result); $idx++) {
                if ($idx > 0) {
                    //直前データと企業CD・社員CD・年月日が同じ場合
                    if ($result[$idx - 1]["企業CD"] === $result[$idx]["企業CD"]
                        && $result[$idx - 1]["社員CD"] === $result[$idx]["社員CD"]
                        && $result[$idx - 1]["年月日"] === $result[$idx]["年月日"]) {

                        //直前の退勤時間と今回の出勤時間がかぶっていないかチェック
                        if ($result[$idx - 1]["退勤時間"] > $result[$idx]["出勤時間"]) {
                            return false;
                        }
                    }

                }
            }
            return true;
        } catch (AspitException $e) {
            return false;
        }


    }

    /**
     * 処理対象企業リストを取得する
     *
     * @param PersonalCostCriteria $criteria 検索条件
     *                                       ['CreateDateTime'      =>'作成日時',
     *                                       'AspitID'          =>'AspitID',
     *                                       'KigyoCode'        =>'企業CD',
     *                                       'ShainCode'        =>'社員CD',
     *                                       'Nengappi'         =>'年月日']
     * @return array 企業リスト
     * @throws AspitException DBエラー発生時
     */
    private function selectKigyoList(PersonalCostCriteria $criteria): array
    {
        if (true) {
            throw new AspitDatabaseUnexpectedException('今回はシフトは未実装');
        }
        //SQL構築
        $sqlWhere = self::createSQLCriteriaWhereForWork($criteria); //共通Where句を取得
        $sql = <<<SQL
SELECT DISTINCT
       WE_ｼﾌﾄﾃﾞｰﾀ更新F.企業CD
  FROM [aspit].[dbo].[WE_ｼﾌﾄﾃﾞｰﾀ更新F] AS WE_ｼﾌﾄﾃﾞｰﾀ更新F
  WHERE 1 = 1
{$sqlWhere}
 ORDER BY 企業CD
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        self::createParameterCriteriaWhereForWork($stmt, $criteria); //共通W条件句のパラメータ追加

        return $stmt->selectArrayData();

    }

    /**
     * 処理対象社員リストを取得する
     *
     * @param PersonalCostCriteria $criteria           検索条件
     *                                                 ['CreateDateTime'      =>'作成日時',
     *                                                 'AspitID'          =>'AspitID',
     *                                                 'KigyoCode'        =>'企業CD',
     *                                                 'ShainCode'        =>'社員CD',
     *                                                 'Nengappi'         =>'年月日']
     * @param string               $kigyoCodeListValue 企業リスト内企業CD
     * @return array 社員リスト
     * @throws AspitException DBエラー発生時
     */
    private function selectShainList(PersonalCostCriteria $criteria, string $kigyoCodeListValue): array
    {
        if (true) {
            throw new AspitDatabaseUnexpectedException('今回はシフトは未実装');
        }
        //SQL構築
        $sqlWhere = self::createSQLCriteriaWhereForWork($criteria); //共通Where句を取得
        $sql = <<<SQL

SELECT DISTINCT
       WE_ｼﾌﾄﾃﾞｰﾀ更新F.社員CD
  FROM [aspit].[dbo].[WE_ｼﾌﾄﾃﾞｰﾀ更新F] AS WE_ｼﾌﾄﾃﾞｰﾀ更新F
  WHERE 1 = 1
{$sqlWhere}
   AND WE_ｼﾌﾄﾃﾞｰﾀ更新F.企業CD = :KigyoCodeLoopValue
 ORDER BY WE_ｼﾌﾄﾃﾞｰﾀ更新F.社員CD
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        self::createParameterCriteriaWhereForWork($stmt, $criteria); //共通W条件句のパラメータ追加

        $stmt->bindIntValue('KigyoCodeLoopValue', $kigyoCodeListValue);
        return $stmt->selectArrayData();

    }

    /**
     * 処理対象年月日リストを取得する
     *
     * @param PersonalCostCriteria $criteria           検索条件
     *                                                 ['CreateDateTime'      =>'作成日時',
     *                                                 'AspitID'          =>'AspitID',
     *                                                 'KigyoCode'        =>'企業CD',
     *                                                 'ShainCode'        =>'社員CD',
     *                                                 'Nengappi'         =>'年月日']
     * @param string               $kigyoCodeListValue 企業リスト内企業CD
     * @param string               $shainCodeListValue 社員リスト内社員CD
     * @return array 年月日リスト
     * @throws AspitException DBエラー発生時
     */
    private function selectNengappiList(PersonalCostCriteria $criteria, string $kigyoCodeListValue, string $shainCodeListValue): array
    {
        if (true) {
            throw new AspitDatabaseUnexpectedException('今回はシフトは未実装');
        }
        //SQL構築
        $sqlWhere = self::createSQLCriteriaWhereForWork($criteria); //共通Where句を取得
        $sql = <<<SQL
        
SELECT DISTINCT
       WE_ｼﾌﾄﾃﾞｰﾀ更新F.年月日
  FROM [aspit].[dbo].[WE_ｼﾌﾄﾃﾞｰﾀ更新F] AS WE_ｼﾌﾄﾃﾞｰﾀ更新F
  LEFT JOIN [aspit].[dbo].[M_祝祭日] AS M_祝祭日 WITH(NOLOCK)
    ON WE_ｼﾌﾄﾃﾞｰﾀ更新F.年月日 = M_祝祭日.年月日
  WHERE 1 = 1
{$sqlWhere}
   AND WE_ｼﾌﾄﾃﾞｰﾀ更新F.企業CD = :KigyoCodeLoopValue
   AND WE_ｼﾌﾄﾃﾞｰﾀ更新F.社員CD = :ShainCodeLoopValue
 ORDER BY WE_ｼﾌﾄﾃﾞｰﾀ更新F.年月日
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        self::createParameterCriteriaWhereForWork($stmt, $criteria); //共通W条件句のパラメータ追加

        $stmt->bindIntValue('KigyoCodeLoopValue', $kigyoCodeListValue);
        $stmt->bindIntValue('ShainCodeLoopValue', $shainCodeListValue);
        return $stmt->selectArrayData();

    }

    /**
     * シフトデータリストを取得する
     *
     * @param PersonalCostCriteria $criteria 検索条件
     *                                       ['CreateDateTime'      =>'作成日時',
     *                                       'AspitID'          =>'AspitID',
     *                                       'KigyoCode'        =>'企業CD',
     *                                       'ShainCode'        =>'社員CD',
     *                                       'Nengappi'         =>'年月日']
     * @return array シフトデータリスト
     * @throws AspitException DBエラー発生時
     */
    private function selectShiftDataList(PersonalCostCriteria $criteria): array
    {
        if (true) {
            throw new AspitDatabaseUnexpectedException('今回はシフトは未実装');
        }
        //SQL構築
        $sqlWhere = self::createSQLCriteriaWhereForWork($criteria); //共通W条件句を取得
        $sql = <<<SQL
SELECT 
       WE_ｼﾌﾄﾃﾞｰﾀ更新F.ｼﾌﾄ順
     , WE_ｼﾌﾄﾃﾞｰﾀ更新F.出勤時間
     , WE_ｼﾌﾄﾃﾞｰﾀ更新F.退勤時間
     , WE_ｼﾌﾄﾃﾞｰﾀ更新F.所属店舗CD
     , WE_ｼﾌﾄﾃﾞｰﾀ更新F.所属部署CD
     , M_所属店舗.業態CD AS 所属業態CD
     , M_所属店舗.FCｵｰﾅｰ企業CD AS 所属FCｵｰﾅｰ企業CD
     , WE_ｼﾌﾄﾃﾞｰﾀ更新F.店舗CD AS 応援店舗CD
     , WE_ｼﾌﾄﾃﾞｰﾀ更新F.部署CD AS 応援部署CD
     , M_店舗.業態CD AS 応援業態CD
     , M_店舗.FCｵｰﾅｰ企業CD AS 応援FCｵｰﾅｰ企業CD
     , WE_ｼﾌﾄﾃﾞｰﾀ更新F.勤務区分
  FROM [aspit].[dbo].[WE_ｼﾌﾄﾃﾞｰﾀ更新F] AS WE_ｼﾌﾄﾃﾞｰﾀ更新F
  LEFT JOIN [aspit].[dbo].[M_店舗] AS M_店舗 WITH(NOLOCK)
    ON WE_ｼﾌﾄﾃﾞｰﾀ更新F.企業CD = M_店舗.企業CD
   AND WE_ｼﾌﾄﾃﾞｰﾀ更新F.店舗CD = M_店舗.店舗CD
  LEFT JOIN [aspit].[dbo].[M_店舗] AS M_所属店舗 WITH(NOLOCK)
    ON WE_ｼﾌﾄﾃﾞｰﾀ更新F.企業CD = M_所属店舗.企業CD
   AND WE_ｼﾌﾄﾃﾞｰﾀ更新F.所属店舗CD = M_所属店舗.店舗CD
  WHERE 1 = 1
  {$sqlWhere}
 ORDER BY WE_ｼﾌﾄﾃﾞｰﾀ更新F.ｼﾌﾄ順
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        self::createParameterCriteriaWhereForWork($stmt, $criteria); //共通W条件句のパラメータ追加

        return $stmt->selectArrayData();

    }

    /**
     * ワークの共通W条件句を作成する
     * ※パラメータでは「createParameterCriteriaWhereForWork」を使用すること
     *
     * @param PersonalCostCriteria $criteria 検索条件
     *                                       ['CreateDateTime'      =>'作成日時',
     *                                       'AspitID'          =>'AspitID',
     *                                       'KigyoCode'        =>'企業CD',
     *                                       'ShainCode'        =>'社員CD',
     *                                       'Nengappi'         =>'年月日']
     * @return string 共通W条件句
     */
    private function createSQLCriteriaWhereForWork(PersonalCostCriteria $criteria): string
    {

        $sql = '';
        $sql .= 'AND WE_ｼﾌﾄﾃﾞｰﾀ更新F.作成日時 = :CreateDateTime ';
        //$sql .= 'AND WE_ｼﾌﾄﾃﾞｰﾀ更新F.AspitID    = :AspitID'; TODO:項目追加予定
        if ($criteria["kigyoCode"]) {
            $sql .= 'AND WE_ｼﾌﾄﾃﾞｰﾀ更新F.企業CD    = :KigyoCode ';
        }
        if ($criteria["shainCode"]) {
            $sql .= 'AND WE_ｼﾌﾄﾃﾞｰﾀ更新F.社員CD    = :ShainCode ';
        }
        if ($criteria["nengappi"]) {
            $sql .= 'AND WE_ｼﾌﾄﾃﾞｰﾀ更新F.年月日    = :Nengappi ';
        }
        $sql .= 'AND WE_ｼﾌﾄﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ    = 1 ';

        return $sql;
    }

    /**
     * createSQLCriteriaWhereForWorkで追加した条件句のパラメータを追加
     *
     * @param AspitStatement       &$stmt    パラメータ(戻り値)
     * @param PersonalCostCriteria $criteria 検索条件
     *                                       ['CreateDateTime'      =>'作成日時',
     *                                       'AspitID'          =>'AspitID',
     *                                       'KigyoCode'        =>'企業CD',
     *                                       'ShainCode'        =>'社員CD',
     *                                       'Nengappi'         =>'年月日']
     * @throws AspitException $valueがintの範囲（±約900京）内の整数でない場合
     */
    private function createParameterCriteriaWhereForWork(AspitStatement &$stmt, PersonalCostCriteria $criteria)
    {
        if (true) {
            throw new AspitDatabaseUnexpectedException('今回はシフトは未実装');
        }

        $stmt->bindStrValue('CreateDateTime', $criteria['CreateDateTime']);
        //$stmt->bindStrValue('AspitID', $criteria['AspitID']); TODO:項目追加予定
        try {
            if ($criteria["kigyoCode"]) {
                $stmt->bindIntValue('KigyoCode', $criteria['KigyoCode']);
            }
            if ($criteria["shainCode"]) {
                $stmt->bindIntValue('ShainCode', $criteria['ShainCode']);
            }
        } catch (AspitDatabaseArgumentException $e) {
            throw new AspitException($e->getMessage(), $e->getCode());
        }
        if ($criteria["nengappi"]) {
            $stmt->bindStrValue('Nengappi', $criteria['Nengappi']);
        }
        $stmt->bindStrValue('Nengappi', $criteria['ShiftDate']);

    }

}
