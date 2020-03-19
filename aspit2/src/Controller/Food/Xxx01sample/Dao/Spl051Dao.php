<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「ポップアップ画面（明細無し）」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・以下のURLを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239310 - コーディング規約/SQL
 *
 * @category DataAccessObject
 * @version  Rev YY.M.D   No.nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */
class Spl051Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したサンプルメソッド群

    /**
     * 店舗リストの存在チェック処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria)
    {
        //TODO: このサンプルのようにＤＡＯから他のＤＡＯのメソッドを呼んでもよい。
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 設定リストの取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        //TODO: 以下はログオン毎に1レコードになる値を取得するSQLのサンプルです
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_仕入先].[FDB使用区分]
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_仕入先] WITH(NOLOCK)
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_仕入先].[仕入先CD] = :kigyoCode
SQL;
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_企業].[決算日]
,[M_企業].[月度ﾌﾗｸﾞ]
,[M_企業修正].[終了店舗表示期間]
,CASE WHEN EXISTS (SELECT * FROM [M_中分類] WITH(NOLOCK) WHERE [M_中分類].[企業CD] = [M_企業].[企業CD])
 THEN 1
 ELSE 0
 END AS 中分類有無
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_企業] WITH(NOLOCK)
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [M_企業].[企業CD]
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_企業].[企業CD] = :kigyoCode
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [Z_プロトタイプ用]のレコード取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $code コード
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectRecord(string $code): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [Z_プロトタイプ用].[プロトタイプCD]
,[Z_プロトタイプ用].[プロトタイプ名称]
,[Z_プロトタイプ用].[プロトタイプ区分]
,[Z_プロトタイプ用].[プロトタイプ数量]
,[Z_プロトタイプ用].[プロトタイプ倍率]
,[Z_プロトタイプ用].[プロトタイプファイル名]
  FROM [Z_プロトタイプ用] WITH(NOLOCK)
 WHERE [Z_プロトタイプ用].[プロトタイプCD] = :code
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('code', $code);

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //デフォルト値を返す
            return [
                'プロトタイプCD'    => '',
                'プロトタイプ名称'    => '',
                'プロトタイプ区分'    => '',
                'プロトタイプ数量'    => '',
                'プロトタイプ倍率'    => '',
                'プロトタイプファイル名' => ''
            ];
        }
    }
    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド
    /**
     * [Z_プロトタイプ用]のレコード更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ設定].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_プロトタイプ用] SET
 [プロトタイプ名称] = :name
,[プロトタイプ区分] = :kubun
,[プロトタイプ数量] = :amount
,[プロトタイプ倍率] = :rate
,[プロトタイプファイル名] = :fileName
,[ﾕｰｻﾞID] = :logonUserId
,[更新日付] = :updateDateTime
 WHERE [プロトタイプCD] = :code
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('name', $requestData['name']);
        $stmt->bindIntValue('kubun', $requestData['kubun']);
        $stmt->bindIntValue('amount', $requestData['amount']);
        $stmt->bindDecValue('rate', $requestData['rate']);
        $stmt->bindStrValue('fileName', $requestData['fileName']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('code', $requestData['code']);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    //region deleteメソッドでの利用を想定したサンプルメソッド
    /**
     * [Z_プロトタイプ用]のレコード削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteRecord(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[Z_プロトタイプ用]
WHERE [dbo].[Z_プロトタイプ用].[プロトタイプCD] = :code
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('code', $requestData['code']);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion
}
