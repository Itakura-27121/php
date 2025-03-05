<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kintai;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;

/**
 * タイムレコーダー機能の打刻処理の共通基底Dao。
 *
 * BaseDakokuControllerからのみ使用される想定。
 * ２つのタイムレコーダー
 * ・TBF230_Webタイムレコーダー
 * ・ABV060_ローカルタイムレコーダー
 * の打刻処理で共通なDBアクセス処理をまとめて実装する。
 *
 * 案件「V2A9-1094 勤怠打刻の反映処理改修の件（s-1357）」で導入したクラスで、
 * Tbf230Dao及び、TimeRecorderDaoから処理を移植。
 *
 * @category Controller
 * @version  Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） by 吉村
 */
class BaseDakokuDao extends KintaiDao
{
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
     * 二重打刻検出のための、[L_タイムレコーダー打刻管理]レコード有無取得処理
     *
     * @param string $kigyoCode                作業ユーザ企業CD
     * @param string $employeeCode             選択した従業員の社員CD
     * @param string $selectedEmployeeDateTime 従業員選択時のシステム日時
     * @return bool 処理済みフラグ＝0のレコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsLTimeRecorderForValidate(string $kigyoCode, string $employeeCode, string $selectedEmployeeDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [L_タイムレコーダー打刻管理] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [処理開始日時] = :startDateTime
 AND [処理済みフラグ] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('startDateTime', $selectedEmployeeDateTime);

        return $stmt->selectExistData();
    }

    /**
     * [L_タイムレコーダー打刻管理].[処理済みフラグ]の更新処理
     *
     * @param string $kigyoCode                作業ユーザ企業CD
     * @param string $employeeCode             選択した従業員の社員CD
     * @param string $selectedEmployeeDateTime 従業員選択時のシステム日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateLTimeRecorderForValidate(string $kigyoCode, string $employeeCode, string $selectedEmployeeDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_タイムレコーダー打刻管理] SET
 [処理済みフラグ] = 1
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [処理開始日時] = :selectDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('selectDateTime', $selectedEmployeeDateTime);

        //UPDATE実行
        $stmt->executeSql();
    }

}
