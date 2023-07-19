<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * 「変形労働基本設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 * @version  Rev 22.2.3  No.298 従業員ごとに変形労働(週・月)を設定したい（s-1137） 新規作成 by 松尾
 * @version  Rev 23.7.14  V2A9-753 残業時間算出の整合性向上の改修(s-1249) 新規作成 by 吉田
 */
class Tmfl20Dao extends BaseKintaiDao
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
     * [M_変形労働基本設定]を取得する
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データ無し時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectChangeWorkMaster(): array
    {
        $sql = <<<SQL
SELECT
  変形労働種別
  , 年開始月
  , 月開始日
  , 月変形適用開始日
  , 月変形適用終了日
  , 月所定時間設定区分
  , 留学生管理区分
  , ISNULL(週初曜日, -1) 週初曜日
  , 変形労働ﾊﾟﾀｰﾝ件数.件数 AS 変形労働ﾊﾟﾀｰﾝ件数
FROM M_変形労働基本設定 WITH (NOLOCK) 
  LEFT JOIN M_所定時間設定 WITH (NOLOCK) 
    ON M_所定時間設定.企業CD = M_変形労働基本設定.企業CD
    AND M_所定時間設定.業態CD = 0
    AND M_所定時間設定.店舗CD = 0
  LEFT JOIN (
    SELECT 
      企業CD
      , COUNT(*) AS 件数 
    FROM M_変形労働ﾊﾟﾀｰﾝ WITH(NOLOCK)
    GROUP BY 企業CD 
  ) 変形労働ﾊﾟﾀｰﾝ件数  
    ON M_変形労働基本設定.企業CD = 変形労働ﾊﾟﾀｰﾝ件数.企業CD 
WHERE
  M_変形労働基本設定.企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        return $stmt->selectFirstRow();
    }

    /**
     * 変形労働基本設定更新処理
     *
     * @param array  $data       更新対象データ配列
     * @param string $updateDate 更新日付
     * @return int 処理件数
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function updateChangeWorkSetting(array $data, string $updateDate)
    {
        //[M_変形労働基本設定]の存在チェック
        $existChangeWorkMaster = $this->selectExistChangeWorkMaster();
        if ($existChangeWorkMaster) {
            //TODO:履歴の登録処理を呼ぶ。by吉田
            //[M_履歴_変形労働基本設定]の登録処理
            $count = $this->insertHistoryChangeWorkMaster($updateDate);
            //[M_変形労働基本設定]の更新処理
            $count += $this->updateChangeWorkMaster($data, $updateDate);
        } else {
            //[M_変形労働基本設定]の登録処理
            $count = $this->insertChangeWorkMaster($data, $updateDate);
        }
        return $count;
    }

    /**
     * [M_変形労働基本設定]の存在チェックを行う
     *
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function selectExistChangeWorkMaster(): bool
    {
        $sql = <<<SQL
SELECT *
FROM M_変形労働基本設定 WITH (NOLOCK) 
WHERE 企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_変形労働基本設定]の登録処理。
     *
     * @param array  $data       更新対象データ配列
     * @param string $updateDate 更新日付
     * @return int 処理件数
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function insertChangeWorkMaster(array $data, string $updateDate)
    {
        $sql = <<<SQL
INSERT INTO M_変形労働基本設定 (
企業CD
, 変形労働種別
, 年開始月
, 月開始日
, 月変形適用開始日
, 月変形適用終了日
, 月所定時間設定区分
, 留学生管理区分
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :changeWorkType
, :yearStartMonth
, :monthStartDay
, :changeApplyDateFrom
, :changeApplyDateTo
, :MonthlyLimitTimeSettingKubun
, :kanriKubun
, :userId
, :updateDate
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('changeWorkType', $data['changeWorkType']);
        $stmt->bindIntValue('yearStartMonth', $data['yearStartMonth']);
        $stmt->bindIntValue('monthStartDay', $data['monthStartDay']);
        $stmt->bindStrValue('changeApplyDateFrom', $data['changeApplyDateFrom']);
        $stmt->bindStrValue('changeApplyDateTo', $data['changeApplyDateTo']);
        $stmt->bindStrValue('MonthlyLimitTimeSettingKubun', $data['MonthlyLimitTimeSettingKubun']);
        $stmt->bindIntValue('kanriKubun', $data['kanriKubun']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDate', $updateDate);
        //sql実行
        return $stmt->executeSql();
    }

    /**
     * [M_変形労働基本設定]の更新処理。
     *
     * @param array  $data       更新対象データ配列
     * @param string $updateDate 更新日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function updateChangeWorkMaster(array $data, string $updateDate): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_変形労働基本設定 SET
変形労働種別 = :changeWorkType
, 年開始月 = :yearStartMonth
, 月開始日 = :monthStartDay
, 月変形適用開始日 = :changeApplyDateFrom
, 月変形適用終了日 = :changeApplyDateTo
, 月所定時間設定区分 = :MonthlyLimitTimeSettingKubun
, 留学生管理区分 = :kanriKubun
, ﾕｰｻﾞID = :userId
, 更新日付 = :updateDate
WHERE 企業CD = :kigyoCode
SQL;
        //月所定時間設定区分の更新は、変形労働種別が月変形の場合のみ
        if ($data['changeWorkType'] !== '3') {
            $search = ', 月所定時間設定区分 = :MonthlyLimitTimeSettingKubun';
            $replace = '';
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('changeWorkType', $data['changeWorkType']);
        $stmt->bindIntValue('yearStartMonth', $data['yearStartMonth']);
        $stmt->bindIntValue('monthStartDay', $data['monthStartDay']);
        $stmt->bindStrValue('changeApplyDateFrom', $data['changeApplyDateFrom']);
        $stmt->bindStrValue('changeApplyDateTo', $data['changeApplyDateTo']);
        if ($data['changeWorkType'] === '3') {
            $stmt->bindIntValue('MonthlyLimitTimeSettingKubun', $data['MonthlyLimitTimeSettingKubun']);
        }
        $stmt->bindIntValue('kanriKubun', $data['kanriKubun']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDate', $updateDate);
        //UPDATE実行
        return $stmt->executeSql();
    }

    //TODO:M_履歴_変形労働基本設定に登録する処理を追加 by吉田

    /**
     * [M_履歴_変形労働基本設定]の登録処理。
     *
     * @param string $updateDate 更新日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertHistoryChangeWorkMaster(string $updateDate): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_履歴_変形労働基本設定] (
  [変更日付]
  , [企業CD]
  , [変形労働種別]
  , [年開始月]
  , [月開始日]
  , [月変形適用開始日]
  , [月変形適用終了日]
  , [月所定時間設定区分]
  , [留学生管理区分]
  , [ﾕｰｻﾞID]
  , [更新日付]
 )
 SELECT
   :updateDate AS 変更日付
   , [企業CD]
   , [変形労働種別]
   , [年開始月]
   , [月開始日]
   , [月変形適用開始日]
   , [月変形適用終了日]
   , [月所定時間設定区分]
   , [留学生管理区分]
   , [ﾕｰｻﾞID]
   , [更新日付]
 FROM [M_変形労働基本設定] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('updateDate', $updateDate);
        //INSERT実行
        return $stmt->executeSql();
    }
}
