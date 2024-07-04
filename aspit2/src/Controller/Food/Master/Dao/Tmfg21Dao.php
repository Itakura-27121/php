<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxDaibunruiDao;
use App\Controller\Food\Api\Dao\SelectboxFcOwnerTenpoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「端数設定画面」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
class Tmfg21Dao extends BaseAspitFoodDao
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
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * FCｵｰﾅｰリストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistFcOwnerList(array $criteria): bool
    {
        $dao = new SelectboxFcOwnerTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 仕入先リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShiiresakiList(array $criteria): bool
    {
        $dao = new SelectboxShiiresakiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 大分類リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistDaibunruiList(array $criteria): bool
    {
        $dao = new SelectboxDaibunruiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    //endregion


    //region loadMeisaiメソッドでの利用を想定したメソッド群

    /**
     * [M_店舗仕入単価端数設定]データを取得処理（ページネーションあり）。
     *
     *
     * @param PagingItem $pagingData  ページネーション用
     * @param array      $requestData リクエストデータ
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(PagingItem $pagingData, array $requestData): PagingItem
    {
        // 明細レコード取得用SQLの構築
        $meisai_select = "";
        $params = [];
        switch ($requestData['hasuSettingTani']) {
            case '1';  //--- 企業単位
                $meisai_select .= ' select';
                $meisai_select .= '     M_企業.企業CD';
                $meisai_select .= '     ,isnull( FCｵｰﾅｰ企業CD , 0 ) as FCｵｰﾅｰ企業CD';
                $meisai_select .= '     ,企業略称';
                $meisai_select .= '     ,端数桁数';
                $meisai_select .= '     ,端数処理区分';
                $meisai_select .= ' from';
                $meisai_select .= '     M_企業';
                $meisai_select .= '     left join';
                $meisai_select .= '    (';
                $meisai_select .= '        select';
                $meisai_select .= '            *';
                $meisai_select .= '        from';
                $meisai_select .= '            M_店舗仕入単価端数設定';
                $meisai_select .= '        where';
                $meisai_select .= '                企業CD = :kigyoCode_00';
                $params['kigyoCode_00'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
                $meisai_select .= '            and FCｵｰﾅｰ企業CD = 0';
                $meisai_select .= '    )';
                $meisai_select .= '    WK_端数設定';
                $meisai_select .= '     on';
                $meisai_select .= '         M_企業.企業CD = WK_端数設定.企業CD';
                $meisai_select .= ' where';
                $meisai_select .= '         M_企業.企業CD = :kigyoCode_01';
                $params['kigyoCode_01'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];

                switch ($requestData['hasuSettingExists']) {
                    case 9;  //--- 全て
                        break;
                    case 0;  //--- 未設定
                        $meisai_select .= ' and (端数桁数 is Null';
                        $meisai_select .= '  or  端数処理区分 is Null)';
                        break;
                    case 1;  //--- 設定済
                        $meisai_select .= ' and (端数桁数 is Not Null';
                        $meisai_select .= '  or  端数処理区分 is Not Null)';
                        break;
                }
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';

                break;
            case 2;  //--- FC単位
                $meisai_select .= ' select';
                $meisai_select .= '     WK_店舗.企業CD as ログイン企業CD';
                $meisai_select .= '     ,WK_店舗.FCｵｰﾅｰ企業CD';
                $meisai_select .= '     ,企業略称';
                $meisai_select .= '     ,端数桁数';
                $meisai_select .= '     ,端数処理区分';
                $meisai_select .= ' from';
                $meisai_select .= '     (';
                $meisai_select .= '         SELECT';
                $meisai_select .= '             WK_選択店舗.企業CD';
                $meisai_select .= '             ,FCｵｰﾅｰ企業CD';
                $meisai_select .= '             ,FC区分';
                $meisai_select .= '         FROM';
                $meisai_select .= '     (';
                $meisai_select .= $this->getSelectedTenpoSubQuery($requestData['fcmode'], TenpoKubun::TENPO, $requestData['baseDate'], 'prefix');
                $meisai_select .= '             ) WK_選択店舗';
                $meisai_select .= '             left join';
                $meisai_select .= '             M_店舗';
                $meisai_select .= '             on';
                $meisai_select .= '                 WK_選択店舗.企業CD = M_店舗.企業CD';
                $meisai_select .= '             and WK_選択店舗.店舗CD = M_店舗.店舗CD';
                $meisai_select .= '     where';
                $meisai_select .= '             FC区分 = 1';
                $meisai_select .= '         AND FCｵｰﾅｰ企業CD > 0';
                if ($requestData['fcOwner'][0] <> '0') {
                    $parameterList = [];
                    $i = 0;
                    foreach ($requestData['fcOwner'] as $item) {
                        $suffix = sprintf('%04d', $i);
                        $parameterList[] = ':fcOwner_' . $suffix;
                        $params['fcOwner_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                        $i++;
                    }
                    $meisai_select .= '         AND M_店舗.FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
                }
                $meisai_select .= '         group by';
                $meisai_select .= '             WK_選択店舗.企業CD';
                $meisai_select .= '             ,FCｵｰﾅｰ企業CD';
                $meisai_select .= '             ,FC区分';
                $meisai_select .= '     )';
                $meisai_select .= '     WK_店舗';
                $meisai_select .= '     left join';
                $meisai_select .= '     M_企業';
                $meisai_select .= '     on';
                $meisai_select .= '         WK_店舗.FCｵｰﾅｰ企業CD = M_企業.企業CD';
                $meisai_select .= '     left join';
                $meisai_select .= '     M_店舗仕入単価端数設定';
                $meisai_select .= '     on';
                $meisai_select .= '         WK_店舗.企業CD = M_店舗仕入単価端数設定.企業CD';
                $meisai_select .= '     and WK_店舗.FCｵｰﾅｰ企業CD = M_店舗仕入単価端数設定.FCｵｰﾅｰ企業CD';

                switch ($requestData['hasuSettingExists']) {
                    case 9;  //--- 全て
                        break;
                    case 0; //--- 未設定
                        $meisai_select .= ' where (端数桁数 is Null';
                        $meisai_select .= ' or  端数処理区分 is Null)';
                        break;
                    case 1;  //--- 設定済
                        $meisai_select .= ' where (端数桁数 is Not Null';
                        $meisai_select .= ' or  端数処理区分 is Not Null)';
                        break;
                }
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [ログイン企業CD],[FCｵｰﾅｰ企業CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';

                break;
        }

        //SQL構築(件数取得)
        $sql = <<<PARTS
WITH unNumberedRows AS (
 __MEISAI_SELECT__
 )
 SELECT count(*)
 FROM NumberedRows
PARTS;
        $sql = str_replace('__MEISAI_SELECT__', $meisai_select, $sql);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindIntValue($key, $value['value']);
        }

        if ($requestData['hasuSettingTani'] === '2') {
            $this->bindSelectedTenpoValue($stmt, $requestData['fcmode'], TenpoKubun::TENPO, $requestData['baseDate'], 'prefix');
        }

        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = 'WITH unNumberedRows AS (';
        $sql .= ' __MEISAI_SELECT__';
        $sql .= ' )';
        $sql .= ' SELECT * ';
        $sql .= ' FROM NumberedRows ';
        $sql .= ' WHERE [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo ';
        $sql .= ' ORDER BY [行番号] ';

        $sql = str_replace('__MEISAI_SELECT__', $meisai_select, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindIntValue($key, $value['value']);
        }
        if ($requestData['hasuSettingTani'] === '2') {
            $this->bindSelectedTenpoValue($stmt, $requestData['fcmode'], TenpoKubun::TENPO, $requestData['baseDate'], 'prefix');
        }

        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();


        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion


    //region loadLayerInsertメソッドでの利用を想定メソッド
    /**
     * 設定リストの取得処理。
     *TODO loadLayerInsertで使うとこに移動
     * @param array $requestData 画面からのリクエストデータ
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(array $requestData): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
 端数桁数
,端数処理区分
  FROM [M_店舗仕入単価端数設定] WITH(NOLOCK)
 WHERE 企業CD = :kigyoCode
   AND FCｵｰﾅｰ企業CD = :fcOwnerCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcOwnerCode', $requestData['fcOwnerCode']);

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    //endregion

    //region insertメソッドでの利用を想定メソッド
    /**
     * 更新処理。
     *
     * @param array  $requestData    登録レイヤ画面からのリクエストデータ
     * @param string $updateDateTime 更新日付
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData, string $updateDateTime): int
    {
        //事前削除
        $this->deleteMasterTable($requestData);
        //INSERT実行
        return $this->insertMasterTable($requestData, $updateDateTime);
    }

    /**
     * 削除処理。
     *
     *
     * @param array $requestData 登録レイヤ画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteRecord(array $requestData)
    {
        //削除処理
        $this->deleteMasterTable($requestData);

    }

    /**
     * [M_店舗仕入単価端数設定]の削除処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMasterTable(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE
FROM
    M_店舗仕入単価端数設定
WHERE
    企業CD = :kigyoCode
    AND FCｵｰﾅｰ企業CD = :fcOwnerCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcOwnerCode', $requestData['fcOwnerCode']);
        //SQL実行
        $stmt->executeSql();
    }


    /**
     * [M_店舗仕入単価端数設定]の登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMasterTable(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT
INTO M_店舗仕入単価端数設定(
    企業CD
    , FCｵｰﾅｰ企業CD
    , 端数桁数
    , 端数処理区分
    , ﾕｰｻﾞID
    , 更新日付
)
VALUES (
    :kigyoCode
    , :fcOwnerCode
    , :hasuDigit
    , :hasuShoriKubun
    , :logonUserId
    , :updateDateTime
)

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcOwnerCode', $requestData['fcOwnerCode']);
        $stmt->bindIntValue('hasuDigit', $requestData['hasuDigit']);
        $stmt->bindIntValue('hasuShoriKubun', $requestData['hasuShoriKubun']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }
    //endregion

}
