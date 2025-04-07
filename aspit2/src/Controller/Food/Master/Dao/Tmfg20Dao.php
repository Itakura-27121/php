<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;

/**
 * 「店舗価格マスタ」画面のDAOクラス。
 *
 *
 * @category DataAccessObject
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 * @version  Rev 24.12.25  help-13032 店舗価格マスタ複写のタイムアウト, help-13047 店舗価格マスタ検索エラー by 中間
 */
class Tmfg20Dao extends BaseAspitFoodDao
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
     * 企業リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoList(array $criteria): bool
    {
        $dao = new SelectboxKigyoDao($this->info);
        return $dao->selectExistList($criteria);
    }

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

    //endregion

    //region 明細表示（ワークテーブルの操作関連のサンプルメソッド群）

    /**
     * 明細データ取得処理（ページネーションあり）。
     *
     * @param PagingItem $pagingData  ページネーション用
     * @param array      $requestData リクエストデータ
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(PagingItem $pagingData, array $requestData): PagingItem
    {
        $priceSettingTaniFlg = 0;
        //価格設定単位
        define("PRICE_SETTING_TANI_1", 1);  //--- FC
        define("PRICE_SETTING_TANI_2", 2);  //--- 店舗
        define("PRICE_SETTING_TANI_3", 3);  //--- FC＋仕入先
        define("PRICE_SETTING_TANI_4", 4); //--- 店舗＋仕入先
        define("PRICE_SETTING_TANI_5", 5);  //--- FC＋大分類
        define("PRICE_SETTING_TANI_6", 6);  //--- 店舗＋大分類
        define("PRICE_SETTING_TANI_7", 7);  //--- FC＋食材
        define("PRICE_SETTING_TANI_8", 8);  //--- 店舗＋食材
        define("PRICE_SETTING_TANI_9", 9);  //--- FC＋仕入先＋大分類
        define("PRICE_SETTING_TANI_10", 10); //--- 店舗＋仕入先＋大分類
        define("PRICE_SETTING_TANI_11", 11); //--- FC＋仕入先＋食材
        define("PRICE_SETTING_TANI_12", 12); //--- 店舗＋仕入先＋食材
        define("PRICE_SETTING_TANI_13", 13); //--- FC＋大分類＋食材
        define("PRICE_SETTING_TANI_14", 14); //--- 店舗＋大分類＋食材
        define("PRICE_SETTING_TANI_15", 15); //--- FC＋仕入先＋大分類＋食材
        define("PRICE_SETTING_TANI_16", 16); //--- 店舗＋仕入先＋大分類＋食材

        //■価格設定単位の判断
        switch ($requestData['priceSettingTani']) {
            case 1;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_1;        //--- FC
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_5;        //--- FC＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_7;        //--- FC＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_13;      //--- FC＋大分類＋食材
                }
                break;
            case 2;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_3;        //--- FC＋仕入先
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_9;        //--- FC＋仕入先＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_11;       //--- FC＋仕入先＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_15;       //--- FC＋仕入先＋大分類＋食材
                }
                break;
            case 3;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_2;        //--- 店舗
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_6;        //--- 店舗＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_8;        //--- 店舗＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_14;       //--- 店舗＋大分類＋食材
                }
                break;
            case 4;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_4;        //--- 店舗＋仕入先
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_10;       //--- 店舗＋仕入先＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_12;       //--- 店舗＋仕入先＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_16;       //--- 店舗＋仕入先＋大分類＋食材
                }
                break;
        }

        // 明細レコード取得用SQLの構築
        $meisai_select = "";
        $params = [];
        $orderByList = [];

        switch ($priceSettingTaniFlg) {
            case 1;                                 // FC
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD'];
                break;
            case 2;                                // 店舗
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $orderByList = ['企業CD', '店舗CD'];
                break;
            case 3;                                 // FC＋仕入先
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '仕入先CD'];
                break;
            case 4;                              // 店舗＋仕入先
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $orderByList = ['企業CD', '店舗CD', '仕入先CD'];
                break;
            case 5;     // FC＋大分類
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '大分類CD'];
                break;
            case 6;                                 // 店舗＋大分類
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $orderByList = ['企業CD', '店舗CD', '大分類CD'];
                break;
            case 7;                                  // FC＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '企業食材CD'];
                break;
            case 8;                                  // 店舗＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', '店舗CD', '企業食材CD'];
                break;
            case 9;                                 // FC＋仕入先＋大分類
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '仕入先CD', '大分類CD'];
                break;
            case 10;                                 // 店舗＋仕入先＋大分類
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $orderByList = ['企業CD', '店舗CD', '仕入先CD', '大分類CD'];
                break;
            case 11;                                 // FC＋仕入先＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '仕入先CD', '企業食材CD'];
                break;
            case 12;                                 // 店舗＋仕入先＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', '店舗CD', '仕入先CD', '企業食材CD'];
                break;
            case 13;                                // FC＋大分類＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '大分類CD', '企業食材CD'];
                break;
            case 14;                                 // 店舗＋大分類＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', '店舗CD', '大分類CD', '企業食材CD'];
                break;
            case 15;                                // FC＋仕入先＋大分類＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '仕入先CD', '大分類CD', '企業食材CD'];
                break;
            case 16;                                 // 店舗＋仕入先＋大分類＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', '店舗CD', '仕入先CD', '大分類CD', '企業食材CD'];

                break;
        }
        //SQL構築
        $sql = ' SELECT ';
        $sql .= '     単位NO';
        $sql .= '     ,企業CD';
        if ($requestData['priceSettingTani'] < 3) {
            $sql .= '     ,FCｵｰﾅｰ企業CD';
        } else {
            $sql .= '     ,店舗CD';
        }
        $sql .= '     ,仕入先CD';
        $sql .= '     ,大分類CD';
        $sql .= '     ,企業食材CD';
        $sql .= '     ,名称';
        $sql .= '     ,規格';
        $sql .= '     ,マスタ単価';
        $sql .= '     ,新単価開始日';
        $sql .= '     ,新マスタ単価';
        $sql .= '     ,取扱開始日';
        $sql .= '     ,現_UP率';
        $sql .= '     ,現_UP額';
        $sql .= '     ,現_適用後単価';
        $sql .= '     ,新_開始日';
        $sql .= '     ,新_UP率';
        $sql .= '     ,新_UP額';
        $sql .= '     ,新_適用後単価';
        $sql .= '     ,FC_店舗名';
        $sql .= '     ,仕入先略称';
        $sql .= '     ,大分類名称';
        $sql .= ' FROM ( ' . $meisai_select . ' ) AS WK_Meisai';
        $sql .= ' ORDER BY ' . implode(',', $orderByList);

        $priceSettingTaniFlg_FCOwner = [1, 3, 5, 7, 9, 11, 13, 15];

        //プリペアドステートメント（※タイムアウトを180秒に指定）
        $stmt = $this->prepare($sql, 180);

        foreach ($params as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }

        if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
            //createSqlMeisai_FCOwnerの分
            $this->bindSelectedTenpoValue($stmt, $requestData['fcmode'], TenpoKubun::TENPO, $requestData['baseDate'], 'prefix');
        }

        $pagingData = $stmt->selectPageData($pagingData);

        if ($pagingData->total === 0) {
            return $pagingData;
        } elseif ($pagingData->total > 1000) {
            return $pagingData;
        }

        //表示用データ
        $sql = ' SELECT ';
        $sql .= '     単位NO';
        $sql .= '     ,企業CD';
        if ($requestData['priceSettingTani'] < 3) {
            $sql .= '     ,FCｵｰﾅｰ企業CD';
        } else {
            $sql .= '     ,店舗CD';
        }
        $sql .= '     ,仕入先CD';
        $sql .= '     ,大分類CD';
        $sql .= '     ,企業食材CD';
        $sql .= '     ,名称';
        $sql .= '     ,規格';
        $sql .= '     ,マスタ単価';
        $sql .= '     ,新単価開始日';
        $sql .= '     ,新マスタ単価';
        $sql .= '     ,取扱開始日';
        $sql .= '     ,現_UP率';
        $sql .= '     ,現_UP額';
        $sql .= '     ,現_適用後単価';
        $sql .= '     ,新_開始日';
        $sql .= '     ,新_UP率';
        $sql .= '     ,新_UP額';
        $sql .= '     ,新_適用後単価';
        $sql .= '     ,FC_店舗名';
        $sql .= '     ,仕入先略称';
        $sql .= '     ,大分類名称';
        $sql .= ' FROM ( ' . $meisai_select . ' ) AS WK_Meisai';
        $sql .= " WHERE '__TENPO_FC__'";
        $sql .= " OR '__SHIIRESAKI__'";
        $sql .= " OR '__DAIBUNRUI__'";
        $sql .= ' ORDER BY ' . implode(',', $orderByList);


        // ページングデータの先頭行が店舗でもFCｵｰﾅｰでもない場合に上位情報取得
        if (!($pagingData->data[0]['単位NO'] === '1' or $pagingData->data[0]['単位NO'] === '2')) {

            $priceSettingTaniFlg_Shiiresaki = [3, 4, 9, 10, 11, 12, 15, 16];
            $priceSettingTaniFlg_Daibunrui = [5, 6, 9, 10, 13, 14, 15, 16];

            if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
                //FCｵｰﾅｰ情報取得条件
                $sql = str_replace("WHERE '__TENPO_FC__'", "WHERE (単位NO = 1 AND FCｵｰﾅｰ企業CD = :headerFcOwner_00)", $sql);
                $params['headerFcOwner_00'] = ['type' => 'int', 'value' => $pagingData->data[0]['FCｵｰﾅｰ企業CD']];
            } else {
                //店舗情報取得条件
                $sql = str_replace("WHERE '__TENPO_FC__'", "WHERE (単位NO = 2 AND 店舗CD = :headerTenpo_00)", $sql);
                $params['headerTenpo_00'] = ['type' => 'int', 'value' => $pagingData->data[0]['店舗CD']];
            }

            if ($pagingData->data[0]['単位NO'] > '3' && in_array($priceSettingTaniFlg, $priceSettingTaniFlg_Shiiresaki)) {
                //仕入先情報取得条件
                if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
                    $params['headerTenpo_01'] = ['type' => 'int', 'value' => $pagingData->data[0]['FCｵｰﾅｰ企業CD']];
                    $sql = str_replace("OR '__SHIIRESAKI__'", "OR (単位NO = 3 AND FCｵｰﾅｰ企業CD = :headerTenpo_01 AND 仕入先CD = :headerShiire_00)", $sql);
                } else {
                    $sql = str_replace("OR '__SHIIRESAKI__'", "OR (単位NO = 3 AND 店舗CD = :headerTenpo_01 AND 仕入先CD = :headerShiire_00)", $sql);
                    $params['headerTenpo_01'] = ['type' => 'int', 'value' => $pagingData->data[0]['店舗CD']];
                }
                $params['headerShiire_00'] = ['type' => 'int', 'value' => $pagingData->data[0]['仕入先CD']];
            } else {
                $sql = str_replace("OR '__SHIIRESAKI__'", "", $sql);
            }

            if ($pagingData->data[0]['単位NO'] > '4' && in_array($priceSettingTaniFlg, $priceSettingTaniFlg_Daibunrui)) {
                //大分類取得条件
                if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
                    $sql = str_replace("OR '__DAIBUNRUI__'", "OR (単位NO = 4 AND FCｵｰﾅｰ企業CD = :headerTenpo_02 AND 大分類CD = :hDaibunrui_00)", $sql);
                    $params['headerTenpo_02'] = ['type' => 'int', 'value' => $pagingData->data[0]['FCｵｰﾅｰ企業CD']];
                } else {
                    $sql = str_replace("OR '__DAIBUNRUI__'", "OR (単位NO = 4 AND 店舗CD = :headerTenpo_02 AND 大分類CD = :hDaibunrui_00)", $sql);
                    $params['headerTenpo_02'] = ['type' => 'int', 'value' => $pagingData->data[0]['店舗CD']];
                }
                $params['hDaibunrui_00'] = ['type' => 'int', 'value' => $pagingData->data[0]['大分類CD']];
            } else {
                $sql = str_replace("OR '__DAIBUNRUI__'", "", $sql);
            }

            //プリペアドステートメント（※タイムアウトを180秒に指定）
            $stmt = $this->prepare($sql, 180);

            foreach ($params as $key => $value) {
                if ($value['type'] === 'int') {
                    $stmt->bindIntValue($key, $value['value']);
                } elseif ($value['type'] === 'like') {
                    $value['value'] = $this->formatToFuzzySearch($value['value']);
                    $stmt->bindStrValue($key, $value['value']);
                } else {
                    $stmt->bindStrValue($key, $value['value']);
                }
            }

            if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
                //createSqlMeisai_FCOwnerの分
                $this->bindSelectedTenpoValue($stmt, $requestData['fcmode'], TenpoKubun::TENPO, $requestData['baseDate'], 'prefix');
            }
            //ページングデータ先頭行の上位情報をマージ
            $pagingData->data = array_merge($stmt->selectArrayData(), $pagingData->data);
        }

        return $pagingData;
    }

    /**
     * ウオクニ様専用の明細データ取得処理（ページネーションあり）。
     *
     * @param PagingItem $pagingData  ページネーション用
     * @param array      $requestData リクエストデータ
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai_UokuniOnly(PagingItem $pagingData, array $requestData): PagingItem
    {
        $priceSettingTaniFlg = 0;
        //価格設定単位
        define("PRICE_SETTING_TANI_1", 1);  //--- FC
        define("PRICE_SETTING_TANI_2", 2);  //--- 店舗
        define("PRICE_SETTING_TANI_3", 3);  //--- FC＋仕入先
        define("PRICE_SETTING_TANI_4", 4); //--- 店舗＋仕入先
        define("PRICE_SETTING_TANI_5", 5);  //--- FC＋大分類
        define("PRICE_SETTING_TANI_6", 6);  //--- 店舗＋大分類
        define("PRICE_SETTING_TANI_7", 7);  //--- FC＋食材
        define("PRICE_SETTING_TANI_8", 8);  //--- 店舗＋食材
        define("PRICE_SETTING_TANI_9", 9);  //--- FC＋仕入先＋大分類
        define("PRICE_SETTING_TANI_10", 10); //--- 店舗＋仕入先＋大分類
        define("PRICE_SETTING_TANI_11", 11); //--- FC＋仕入先＋食材
        define("PRICE_SETTING_TANI_12", 12); //--- 店舗＋仕入先＋食材
        define("PRICE_SETTING_TANI_13", 13); //--- FC＋大分類＋食材
        define("PRICE_SETTING_TANI_14", 14); //--- 店舗＋大分類＋食材
        define("PRICE_SETTING_TANI_15", 15); //--- FC＋仕入先＋大分類＋食材
        define("PRICE_SETTING_TANI_16", 16); //--- 店舗＋仕入先＋大分類＋食材

        //■価格設定単位の判断
        switch ($requestData['priceSettingTani']) {
            case 1;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_1;        //--- FC
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_5;        //--- FC＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_7;        //--- FC＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_13;      //--- FC＋大分類＋食材
                }
                break;
            case 2;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_3;        //--- FC＋仕入先
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_9;        //--- FC＋仕入先＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_11;       //--- FC＋仕入先＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_15;       //--- FC＋仕入先＋大分類＋食材
                }
                break;
            case 3;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_2;        //--- 店舗
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_6;        //--- 店舗＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_8;        //--- 店舗＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_14;       //--- 店舗＋大分類＋食材
                }
                break;
            case 4;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_4;        //--- 店舗＋仕入先
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_10;       //--- 店舗＋仕入先＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_12;       //--- 店舗＋仕入先＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_16;       //--- 店舗＋仕入先＋大分類＋食材
                }
                break;
        }

        // 明細レコード取得用SQLの構築
        $meisai_select = "";
        $params = [];
        $orderByList = [];

        switch ($priceSettingTaniFlg) {
            case 1;                                 // FC
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD'];
                break;
            case 2;                                // 店舗
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $orderByList = ['企業CD', '店舗CD'];
                break;
            case 3;                                 // FC＋仕入先
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '仕入先CD'];
                break;
            case 4;                              // 店舗＋仕入先
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $orderByList = ['企業CD', '店舗CD', '仕入先CD'];
                break;
            case 5;     // FC＋大分類
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '大分類CD'];
                break;
            case 6;                                 // 店舗＋大分類
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $orderByList = ['企業CD', '店舗CD', '大分類CD'];
                break;
            case 7;                                  // FC＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '企業食材CD'];
                break;
            case 8;                                  // 店舗＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', '店舗CD', '企業食材CD'];
                break;
            case 9;                                 // FC＋仕入先＋大分類
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '仕入先CD', '大分類CD'];
                break;
            case 10;                                 // 店舗＋仕入先＋大分類
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $orderByList = ['企業CD', '店舗CD', '仕入先CD', '大分類CD'];
                break;
            case 11;                                 // FC＋仕入先＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '仕入先CD', '企業食材CD'];
                break;
            case 12;                                 // 店舗＋仕入先＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', '店舗CD', '仕入先CD', '企業食材CD'];
                break;
            case 13;                                // FC＋大分類＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '大分類CD', '企業食材CD'];
                break;
            case 14;                                 // 店舗＋大分類＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', '店舗CD', '大分類CD', '企業食材CD'];
                break;
            case 15;                                // FC＋仕入先＋大分類＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '仕入先CD', '大分類CD', '企業食材CD'];
                break;
            case 16;                                 // 店舗＋仕入先＋大分類＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', '店舗CD', '仕入先CD', '大分類CD', '企業食材CD'];

                break;
        }
        //SQL構築
        $sql = ' SELECT ';
        $sql .= '     単位NO';
        $sql .= '     ,企業CD';
        if ($requestData['priceSettingTani'] < 3) {
            $sql .= '     ,FCｵｰﾅｰ企業CD';
        } else {
            $sql .= '     ,店舗CD';
        }
        $sql .= '     ,仕入先CD';
        $sql .= '     ,大分類CD';
        $sql .= '     ,企業食材CD';
        $sql .= '     ,名称';
        $sql .= '     ,規格';
        $sql .= '     ,マスタ単価';
        $sql .= '     ,新単価開始日';
        $sql .= '     ,新マスタ単価';
        $sql .= '     ,取扱開始日';
        $sql .= '     ,現_UP率';
        $sql .= '     ,現_UP額';
        $sql .= '     ,現_適用後単価';
        $sql .= '     ,新_開始日';
        $sql .= '     ,新_UP率';
        $sql .= '     ,新_UP額';
        $sql .= '     ,新_適用後単価';
        $sql .= '     ,FC_店舗名';
        $sql .= '     ,仕入先略称';
        $sql .= '     ,大分類名称';
        $sql .= ' FROM ( ' . $meisai_select . ' ) AS WK_Meisai';
        $sql .= ' ORDER BY ' . implode(',', $orderByList);

        $priceSettingTaniFlg_FCOwner = [1, 3, 5, 7, 9, 11, 13, 15];

        //プリペアドステートメント（※タイムアウトを180秒に指定）
        $stmt = $this->prepare($sql, 180);

        foreach ($params as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }

        if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
            //createSqlMeisai_FCOwnerの分
            $this->bindSelectedTenpoValue($stmt, $requestData['fcmode'], TenpoKubun::TENPO, $requestData['baseDate'], 'prefix');
        }

        $pagingData = $stmt->selectPageData($pagingData);

        if ($pagingData->total === 0) {
            return $pagingData;
        } elseif ($pagingData->total > 1000) {
            return $pagingData;
        }

        //表示用データ
        $sql = ' SELECT ';
        $sql .= '     単位NO';
        $sql .= '     ,企業CD';
        if ($requestData['priceSettingTani'] < 3) {
            $sql .= '     ,FCｵｰﾅｰ企業CD';
        } else {
            $sql .= '     ,店舗CD';
        }
        $sql .= '     ,仕入先CD';
        $sql .= '     ,大分類CD';
        $sql .= '     ,企業食材CD';
        $sql .= '     ,名称';
        $sql .= '     ,規格';
        $sql .= '     ,マスタ単価';
        $sql .= '     ,新単価開始日';
        $sql .= '     ,新マスタ単価';
        $sql .= '     ,取扱開始日';
        $sql .= '     ,現_UP率';
        $sql .= '     ,現_UP額';
        $sql .= '     ,現_適用後単価';
        $sql .= '     ,新_開始日';
        $sql .= '     ,新_UP率';
        $sql .= '     ,新_UP額';
        $sql .= '     ,新_適用後単価';
        $sql .= '     ,FC_店舗名';
        $sql .= '     ,仕入先略称';
        $sql .= '     ,大分類名称';
        $sql .= ' FROM ( ' . $meisai_select . ' ) AS WK_Meisai';
        $sql .= " WHERE '__TENPO_FC__'";
        $sql .= " OR '__SHIIRESAKI__'";
        $sql .= " OR '__DAIBUNRUI__'";
        $sql .= ' ORDER BY ' . implode(',', $orderByList);


        // ページングデータの先頭行が店舗でもFCｵｰﾅｰでもない場合に上位情報取得
        if (!($pagingData->data[0]['単位NO'] === '1' or $pagingData->data[0]['単位NO'] === '2')) {

            $priceSettingTaniFlg_Shiiresaki = [3, 4, 9, 10, 11, 12, 15, 16];
            $priceSettingTaniFlg_Daibunrui = [5, 6, 9, 10, 13, 14, 15, 16];

            if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
                //FCｵｰﾅｰ情報取得条件
                $sql = str_replace("WHERE '__TENPO_FC__'", "WHERE (単位NO = 1 AND FCｵｰﾅｰ企業CD = :headerFcOwner_00)", $sql);
                $params['headerFcOwner_00'] = ['type' => 'int', 'value' => $pagingData->data[0]['FCｵｰﾅｰ企業CD']];
            } else {
                //店舗情報取得条件
                $sql = str_replace("WHERE '__TENPO_FC__'", "WHERE (単位NO = 2 AND 店舗CD = :headerTenpo_00)", $sql);
                $params['headerTenpo_00'] = ['type' => 'int', 'value' => $pagingData->data[0]['店舗CD']];
            }

            if ($pagingData->data[0]['単位NO'] > '3' && in_array($priceSettingTaniFlg, $priceSettingTaniFlg_Shiiresaki)) {
                //仕入先情報取得条件
                if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
                    $params['headerTenpo_01'] = ['type' => 'int', 'value' => $pagingData->data[0]['FCｵｰﾅｰ企業CD']];
                    $sql = str_replace("OR '__SHIIRESAKI__'", "OR (単位NO = 3 AND FCｵｰﾅｰ企業CD = :headerTenpo_01 AND 仕入先CD = :headerShiire_00)", $sql);
                } else {
                    $sql = str_replace("OR '__SHIIRESAKI__'", "OR (単位NO = 3 AND 店舗CD = :headerTenpo_01 AND 仕入先CD = :headerShiire_00)", $sql);
                    $params['headerTenpo_01'] = ['type' => 'int', 'value' => $pagingData->data[0]['店舗CD']];
                }
                $params['headerShiire_00'] = ['type' => 'int', 'value' => $pagingData->data[0]['仕入先CD']];
            } else {
                $sql = str_replace("OR '__SHIIRESAKI__'", "", $sql);
            }

            if ($pagingData->data[0]['単位NO'] > '4' && in_array($priceSettingTaniFlg, $priceSettingTaniFlg_Daibunrui)) {
                //大分類取得条件
                if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
                    $sql = str_replace("OR '__DAIBUNRUI__'", "OR (単位NO = 4 AND FCｵｰﾅｰ企業CD = :headerTenpo_02 AND 大分類CD = :hDaibunrui_00)", $sql);
                    $params['headerTenpo_02'] = ['type' => 'int', 'value' => $pagingData->data[0]['FCｵｰﾅｰ企業CD']];
                } else {
                    $sql = str_replace("OR '__DAIBUNRUI__'", "OR (単位NO = 4 AND 店舗CD = :headerTenpo_02 AND 大分類CD = :hDaibunrui_00)", $sql);
                    $params['headerTenpo_02'] = ['type' => 'int', 'value' => $pagingData->data[0]['店舗CD']];
                }
                $params['hDaibunrui_00'] = ['type' => 'int', 'value' => $pagingData->data[0]['大分類CD']];
            } else {
                $sql = str_replace("OR '__DAIBUNRUI__'", "", $sql);
            }

            //プリペアドステートメント（※タイムアウトを180秒に指定）
            $stmt = $this->prepare($sql, 180);

            foreach ($params as $key => $value) {
                if ($value['type'] === 'int') {
                    $stmt->bindIntValue($key, $value['value']);
                } elseif ($value['type'] === 'like') {
                    $value['value'] = $this->formatToFuzzySearch($value['value']);
                    $stmt->bindStrValue($key, $value['value']);
                } else {
                    $stmt->bindStrValue($key, $value['value']);
                }
            }

            if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
                //createSqlMeisai_FCOwnerの分
                $this->bindSelectedTenpoValue($stmt, $requestData['fcmode'], TenpoKubun::TENPO, $requestData['baseDate'], 'prefix');
            }
            //ページングデータ先頭行の上位情報をマージ
            $pagingData->data = array_merge($stmt->selectArrayData(), $pagingData->data);
        }

        return $pagingData;
    }

    /**
     * ウオクニ専用テーブルのデータをクリア
     *
     */
    public function deleteWorkShokuzaiData_UokuniOnly(): void
    {
        $sql = <<<SQL
DELETE FROM WK_店舗価格マスタ_ウオクニ専用
WHERE 企業CD = :kigyoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->executeSql();
    }

    /**
     * 食材データをウオクニ専用テーブルに格納する
     *
     * @param array  $criteria       検索条件
     * @param string $createDateTime 作成日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkShokuzaiData_UokuniOnly(array $criteria, string $createDateTime): int
    {
        $params = [];
        //SQL構築
        $sql_Shokuzai = ' INSERT ';
        $sql_Shokuzai .= ' INTO WK_店舗価格マスタ_ウオクニ専用';
        $sql_Shokuzai .= '(作成日時, AspitID, 企業CD, FCｵｰﾅｰ企業CD, 店舗CD, FC_店舗名, 仕入先CD, 大分類CD, 大分類名, 企業食材CD, 企業食材名称, 規格, UP率_現, UP額_現, 開始日_新, UP率_新, UP額_新, 基準日, 新単価開始日, 本部旧売価, 店舗旧売価, 本部新売価, 店舗新売価, 店舗単価適用ﾌﾗｸﾞ, 取扱開始日, 端数処理区分, 端数桁数) ';
        $sql_Shokuzai .= ' SELECT TOP 1001 :createDateTime AS 作成日時';
        $sql_Shokuzai .= '  , :aspitId AS AspitID';
        $sql_Shokuzai .= '  ,  WK_マスタ.企業CD';
        $sql_Shokuzai .= '             , WK_マスタ.FCｵｰﾅｰ企業CD';
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '             , 0 AS 店舗CD';
            $sql_Shokuzai .= '             , M_企業.企業略称 AS FC_店舗名';
        } else {
            $sql_Shokuzai .= '             , WK_マスタ.店舗CD';
            $sql_Shokuzai .= '             , WK_マスタ.店舗名称 AS FC_店舗名';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '             , WK_マスタ.仕入先CD';
        } else {
            $sql_Shokuzai .= '             , 0 AS 仕入先CD';
        }
        //--- 大分類も単位指定の場合
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '             , WK_マスタ.大分類CD';
            $sql_Shokuzai .= '             , M_大分類.大分類名称 AS 大分類名';
        } else {
            $sql_Shokuzai .= '             , 0 AS 大分類CD';
            $sql_Shokuzai .= "             , '' AS 大分類名";
        }
        $sql_Shokuzai .= '             , WK_マスタ.企業食材CD';
        $sql_Shokuzai .= '             , WK_マスタ.企業食材名称';
        $sql_Shokuzai .= '             , WK_マスタ.規格';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_現.UP率 AS UP率_現';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_現.UP額 AS UP額_現';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_新.開始日 AS 開始日_新';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_新.UP額 AS UP額_新';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_新.UP率 AS UP率_新';
        $sql_Shokuzai .= '             , :sysShokuzaiDate_00 AS 基準日';
        $params['sysShokuzaiDate_00'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        $sql_Shokuzai .= '             , WK_マスタ.新単価開始日';
        $sql_Shokuzai .= '             , WK_マスタ.本部旧売価';
        $sql_Shokuzai .= '             , WK_マスタ.店舗旧売価';
        $sql_Shokuzai .= '             , WK_マスタ.本部新売価';
        $sql_Shokuzai .= '             , WK_マスタ.店舗新売価';
        $sql_Shokuzai .= '             , WK_マスタ.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '             , WK_マスタ.取扱開始日';
        $sql_Shokuzai .= '             , IsNull(M_店舗仕入単価端数設定_FC.端数処理区分, M_店舗仕入単価端数設定_企業.端数処理区分) As 端数処理区分';
        $sql_Shokuzai .= '             , IsNull(M_店舗仕入単価端数設定_FC.端数桁数, M_店舗仕入単価端数設定_企業.端数桁数) As 端数桁数';

        //***** FROM *****
        $sql_Shokuzai .= '          FROM (SELECT VM_店舗使用食材一覧.企業CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD';
        if ($criteria['priceSettingTani'] >= 3) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗CD';
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗名称';
        }
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.仕入先CD';
        }
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.大分類CD';
        }
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材名称';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.規格';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.新単価開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.終了日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.取扱開始日';
        $sql_Shokuzai .= '                  FROM VM_店舗使用食材一覧 WITH(NOLOCK)';
        $sql_Shokuzai .= '                       LEFT JOIN';
        $sql_Shokuzai .= '                       M_店舗 WITH(NOLOCK)';
        $sql_Shokuzai .= '                       ON';
        $sql_Shokuzai .= '                           VM_店舗使用食材一覧.企業CD = M_店舗.企業CD';
        $sql_Shokuzai .= '                       AND VM_店舗使用食材一覧.店舗CD = M_店舗.店舗CD';
        $sql_Shokuzai .= '                 WHERE VM_店舗使用食材一覧.企業CD = :shokuzaiKigyoCode_00';
        $params['shokuzaiKigyoCode_00'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $sql_Shokuzai .= '                   AND 店舗単価適用ﾌﾗｸﾞ = 1';
        $sql_Shokuzai .= '                   AND M_店舗.FC区分 = 1';
        $sql_Shokuzai .= '                   AND M_店舗.店舗区分 <> 2';
        $sql_Shokuzai .= '                   AND 半製品区分 = 0';
        //--- 仕入先単位が含まれず、食材ﾁｪｯｸありで仕入先ｾﾚｸﾄ選択時、VM_店舗使用食材一覧の仕入先で絞込み
        if (($criteria['priceSettingTani'] % 2) <> 0 && $criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shiiresaki'] <> '0') {
            $sql_Shokuzai .= '                   AND VM_店舗使用食材一覧.仕入先CD = :shiire_Shokuzai_00';
            $params['shiire_Shokuzai_00'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
        }
        //大分類ﾁｪｯｸなし、食材ﾁｪｯｸありで大分類ｾﾚｸﾄ選択時、VM_店舗使用食材一覧の大分類で絞込み
        if ($criteria['kensakuDisplay_daibunrui'] === '0' && $criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['daibunrui'] <> '0') {
            $sql_Shokuzai .= '                   AND VM_店舗使用食材一覧.大分類CD = :daibunrui_Shokuzai_0';
            $params['daibunrui_Shokuzai_0'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
        }
        //仕入先の単位指定ではない場合 ⇒ システム日時点の仕入先を選択
        if (($criteria['priceSettingTani'] % 2) <> 0) {
            $sql_Shokuzai .= '                     AND VM_店舗使用食材一覧.開始日 <= :sysShokuzaiDate_01';
            $sql_Shokuzai .= '                     AND VM_店舗使用食材一覧.終了日 > :sysShokuzaiDate_02';
            $params['sysShokuzaiDate_01'] = ['type' => 'string', 'value' => $criteria['baseDate']];
            $params['sysShokuzaiDate_02'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        }
        if ($criteria['priceSettingTani'] < 3) {
            //--- FCｵｰﾅｰ選択
            $sql_Shokuzai .= '   AND M_店舗.FCｵｰﾅｰ企業CD > 0';
            if ($criteria['fcOwner'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['fcOwner'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':fc_Shokuzai_' . $suffix;
                    $params['fc_Shokuzai_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Shokuzai .= '   AND M_店舗.FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
            }
        } else {
            //--- 店舗選択
            if ($criteria['tenpo'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['tenpo'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':tenpo_Shokuzai_' . $suffix;
                    $params['tenpo_Shokuzai_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Shokuzai .= '   AND M_店舗.店舗CD IN (' . implode(',', $parameterList) . ')';
            }
        }
        //--- 仕入先選択
        if ($criteria['shiiresaki'] <> '0' && ($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '   AND VM_店舗使用食材一覧.仕入先CD = :shiire_Shokuzai_01';
            $params['shiire_Shokuzai_01'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
        }
        //--- 大分類選択
        if ($criteria['kensakuDisplay_daibunrui'] === '1' && $criteria['daibunrui'] <> '0') {
            $sql_Shokuzai .= '   AND VM_店舗使用食材一覧.大分類CD = :daibunrui_Shokuzai_1';
            $params['daibunrui_Shokuzai_1'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
        }
        //--- 食材ｺｰﾄﾞ（From）
        if ($criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shokuzaiCodeFrom'] <> '') {
            $sql_Shokuzai .= '   AND (VM_店舗使用食材一覧.企業食材CD >= :shokuzaiCodeFrom)';
            $params['shokuzaiCodeFrom'] = ['type' => 'string', 'value' => $criteria['shokuzaiCodeFrom']];
        }
        //--- 食材ｺｰﾄﾞ（To）
        if ($criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shokuzaiCodeTo'] <> '') {
            $sql_Shokuzai .= '   AND (VM_店舗使用食材一覧.企業食材CD <= :shokuzaiCodeTo)';
            $params['shokuzaiCodeTo'] = ['type' => 'string', 'value' => $criteria['shokuzaiCodeTo']];
        }
        //--- 食材名称
        if ($criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shokuzaiName'] <> '') {
            $sql_Shokuzai .= '   AND VM_店舗使用食材一覧.企業食材名称 like :shokuzaiName ';
            $params['shokuzaiName'] = ['type' => 'string', 'value' => $this->formatToFuzzySearch($criteria['shokuzaiName'])];
        }

        $sql_Shokuzai .= '                 GROUP BY';
        $sql_Shokuzai .= '                       VM_店舗使用食材一覧.企業CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD';
        if ($criteria['priceSettingTani'] >= 3) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗CD';
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗名称';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.仕入先CD';
        }
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.大分類CD';
        }
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材名称';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.規格';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.新単価開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.終了日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.取扱開始日';
        //--- 検索条件「取扱終了」　含まない場合の条件
        if ($criteria['handingEnd'] <> 1) {
            $sql_Shokuzai .= '                HAVING (    MIN(VM_店舗使用食材一覧.取扱終了日) >= :sysShokuzaiDate_03)';
            $params['sysShokuzaiDate_03'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        }
        $sql_Shokuzai .= '               ) WK_マスタ';
        //****** 現情報JOIN ******
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               (SELECT *';
        $sql_Shokuzai .= '                  FROM M_店舗仕入単価設定 WITH(NOLOCK)';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD <> 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD = 0';
        } else {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD = 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD <> 0';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD <> 0';
        } else {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD = 0';
        }
        $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.大分類CD = 0';
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.企業食材CD <> '' ";
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.開始日 = '0000/00/00'";
        $sql_Shokuzai .= '               ) WK_店舗仕入単価設定_食材_現';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = WK_店舗仕入単価設定_食材_現.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '           AND WK_マスタ.FCｵｰﾅｰ企業CD = WK_店舗仕入単価設定_食材_現.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shokuzai .= '           AND WK_マスタ.店舗CD = WK_店舗仕入単価設定_食材_現.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '           AND WK_マスタ.仕入先CD = WK_店舗仕入単価設定_食材_現.仕入先CD';
        }
        $sql_Shokuzai .= '           AND WK_マスタ.企業食材CD = WK_店舗仕入単価設定_食材_現.企業食材CD';
        //****** 新情報JOIN ******
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               (SELECT *';
        $sql_Shokuzai .= '                  FROM M_店舗仕入単価設定 WITH(NOLOCK)';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD <> 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD = 0';
        } else {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD = 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD <> 0';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD <> 0';
        } else {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD = 0';
        }
        $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.大分類CD = 0';
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.企業食材CD <> ''";
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.開始日 <> '0000/00/00'";
        $sql_Shokuzai .= '               ) WK_店舗仕入単価設定_食材_新';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = WK_店舗仕入単価設定_食材_新.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '           AND WK_マスタ.FCｵｰﾅｰ企業CD = WK_店舗仕入単価設定_食材_新.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shokuzai .= '           AND WK_マスタ.店舗CD = WK_店舗仕入単価設定_食材_新.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '           AND WK_マスタ.仕入先CD = WK_店舗仕入単価設定_食材_新.仕入先CD';
        }
        $sql_Shokuzai .= '           AND WK_マスタ.企業食材CD = WK_店舗仕入単価設定_食材_新.企業食材CD';
        //****** その他JOIN ******
        //--- FC
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '          LEFT JOIN';
            $sql_Shokuzai .= '               M_企業 WITH(NOLOCK)';
            $sql_Shokuzai .= '            ON WK_マスタ.FCｵｰﾅｰ企業CD = M_企業.企業CD';
        }
        //--- 大分類も単位指定の場合
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '          LEFT JOIN';
            $sql_Shokuzai .= '               M_大分類 WITH(NOLOCK)';
            $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_大分類.企業CD';
            $sql_Shokuzai .= '           AND WK_マスタ.大分類CD = M_大分類.大分類CD';
        }
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               M_店舗仕入単価端数設定 M_店舗仕入単価端数設定_FC WITH(NOLOCK)';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_店舗仕入単価端数設定_FC.企業CD';
        $sql_Shokuzai .= '           AND WK_マスタ.FCｵｰﾅｰ企業CD = M_店舗仕入単価端数設定_FC.FCｵｰﾅｰ企業CD';
        $sql_Shokuzai .= '           AND M_店舗仕入単価端数設定_FC.FCｵｰﾅｰ企業CD <> 0';
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               M_店舗仕入単価端数設定 M_店舗仕入単価端数設定_企業 WITH(NOLOCK)';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_店舗仕入単価端数設定_企業.企業CD';
        $sql_Shokuzai .= '           AND M_店舗仕入単価端数設定_企業.FCｵｰﾅｰ企業CD = 0';
        //--- 価格設定
        switch ($criteria['priceSettingExists']) {
            case '9';  //--- 全て
                break;
            case '0';  //--- 未設定
                $sql_Shokuzai .= '         WHERE WK_店舗仕入単価設定_食材_現.企業CD Is Null';
                break;
            case '1'; //--- 設定済
                $sql_Shokuzai .= '         WHERE WK_店舗仕入単価設定_食材_現.企業CD Is Not Null';
                break;
        }

        // プリペアドステートメント（タイムアウト180秒）
        $stmt = $this->prepare($sql_Shokuzai, 180);

        // パラメータバインド
        foreach ($params as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());


        // SQL実行
        return $stmt->executeSql();
    }

    /**
     * ウオクニ専用：明細取得用SQL作成(価格設定) ◆食材単位◆
     *
     *
     * @param array $criteria
     * @return array 明細取得用SQL,パラメーター
     */
    private function createSqlMeisai_Shokuzai_UokuniOnly(array $criteria): array
    {
        $params = [];

        $sql_Shokuzai = 'SELECT TOP 1001';
        $sql_Shokuzai .= '       5 AS 単位NO';
        $sql_Shokuzai .= '     , WK_食材.企業CD';
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '     , WK_食材.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shokuzai .= '     , WK_食材.店舗CD';
        }
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '     , WK_食材.仕入先CD';
        } else {
            $sql_Shokuzai .= '     , Null AS 仕入先CD';
        }
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '     , WK_食材.大分類CD';
        } else {
            $sql_Shokuzai .= '     , Null AS 大分類CD';
        }
        $sql_Shokuzai .= '     , WK_食材.企業食材CD';
        $sql_Shokuzai .= '     , WK_食材.企業食材名称';
        $sql_Shokuzai .= "     , IsNull( WK_食材.規格 , '' ) AS 規格";
        //--- マスタ情報
        $sql_Shokuzai .= '     , WK_食材.本部旧売価 AS マスタ単価';
        $sql_Shokuzai .= '     , WK_食材.新単価開始日 AS 新単価開始日';
        $sql_Shokuzai .= '     , WK_食材.本部新売価 AS 新マスタ単価';
        $sql_Shokuzai .= '     , WK_食材.取扱開始日 AS 取扱開始日';
        //--- 現情報
        $sql_Shokuzai .= '     , WK_食材.UP率_現';
        $sql_Shokuzai .= '     , WK_食材.UP額_現';
        $sql_Shokuzai .= "     , CASE WHEN WK_食材.基準日 < IsNull( WK_食材.新単価開始日 , '9999/99/99' )";
        $sql_Shokuzai .= '            THEN dbo.fn_GetTenpoShiireTanka';
        $sql_Shokuzai .= '                       (WK_食材.本部旧売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗旧売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                        , WK_食材.UP率_現';
        $sql_Shokuzai .= '                        , WK_食材.UP額_現';
        $sql_Shokuzai .= '                        , WK_食材.端数処理区分';
        $sql_Shokuzai .= '                        , WK_食材.端数桁数';
        $sql_Shokuzai .= '                       )';
        $sql_Shokuzai .= '            ELSE dbo.fn_GetTenpoShiireTanka';
        $sql_Shokuzai .= '                       (WK_食材.本部新売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗新売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                        , WK_食材.UP率_現';
        $sql_Shokuzai .= '                        , WK_食材.UP額_現';
        $sql_Shokuzai .= '                        , WK_食材.端数処理区分';
        $sql_Shokuzai .= '                        , WK_食材.端数桁数';
        $sql_Shokuzai .= '                       )';
        $sql_Shokuzai .= '        END AS 店舗売価_現';
        //--- 新情報
        $sql_Shokuzai .= '     , WK_食材.開始日_新';
        $sql_Shokuzai .= '     , WK_食材.UP率_新';
        $sql_Shokuzai .= '     , WK_食材.UP額_新';
        $sql_Shokuzai .= "     , CASE WHEN WK_食材.基準日 < IsNull( WK_食材.新単価開始日 , '9999/99/99' ) AND WK_食材.開始日_新 < IsNull( WK_食材.新単価開始日 , '9999/99/99' )";
        $sql_Shokuzai .= '            THEN dbo.fn_GetTenpoShiireTanka';
        $sql_Shokuzai .= '                       (WK_食材.本部旧売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗旧売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                        , WK_食材.UP率_新';
        $sql_Shokuzai .= '                        , WK_食材.UP額_新';
        $sql_Shokuzai .= '                        , WK_食材.端数処理区分';
        $sql_Shokuzai .= '                        , WK_食材.端数桁数';
        $sql_Shokuzai .= '                       )';
        $sql_Shokuzai .= '            ELSE dbo.fn_GetTenpoShiireTanka';
        $sql_Shokuzai .= '                       (WK_食材.本部新売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗新売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                        , WK_食材.UP率_新';
        $sql_Shokuzai .= '                        , WK_食材.UP額_新';
        $sql_Shokuzai .= '                        , WK_食材.端数処理区分';
        $sql_Shokuzai .= '                        , WK_食材.端数桁数';
        $sql_Shokuzai .= '                       )';
        $sql_Shokuzai .= '        END AS 店舗売価_新';
        $sql_Shokuzai .= '     , WK_食材.FC_店舗名';
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '     , WK_食材.仕入先名 AS 仕入先略称';
        } else {
            $sql_Shokuzai .= "     , '' AS 仕入先略称";
        }
        //--- 大分類も単位指定の場合
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '     , WK_食材.大分類名 AS 大分類名称';
        } else {
            $sql_Shokuzai .= "     , '' AS 大分類名称";
        }
        //■FROM
        $sql_Shokuzai .= '  FROM (SELECT WK_マスタ.企業CD';
        $sql_Shokuzai .= '             , WK_マスタ.FCｵｰﾅｰ企業CD';
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '             , M_企業.企業略称 AS FC_店舗名';
        } else {
            $sql_Shokuzai .= '             , WK_マスタ.店舗CD';
            $sql_Shokuzai .= '             , WK_マスタ.店舗名称 AS FC_店舗名';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '             , WK_マスタ.仕入先CD';
            $sql_Shokuzai .= '             , M_企業仕入先.仕入先略称 AS 仕入先名';
        } else {
            $sql_Shokuzai .= "             , '' AS 仕入先名";
        }
        //--- 大分類も単位指定の場合
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '             , WK_マスタ.大分類CD';
            $sql_Shokuzai .= '             , M_大分類.大分類名称 AS 大分類名';
        } else {
            $sql_Shokuzai .= "             , '' AS 大分類名";
        }
        $sql_Shokuzai .= '             , WK_マスタ.企業食材CD';
        $sql_Shokuzai .= '             , WK_マスタ.企業食材名称';
        $sql_Shokuzai .= '             , WK_マスタ.規格';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_現.UP率 AS UP率_現';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_現.UP額 AS UP額_現';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_新.開始日 AS 開始日_新';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_新.UP額 AS UP額_新';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_新.UP率 AS UP率_新';
        $sql_Shokuzai .= '             , :sysShokuzaiDate_00 AS 基準日';
        $params['sysShokuzaiDate_00'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        $sql_Shokuzai .= '             , WK_マスタ.新単価開始日';
        $sql_Shokuzai .= '             , WK_マスタ.本部旧売価';
        $sql_Shokuzai .= '             , WK_マスタ.店舗旧売価';
        $sql_Shokuzai .= '             , WK_マスタ.本部新売価';
        $sql_Shokuzai .= '             , WK_マスタ.店舗新売価';
        $sql_Shokuzai .= '             , WK_マスタ.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '             , WK_マスタ.取扱開始日';
        $sql_Shokuzai .= '             , IsNull(M_店舗仕入単価端数設定_FC.端数処理区分, M_店舗仕入単価端数設定_企業.端数処理区分) As 端数処理区分';
        $sql_Shokuzai .= '             , IsNull(M_店舗仕入単価端数設定_FC.端数桁数, M_店舗仕入単価端数設定_企業.端数桁数) As 端数桁数';

        // TODO***** FROM *****
        $sql_Shokuzai .= '          FROM (SELECT VM_店舗使用食材一覧.企業CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD';
        if ($criteria['priceSettingTani'] >= 3) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗CD';
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗名称';
        }
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.仕入先CD';
        }
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.大分類CD';
        }
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材名称';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.規格';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.新単価開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.終了日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.取扱開始日';
        $sql_Shokuzai .= '                  FROM VM_店舗使用食材一覧 WITH(NOLOCK)';
        $sql_Shokuzai .= '                       LEFT JOIN';
        $sql_Shokuzai .= '                       M_店舗 WITH(NOLOCK)';
        $sql_Shokuzai .= '                       ON';
        $sql_Shokuzai .= '                           VM_店舗使用食材一覧.企業CD = M_店舗.企業CD';
        $sql_Shokuzai .= '                       AND VM_店舗使用食材一覧.店舗CD = M_店舗.店舗CD';
        $sql_Shokuzai .= '                 WHERE VM_店舗使用食材一覧.企業CD = :shokuzaiKigyoCode_00';
        $params['shokuzaiKigyoCode_00'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $sql_Shokuzai .= '                   AND 店舗単価適用ﾌﾗｸﾞ = 1';
        $sql_Shokuzai .= '                   AND M_店舗.FC区分 = 1';
        $sql_Shokuzai .= '                   AND M_店舗.店舗区分 <> 2';
        $sql_Shokuzai .= '                   AND 半製品区分 = 0';
        //--- 仕入先単位が含まれず、食材ﾁｪｯｸありで仕入先ｾﾚｸﾄ選択時、VM_店舗使用食材一覧の仕入先で絞込み
        if (($criteria['priceSettingTani'] % 2) <> 0 && $criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shiiresaki'] <> '0') {
            $sql_Shokuzai .= '                   AND VM_店舗使用食材一覧.仕入先CD = :shiire_Shokuzai_00';
            $params['shiire_Shokuzai_00'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
        }
        //大分類ﾁｪｯｸなし、食材ﾁｪｯｸありで大分類ｾﾚｸﾄ選択時、VM_店舗使用食材一覧の大分類で絞込み
        if ($criteria['kensakuDisplay_daibunrui'] === '0' && $criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['daibunrui'] <> '0') {
            $sql_Shokuzai .= '                   AND VM_店舗使用食材一覧.大分類CD = :daibunrui_Shokuzai_0';
            $params['daibunrui_Shokuzai_0'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
        }
        //仕入先の単位指定ではない場合 ⇒ システム日時点の仕入先を選択
        if (($criteria['priceSettingTani'] % 2) <> 0) {
            $sql_Shokuzai .= '                     AND VM_店舗使用食材一覧.開始日 <= :sysShokuzaiDate_01';
            $sql_Shokuzai .= '                     AND VM_店舗使用食材一覧.終了日 > :sysShokuzaiDate_02';
            $params['sysShokuzaiDate_01'] = ['type' => 'string', 'value' => $criteria['baseDate']];
            $params['sysShokuzaiDate_02'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        }
        if ($criteria['priceSettingTani'] < 3) {
            //--- FCｵｰﾅｰ選択
            $sql_Shokuzai .= '   AND M_店舗.FCｵｰﾅｰ企業CD > 0';
            if ($criteria['fcOwner'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['fcOwner'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':fc_Shokuzai_' . $suffix;
                    $params['fc_Shokuzai_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Shokuzai .= '   AND M_店舗.FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
            }
        } else {
            //--- 店舗選択
            if ($criteria['tenpo'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['tenpo'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':tenpo_Shokuzai_' . $suffix;
                    $params['tenpo_Shokuzai_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Shokuzai .= '   AND M_店舗.店舗CD IN (' . implode(',', $parameterList) . ')';
            }
        }
        //--- 仕入先選択
        if ($criteria['shiiresaki'] <> '0' && ($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '   AND VM_店舗使用食材一覧.仕入先CD = :shiire_Shokuzai_01';
            $params['shiire_Shokuzai_01'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
        }
        //--- 大分類選択
        if ($criteria['kensakuDisplay_daibunrui'] === '1' && $criteria['daibunrui'] <> '0') {
            $sql_Shokuzai .= '   AND VM_店舗使用食材一覧.大分類CD = :daibunrui_Shokuzai_1';
            $params['daibunrui_Shokuzai_1'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
        }
        //--- 食材ｺｰﾄﾞ（From）
        if ($criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shokuzaiCodeFrom'] <> '') {
            $sql_Shokuzai .= '   AND (VM_店舗使用食材一覧.企業食材CD >= :shokuzaiCodeFrom)';
            $params['shokuzaiCodeFrom'] = ['type' => 'string', 'value' => $criteria['shokuzaiCodeFrom']];
        }
        //--- 食材ｺｰﾄﾞ（To）
        if ($criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shokuzaiCodeTo'] <> '') {
            $sql_Shokuzai .= '   AND (VM_店舗使用食材一覧.企業食材CD <= :shokuzaiCodeTo)';
            $params['shokuzaiCodeTo'] = ['type' => 'string', 'value' => $criteria['shokuzaiCodeTo']];
        }
        //--- 食材名称
        if ($criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shokuzaiName'] <> '') {
            $sql_Shokuzai .= '   AND VM_店舗使用食材一覧.企業食材名称 like :shokuzaiName ';
            $params['shokuzaiName'] = ['type' => 'string', 'value' => $this->formatToFuzzySearch($criteria['shokuzaiName'])];
        }

        $sql_Shokuzai .= '                 GROUP BY';
        $sql_Shokuzai .= '                       VM_店舗使用食材一覧.企業CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD';
        if ($criteria['priceSettingTani'] >= 3) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗CD';
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗名称';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.仕入先CD';
        }
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.大分類CD';
        }
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材名称';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.規格';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.新単価開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.終了日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.取扱開始日';
        //--- 検索条件「取扱終了」　含まない場合の条件
        if ($criteria['handingEnd'] <> 1) {
            $sql_Shokuzai .= '                HAVING (    MIN(VM_店舗使用食材一覧.取扱終了日) >= :sysShokuzaiDate_03)';
            $params['sysShokuzaiDate_03'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        }
        $sql_Shokuzai .= '               ) WK_マスタ';
        //TODO
        //****** 現情報JOIN ******
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               (SELECT *';
        $sql_Shokuzai .= '                  FROM M_店舗仕入単価設定 WITH(NOLOCK)';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD <> 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD = 0';
        } else {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD = 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD <> 0';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD <> 0';
        } else {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD = 0';
        }
        $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.大分類CD = 0';
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.企業食材CD <> '' ";
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.開始日 = '0000/00/00'";
        $sql_Shokuzai .= '               ) WK_店舗仕入単価設定_食材_現';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = WK_店舗仕入単価設定_食材_現.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '           AND WK_マスタ.FCｵｰﾅｰ企業CD = WK_店舗仕入単価設定_食材_現.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shokuzai .= '           AND WK_マスタ.店舗CD = WK_店舗仕入単価設定_食材_現.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '           AND WK_マスタ.仕入先CD = WK_店舗仕入単価設定_食材_現.仕入先CD';
        }
        $sql_Shokuzai .= '           AND WK_マスタ.企業食材CD = WK_店舗仕入単価設定_食材_現.企業食材CD';
        //****** 新情報JOIN ******
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               (SELECT *';
        $sql_Shokuzai .= '                  FROM M_店舗仕入単価設定 WITH(NOLOCK)';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD <> 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD = 0';
        } else {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD = 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD <> 0';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD <> 0';
        } else {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD = 0';
        }
        $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.大分類CD = 0';
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.企業食材CD <> ''";
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.開始日 <> '0000/00/00'";
        $sql_Shokuzai .= '               ) WK_店舗仕入単価設定_食材_新';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = WK_店舗仕入単価設定_食材_新.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '           AND WK_マスタ.FCｵｰﾅｰ企業CD = WK_店舗仕入単価設定_食材_新.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shokuzai .= '           AND WK_マスタ.店舗CD = WK_店舗仕入単価設定_食材_新.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '           AND WK_マスタ.仕入先CD = WK_店舗仕入単価設定_食材_新.仕入先CD';
        }
        $sql_Shokuzai .= '           AND WK_マスタ.企業食材CD = WK_店舗仕入単価設定_食材_新.企業食材CD';
        //****** その他JOIN ******
        //--- FC
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '          LEFT JOIN';
            $sql_Shokuzai .= '               M_企業 WITH(NOLOCK)';
            $sql_Shokuzai .= '            ON WK_マスタ.FCｵｰﾅｰ企業CD = M_企業.企業CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '          LEFT JOIN';
            $sql_Shokuzai .= '               M_企業仕入先 WITH(NOLOCK)';
            $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_企業仕入先.企業CD';
            $sql_Shokuzai .= '           AND WK_マスタ.仕入先CD =M_企業仕入先.仕入先CD';
        }
        //--- 大分類も単位指定の場合
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '          LEFT JOIN';
            $sql_Shokuzai .= '               M_大分類 WITH(NOLOCK)';
            $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_大分類.企業CD';
            $sql_Shokuzai .= '           AND WK_マスタ.大分類CD = M_大分類.大分類CD';
        }
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               M_店舗仕入単価端数設定 M_店舗仕入単価端数設定_FC WITH(NOLOCK)';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_店舗仕入単価端数設定_FC.企業CD';
        $sql_Shokuzai .= '           AND WK_マスタ.FCｵｰﾅｰ企業CD = M_店舗仕入単価端数設定_FC.FCｵｰﾅｰ企業CD';
        $sql_Shokuzai .= '           AND M_店舗仕入単価端数設定_FC.FCｵｰﾅｰ企業CD <> 0';
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               M_店舗仕入単価端数設定 M_店舗仕入単価端数設定_企業 WITH(NOLOCK)';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_店舗仕入単価端数設定_企業.企業CD';
        $sql_Shokuzai .= '           AND M_店舗仕入単価端数設定_企業.FCｵｰﾅｰ企業CD = 0';
        //--- 価格設定
        switch ($criteria['priceSettingExists']) {
            case '9';  //--- 全て
                break;
            case '0';  //--- 未設定
                $sql_Shokuzai .= '         WHERE WK_店舗仕入単価設定_食材_現.企業CD Is Null';
                break;
            case '1'; //--- 設定済
                $sql_Shokuzai .= '         WHERE WK_店舗仕入単価設定_食材_現.企業CD Is Not Null';
                break;
        }
        $sql_Shokuzai .= '       ) WK_食材';
        $sql_Shokuzai .= ' WHERE WK_食材.企業CD = :shokuzaiKigyoCode_01';
        $params['shokuzaiKigyoCode_01'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];

        return ['sql' => $sql_Shokuzai, 'params' => $params];
    }

    /**
     * 明細取得用SQL作成(価格設定) ◆FC単位◆
     *
     *
     * @param array $criteria
     * @return array 明細取得用SQL,パラメーター
     */
    private function createSqlMeisai_FCOwner(array $criteria): array
    {
        $params = [];

        $sql_FC = ' SELECT DISTINCT TOP 1001';
        $sql_FC .= '     1 AS 単位NO';
        $sql_FC .= '     ,WK_マスタ.企業CD';
        $sql_FC .= '     ,WK_マスタ.FCｵｰﾅｰ企業CD';
        $sql_FC .= '     ,Null AS 仕入先CD';
        $sql_FC .= '     ,Null AS 大分類CD';
        $sql_FC .= '     ,Null AS 企業食材CD';
        $sql_FC .= '     ,WK_マスタ.企業略称 AS 名称';
        $sql_FC .= "     ,'' AS 規格";
        $sql_FC .= '     , NULL AS マスタ単価';
        $sql_FC .= '     , NULL AS 新単価開始日';
        $sql_FC .= '     , NULL AS 新マスタ単価';
        $sql_FC .= '     , NULL AS 取扱開始日';
        $sql_FC .= '     ,現情報.UP率 AS 現_UP率';
        $sql_FC .= '     ,現情報.UP額 AS 現_UP額';
        $sql_FC .= '     ,Null AS 現_適用後単価';
        $sql_FC .= '     ,新情報.開始日 AS 新_開始日';
        $sql_FC .= '     ,新情報.UP率 AS 新_UP率';
        $sql_FC .= '     ,新情報.UP額 AS 新_UP額';
        $sql_FC .= '     ,Null AS 新_適用後単価';
        $sql_FC .= '     ,WK_マスタ.企業略称 AS FC_店舗名';
        $sql_FC .= "     ,'' AS 仕入先略称";
        $sql_FC .= "     ,'' AS 大分類名称";

        //***** FROM *****
        $sql_FC .= ' FROM';
        $sql_FC .= ' (';
        $sql_FC .= '     SELECT';
        $sql_FC .= '         M_店舗.企業CD';
        $sql_FC .= '         ,M_店舗.店舗CD';
        $sql_FC .= '         ,M_店舗.FCｵｰﾅｰ企業CD';
        $sql_FC .= '         ,M_企業.企業略称';
        $sql_FC .= '         ,M_店舗.FC区分';
        $sql_FC .= '     FROM';
        $sql_FC .= '     (';
        $sql_FC .= $this->getSelectedTenpoSubQuery($criteria['fcmode'], TenpoKubun::TENPO, $criteria['baseDate'], 'prefix');
        $sql_FC .= '     ) WK_選択店舗';
        $sql_FC .= '     LEFT JOIN';
        $sql_FC .= '     M_店舗';
        $sql_FC .= '     ON';
        $sql_FC .= '         WK_選択店舗.企業CD = M_店舗.企業CD';
        $sql_FC .= '     AND WK_選択店舗.店舗CD = M_店舗.店舗CD';
        $sql_FC .= '     LEFT JOIN';
        $sql_FC .= '     M_企業';
        $sql_FC .= '     ON';
        $sql_FC .= '         M_店舗.FCｵｰﾅｰ企業CD = M_企業.企業CD';
        $sql_FC .= ' )';
        $sql_FC .= ' WK_マスタ';

        //***** JOIN 現情報 *****
        $sql_FC .= '   LEFT JOIN';
        $sql_FC .= '        M_店舗仕入単価設定 現情報';
        $sql_FC .= '     ON WK_マスタ.企業CD = 現情報.企業CD';
        $sql_FC .= '    AND WK_マスタ.FCｵｰﾅｰ企業CD = 現情報.FCｵｰﾅｰ企業CD';
        $sql_FC .= '    AND 現情報.店舗CD = 0';
        $sql_FC .= '    AND 現情報.仕入先CD = 0';
        $sql_FC .= '    AND 現情報.大分類CD = 0';
        $sql_FC .= "    AND 現情報.企業食材CD = '' ";
        $sql_FC .= "    AND 現情報.開始日 = '0000/00/00'";

        //***** JOIN 新情報 *****
        $sql_FC .= '   LEFT JOIN';
        $sql_FC .= '        M_店舗仕入単価設定 新情報';
        $sql_FC .= '     ON WK_マスタ.企業CD = 新情報.企業CD';
        $sql_FC .= '    AND WK_マスタ.FCｵｰﾅｰ企業CD = 新情報.FCｵｰﾅｰ企業CD';
        $sql_FC .= '    AND 新情報.店舗CD = 0';
        $sql_FC .= '    AND 新情報.仕入先CD = 0';
        $sql_FC .= '    AND 新情報.大分類CD = 0';
        $sql_FC .= "    AND 新情報.企業食材CD = '' ";
        $sql_FC .= "    AND 新情報.開始日 <> '0000/00/00'";

        //***** WHERE *****
        $sql_FC .= ' WHERE';
        $sql_FC .= '         WK_マスタ.企業CD = :kigyoCode_FcOwner';
        $params['kigyoCode_FcOwner'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];

        $sql_FC .= '     AND WK_マスタ.FCｵｰﾅｰ企業CD > 0';
        if ($criteria['fcOwner'][0] <> '0') {
            $parameterList = [];
            $i = 0;
            foreach ($criteria['fcOwner'] as $item) {
                $suffix = sprintf('%04d', $i);
                $parameterList[] = ':fc_FcOwner_' . $suffix;
                $params['fc_FcOwner_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                $i++;
            }
            $sql_FC .= ' AND WK_マスタ.FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
        }
        $sql_FC .= '     AND WK_マスタ.FC区分 = 1';
        // 価格設定
        switch ($criteria['priceSettingExists']) {
            case '9';  // 全て
                break;
            case '0';  // 未設定
                $sql_FC .= '         AND 現情報.企業CD Is Null';
                break;
            case '1';  // 設定済
                $sql_FC .= '         AND 現情報.企業CD Is Not Null';
                break;
        }

        return ['sql' => $sql_FC, 'params' => $params];
    }

    /**
     * 明細取得用SQL作成(価格設定) ◆店舗単位◆
     *
     *
     * @param array $criteria
     * @return array 明細取得用SQL,パラメーター
     */
    private function createSqlMeisai_Tenpo(array $criteria): array
    {
        $params = [];

        $sql_Tenpo = ' SELECT DISTINCT TOP 1001';
        $sql_Tenpo .= '        2 AS 単位NO';
        $sql_Tenpo .= '      , M_店舗.企業CD';
        $sql_Tenpo .= '      , M_店舗.店舗CD';
        $sql_Tenpo .= '      , NULL AS 仕入先CD';
        $sql_Tenpo .= '      , NULL AS 大分類CD';
        $sql_Tenpo .= '      , NULL AS 企業食材CD';
        $sql_Tenpo .= '      , M_店舗.店舗名称 AS 名称';
        $sql_Tenpo .= "      , '' AS 規格";
        $sql_Tenpo .= '      , NULL AS マスタ単価';
        $sql_Tenpo .= '      , NULL AS 新単価開始日';
        $sql_Tenpo .= '      , NULL AS 新マスタ単価';
        $sql_Tenpo .= '      , NULL AS 取扱開始日';
        $sql_Tenpo .= '      , 現情報.UP率 AS 現_UP率';
        $sql_Tenpo .= '      , 現情報.UP額 AS 現_UP額';
        $sql_Tenpo .= '      , NULL AS 現_適用後単価';
        $sql_Tenpo .= '      , 新情報.開始日 AS 新_開始日';
        $sql_Tenpo .= '      , 新情報.UP率 AS 新_UP率';
        $sql_Tenpo .= '      , 新情報.UP額 AS 新_UP額';
        $sql_Tenpo .= '      , NULL AS 新_適用後単価';
        $sql_Tenpo .= '      , M_店舗.店舗名称 AS FC_店舗名';
        $sql_Tenpo .= "      , '' AS 仕入先略称";
        $sql_Tenpo .= "      , '' AS 大分類名称";

        //***** FROM *****
        $sql_Tenpo .= '   FROM M_店舗';

        //***** JOIN 現情報 *****
        $sql_Tenpo .= '   LEFT JOIN';
        $sql_Tenpo .= '        M_店舗仕入単価設定 現情報';
        $sql_Tenpo .= '     ON M_店舗.企業CD = 現情報.企業CD';
        $sql_Tenpo .= '    AND M_店舗.店舗CD = 現情報.店舗CD';
        $sql_Tenpo .= '    AND 現情報.FCｵｰﾅｰ企業CD = 0';
        $sql_Tenpo .= '    AND 現情報.仕入先CD = 0';
        $sql_Tenpo .= '    AND 現情報.大分類CD = 0';
        $sql_Tenpo .= "    AND 現情報.企業食材CD = ''";
        $sql_Tenpo .= "    AND 現情報.開始日 = '0000/00/00'";

        //***** JOIN 新情報 *****
        $sql_Tenpo .= '   LEFT JOIN';
        $sql_Tenpo .= '        M_店舗仕入単価設定 新情報';
        $sql_Tenpo .= '     ON M_店舗.企業CD = 新情報.企業CD';
        $sql_Tenpo .= '    AND M_店舗.店舗CD = 新情報.店舗CD';
        $sql_Tenpo .= '    AND 新情報.FCｵｰﾅｰ企業CD = 0';
        $sql_Tenpo .= '    AND 新情報.仕入先CD = 0';
        $sql_Tenpo .= '    AND 新情報.大分類CD = 0';
        $sql_Tenpo .= "    AND 新情報.企業食材CD = '' ";
        $sql_Tenpo .= "    AND 新情報.開始日 <> '0000/00/00'";

        //***** WHERE *****
        $sql_Tenpo .= ' WHERE';
        $sql_Tenpo .= '         M_店舗.企業CD = :kigyoCode_Tenpo';
        $params['kigyoCode_Tenpo'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        if ($criteria['tenpo'][0] <> '0') {
            $parameterList = [];
            $i = 0;
            foreach ($criteria['tenpo'] as $item) {
                $suffix = sprintf('%04d', $i);
                $parameterList[] = ':tenpo_Tenpo_' . $suffix;
                $params['tenpo_Tenpo_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                $i++;
            }
            $sql_Tenpo .= ' AND M_店舗.店舗CD IN (' . implode(',', $parameterList) . ')';
        }
        $sql_Tenpo .= '     AND M_店舗.FC区分 = 1';
        $sql_Tenpo .= '     AND M_店舗.店舗区分 <> 2';
        //--- 価格設定
        switch ($criteria['priceSettingExists']) {
            case '9';  //--- 全て
                break;
            case '0';  //--- 未設定
                $sql_Tenpo .= '         AND 現情報.企業CD Is Null';
                break;
            case '1';  //--- 設定済
                $sql_Tenpo .= '         AND 現情報.企業CD Is Not Null';
                break;
        }


        return ['sql' => $sql_Tenpo, 'params' => $params];
    }

    /**
     * 明細取得用SQL作成(価格設定) ◆仕入単位◆
     *
     *
     * @param array $criteria
     * @return array 明細取得用SQL,パラメーター
     */
    private function createSqlMeisai_Shiiresaki(array $criteria): array
    {
        $params = [];

        $sql_Shiiresaki = ' SELECT DISTINCT TOP 1001';
        $sql_Shiiresaki .= '     3 AS 単位NO';
        $sql_Shiiresaki .= '     ,M_店舗.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shiiresaki .= ' ,M_店舗.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shiiresaki .= ' ,M_店舗.店舗CD';
        }
        $sql_Shiiresaki .= '     ,M_企業仕入先.仕入先CD';
        $sql_Shiiresaki .= '     ,Null AS 大分類CD';
        $sql_Shiiresaki .= '     ,Null AS 企業食材CD';
        $sql_Shiiresaki .= '     ,M_企業仕入先.仕入先略称 AS 名称';
        $sql_Shiiresaki .= "     ,'' AS 規格";
        $sql_Shiiresaki .= '     , NULL AS マスタ単価';
        $sql_Shiiresaki .= '     , NULL AS 新単価開始日';
        $sql_Shiiresaki .= '     , NULL AS 新マスタ単価';
        $sql_Shiiresaki .= '     , NULL AS 取扱開始日';
        $sql_Shiiresaki .= '     ,現情報.UP率 AS 現_UP率';
        $sql_Shiiresaki .= '     ,現情報.UP額 AS 現_UP額';
        $sql_Shiiresaki .= '     ,Null AS 現_適用後単価';
        $sql_Shiiresaki .= '     ,新情報.開始日 AS 新_開始日';
        $sql_Shiiresaki .= '     ,新情報.UP率 AS 新_UP率';
        $sql_Shiiresaki .= '     ,新情報.UP額 AS 新_UP額';
        $sql_Shiiresaki .= '     ,Null AS 新_適用後単価';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shiiresaki .= ' ,M_企業.企業略称 AS FC_店舗名';
        } else {
            $sql_Shiiresaki .= ' ,M_店舗.店舗名称 AS FC_店舗名';
        }
        $sql_Shiiresaki .= '     ,M_企業仕入先.仕入先略称 AS 仕入先略称';
        $sql_Shiiresaki .= "     ,'' AS 大分類名";

        //***** FROM *****
        $sql_Shiiresaki .= ' FROM M_企業仕入先';

        //***** JOIN *****
        $sql_Shiiresaki .= ' LEFT JOIN';
        $sql_Shiiresaki .= '    M_店舗';
        $sql_Shiiresaki .= ' ON M_店舗.企業CD = M_企業仕入先.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shiiresaki .= ' LEFT JOIN';
            $sql_Shiiresaki .= ' M_企業';
            $sql_Shiiresaki .= ' ON';
            $sql_Shiiresaki .= '     M_店舗.FCｵｰﾅｰ企業CD = M_企業.企業CD';
        }
        $sql_Shiiresaki .= ' LEFT JOIN';
        $sql_Shiiresaki .= '    M_店舗仕入先選択';
        $sql_Shiiresaki .= ' ON M_店舗.企業CD = M_店舗仕入先選択.企業CD';
        $sql_Shiiresaki .= ' AND M_店舗.店舗CD = M_店舗仕入先選択.店舗CD';
        $sql_Shiiresaki .= ' AND M_企業仕入先.仕入先CD = M_店舗仕入先選択.仕入先CD';

        //***** JOIN 現情報 *****
        $sql_Shiiresaki .= ' LEFT JOIN';
        $sql_Shiiresaki .= '    M_店舗仕入単価設定 現情報';
        $sql_Shiiresaki .= ' ON M_店舗.企業CD = 現情報.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shiiresaki .= ' AND M_店舗.FCｵｰﾅｰ企業CD = 現情報.FCｵｰﾅｰ企業CD';
            $sql_Shiiresaki .= ' AND 現情報.店舗CD = 0';
        } else {
            $sql_Shiiresaki .= ' AND 現情報.FCｵｰﾅｰ企業CD = 0';
            $sql_Shiiresaki .= ' AND M_店舗.店舗CD = 現情報.店舗CD';
        }
        $sql_Shiiresaki .= ' AND M_企業仕入先.仕入先CD = 現情報.仕入先CD';
        $sql_Shiiresaki .= ' AND 現情報.大分類CD = 0';
        $sql_Shiiresaki .= " AND 現情報.企業食材CD = '' ";
        $sql_Shiiresaki .= " AND 現情報.開始日 = '0000/00/00'";

        //***** JOIN 新情報 *****
        $sql_Shiiresaki .= ' LEFT JOIN';
        $sql_Shiiresaki .= '    M_店舗仕入単価設定 新情報';
        $sql_Shiiresaki .= ' ON M_店舗.企業CD = 新情報.企業CD';

        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shiiresaki .= ' AND M_店舗.FCｵｰﾅｰ企業CD = 現情報.FCｵｰﾅｰ企業CD';
            $sql_Shiiresaki .= ' AND 現情報.店舗CD = 0';
        } else {
            $sql_Shiiresaki .= ' AND 現情報.FCｵｰﾅｰ企業CD = 0';
            $sql_Shiiresaki .= ' AND M_店舗.店舗CD = 現情報.店舗CD';
        }
        $sql_Shiiresaki .= ' AND M_企業仕入先.仕入先CD = 新情報.仕入先CD';
        $sql_Shiiresaki .= ' AND 新情報.大分類CD = 0';
        $sql_Shiiresaki .= " AND 新情報.企業食材CD = '' ";
        $sql_Shiiresaki .= " AND 新情報.開始日 <> '0000/00/00'";

        //***** WHERE *****
        $sql_Shiiresaki .= ' WHERE';
        $sql_Shiiresaki .= '         M_店舗.企業CD = :kigyoCode_Shiire';
        $params['kigyoCode_Shiire'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $sql_Shiiresaki .= '     AND M_店舗.FC区分 = 1';
        $sql_Shiiresaki .= '     AND M_店舗.店舗区分 <> 2';
        if ($criteria['priceSettingTani'] < 3) {
            //--- FCｵｰﾅｰ選択
            $sql_Shiiresaki .= ' AND M_店舗.FCｵｰﾅｰ企業CD > 0';
            if ($criteria['fcOwner'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['fcOwner'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':fc_Shiire_' . $suffix;
                    $params['fc_Shiire_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Shiiresaki .= ' AND M_店舗.FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
            }
        } else {
            //--- 店舗選択
            if ($criteria['tenpo'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['tenpo'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':tenpo_Shiire_' . $suffix;
                    $params['tenpo_Shiire_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Shiiresaki .= ' AND M_店舗.店舗CD IN (' . implode(',', $parameterList) . ')';
            }
        }
        //--- 仕入先選択
        if ($criteria['shiiresaki'] <> '0') {
            $sql_Shiiresaki .= ' AND M_企業仕入先.仕入先CD = :shiire_Shiire';
            $params['shiire_Shiire'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
        }
        //--- 検索条件「取扱終了」　含まない場合の条件
        if ($criteria['handingEnd'] <> 1) {
            $sql_Shiiresaki .= ' AND (M_店舗仕入先選択.取引終了日 IS NULL';
            $sql_Shiiresaki .= '      OR M_店舗仕入先選択.取引終了日 >= :sysDate_Shiire)';
            $params['sysDate_Shiire'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        }
        //--- 価格設定
        switch ($criteria['priceSettingExists']) {
            case '9';  //--- 全て
                break;
            case '0';  //--- 未設定
                $sql_Shiiresaki .= '         AND 現情報.企業CD Is Null';
                break;
            case '1';  //--- 設定済
                $sql_Shiiresaki .= '         AND 現情報.企業CD Is Not Null';
                break;
        }

        return ['sql' => $sql_Shiiresaki, 'params' => $params];
    }

    /**
     * 明細取得用SQL作成(価格設定) ◆大分類単位◆
     *
     *
     * @param array $criteria
     * @return array 明細取得用SQL,パラメーター
     */
    private function createSqlMeisai_Daibunrui(array $criteria): array
    {
        $params = [];

        $sql_Daibunrui = 'SELECT DISTINCT TOP 1001';
        $sql_Daibunrui .= '    4 AS 単位NO';
        $sql_Daibunrui .= '    ,M_店舗.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Daibunrui .= ',M_店舗.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Daibunrui .= ',M_店舗.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Daibunrui .= '    ,M_企業仕入先.仕入先CD';
        } else {
            $sql_Daibunrui .= '    ,Null AS 仕入先CD';
        }
        $sql_Daibunrui .= '    ,M_大分類.大分類CD';
        $sql_Daibunrui .= '    ,Null AS 企業食材CD';
        $sql_Daibunrui .= '    ,M_大分類.大分類名称';
        $sql_Daibunrui .= "    ,'' AS 規格";
        $sql_Daibunrui .= '    , NULL AS マスタ単価';
        $sql_Daibunrui .= '    , NULL AS 新単価開始日';
        $sql_Daibunrui .= '    , NULL AS 新マスタ単価';
        $sql_Daibunrui .= '    , NULL AS 取扱開始日';
        $sql_Daibunrui .= '    ,現情報.UP率 AS 現_UP率';
        $sql_Daibunrui .= '    ,現情報.UP額 AS 現_UP額';
        $sql_Daibunrui .= '    ,Null AS 現_適用後単価';
        $sql_Daibunrui .= '    ,新情報.開始日 AS 新_開始日';
        $sql_Daibunrui .= '    ,新情報.UP率 AS 新_UP率';
        $sql_Daibunrui .= '    ,新情報.UP額 AS 新_UP額';
        $sql_Daibunrui .= '    ,Null AS 新_適用後単価';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Daibunrui .= ',M_企業.企業略称 AS FC_店舗名';
        } else {
            $sql_Daibunrui .= ',M_店舗.店舗名称 AS FC_店舗名';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Daibunrui .= ',M_企業仕入先.仕入先略称 AS 仕入先略称';
        } else {
            $sql_Daibunrui .= ",'' AS 仕入先略称";
        }
        $sql_Daibunrui .= '    ,M_大分類.大分類名称 AS 大分類名称';

        //***** FROM *****
        $sql_Daibunrui .= ' FROM M_大分類';

        //***** JOIN *****
        $sql_Daibunrui .= ' LEFT JOIN';
        $sql_Daibunrui .= '   M_店舗';
        $sql_Daibunrui .= ' ON M_店舗.企業CD = M_大分類.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Daibunrui .= ' LEFT JOIN';
            $sql_Daibunrui .= ' M_企業';
            $sql_Daibunrui .= ' ON';
            $sql_Daibunrui .= '    M_店舗.FCｵｰﾅｰ企業CD = M_企業.企業CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Daibunrui .= ' LEFT JOIN';
            $sql_Daibunrui .= ' M_企業仕入先';
            $sql_Daibunrui .= ' ON';
            $sql_Daibunrui .= '    M_店舗.企業CD = M_企業仕入先.企業CD';
            $sql_Daibunrui .= ' LEFT JOIN';
            $sql_Daibunrui .= ' M_店舗仕入先選択';
            $sql_Daibunrui .= ' ON';
            $sql_Daibunrui .= '    M_店舗.企業CD = M_店舗仕入先選択.企業CD';
            $sql_Daibunrui .= ' AND M_店舗.店舗CD = M_店舗仕入先選択.店舗CD';
            $sql_Daibunrui .= ' AND M_企業仕入先.仕入先CD = M_店舗仕入先選択.仕入先CD';
        }

        //***** JOIN 現情報 *****
        $sql_Daibunrui .= ' LEFT JOIN';
        $sql_Daibunrui .= '   M_店舗仕入単価設定 現情報';
        $sql_Daibunrui .= ' ON M_店舗.企業CD = 現情報.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Daibunrui .= ' AND M_店舗.FCｵｰﾅｰ企業CD = 現情報.FCｵｰﾅｰ企業CD';
            $sql_Daibunrui .= ' AND 現情報.店舗CD = 0';
        } else {
            $sql_Daibunrui .= ' AND 現情報.FCｵｰﾅｰ企業CD = 0';
            $sql_Daibunrui .= ' AND M_店舗.店舗CD = 現情報.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Daibunrui .= ' AND M_企業仕入先.仕入先CD = 現情報.仕入先CD';
        } else {
            $sql_Daibunrui .= ' AND 現情報.仕入先CD = 0';
        }
        $sql_Daibunrui .= ' AND M_大分類.大分類CD = 現情報.大分類CD';
        $sql_Daibunrui .= " AND 現情報.企業食材CD = '' ";
        $sql_Daibunrui .= " AND 現情報.開始日 = '0000/00/00'";

        //***** JOIN 新情報 *****
        $sql_Daibunrui .= ' LEFT JOIN';
        $sql_Daibunrui .= '   M_店舗仕入単価設定 新情報';
        $sql_Daibunrui .= ' ON M_店舗.企業CD = 新情報.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Daibunrui .= ' AND M_店舗.FCｵｰﾅｰ企業CD = 新情報.FCｵｰﾅｰ企業CD';
            $sql_Daibunrui .= ' AND 新情報.店舗CD = 0';
        } else {
            $sql_Daibunrui .= ' AND 新情報.FCｵｰﾅｰ企業CD = 0';
            $sql_Daibunrui .= ' AND M_店舗.店舗CD = 新情報.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Daibunrui .= ' AND M_企業仕入先.仕入先CD = 新情報.仕入先CD';
        } else {
            $sql_Daibunrui .= ' AND 新情報.仕入先CD = 0';
        }
        $sql_Daibunrui .= ' AND M_大分類.大分類CD = 新情報.大分類CD';
        $sql_Daibunrui .= " AND 新情報.企業食材CD = ''";
        $sql_Daibunrui .= " AND 新情報.開始日 <> '0000/00/00'";


        $sql_Daibunrui .= ' WHERE';
        $sql_Daibunrui .= '        M_店舗.企業CD = :kigyoCode_Daibunrui';
        $params['kigyoCode_Daibunrui'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $sql_Daibunrui .= '    AND M_店舗.FC区分 = 1';
        $sql_Daibunrui .= '    AND M_店舗.店舗区分 <> 2';
        if ($criteria['priceSettingTani'] < 3) {
            //--- FCｵｰﾅｰ選択
            $sql_Daibunrui .= ' AND M_店舗.FCｵｰﾅｰ企業CD > 0';
            if ($criteria['fcOwner'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['fcOwner'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':fc_Daibunrui_' . $suffix;
                    $params['fc_Daibunrui_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Daibunrui .= ' AND M_店舗.FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
            }
        } else {
            //--- 店舗選択
            if ($criteria['tenpo'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['tenpo'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':tenpo_Daibunrui_' . $suffix;
                    $params['tenpo_Daibunrui_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Daibunrui .= ' AND M_店舗.店舗CD IN (' . implode(',', $parameterList) . ')';
            }
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {

            //--- 仕入先が選択された場合
            if ($criteria['shiiresaki'] <> '0') {
                $sql_Daibunrui .= ' AND M_企業仕入先.仕入先CD = :shiire_Daibunrui';
                $params['shiire_Daibunrui'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
            }

            //--- 検索条件「取扱終了」　含まない場合
            if ($criteria['handingEnd'] <> 1) {
                $sql_Daibunrui .= ' AND (M_店舗仕入先選択.取引終了日 IS NULL';
                $sql_Daibunrui .= '     OR M_店舗仕入先選択.取引終了日 >= :sysDate_Daibunrui)';
                $params['sysDate_Daibunrui'] = ['type' => 'string', 'value' => $criteria['baseDate']];
            }
        }
        //--- 大分類選択
        if ($criteria['kensakuDisplay_daibunrui'] === '1' && $criteria['daibunrui'] <> '0') {
            $sql_Daibunrui .= ' AND M_大分類.大分類CD = :daibunrui_Daibunrui';
            $params['daibunrui_Daibunrui'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
        }
        //--- 価格設定
        switch ($criteria['priceSettingExists']) {
            case '9';  //--- 全て
                break;
            case '0';  //--- 未設定
                $sql_Daibunrui .= '    AND 現情報.企業CD Is Null';
                break;
            case '1';  //--- 設定済
                $sql_Daibunrui .= '    AND 現情報.企業CD Is Not Null';
                break;
        }

        return ['sql' => $sql_Daibunrui, 'params' => $params];
    }

    /**
     * 明細取得用SQL作成(価格設定) ◆食材単位◆
     *
     *
     * @param array $criteria
     * @return array 明細取得用SQL,パラメーター
     */
    private function createSqlMeisai_Shokuzai(array $criteria): array
    {
        $params = [];

        $sql_Shokuzai = 'SELECT TOP 1001';
        $sql_Shokuzai .= '       5 AS 単位NO';
        $sql_Shokuzai .= '     , WK_食材.企業CD';
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '     , WK_食材.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shokuzai .= '     , WK_食材.店舗CD';
        }
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '     , WK_食材.仕入先CD';
        } else {
            $sql_Shokuzai .= '     , Null AS 仕入先CD';
        }
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '     , WK_食材.大分類CD';
        } else {
            $sql_Shokuzai .= '     , Null AS 大分類CD';
        }
        $sql_Shokuzai .= '     , WK_食材.企業食材CD';
        $sql_Shokuzai .= '     , WK_食材.企業食材名称';
        $sql_Shokuzai .= "     , IsNull( WK_食材.規格 , '' ) AS 規格";
        //--- マスタ情報
        $sql_Shokuzai .= '     , WK_食材.本部旧売価 AS マスタ単価';
        $sql_Shokuzai .= '     , WK_食材.新単価開始日 AS 新単価開始日';
        $sql_Shokuzai .= '     , WK_食材.本部新売価 AS 新マスタ単価';
        $sql_Shokuzai .= '     , WK_食材.取扱開始日 AS 取扱開始日';
        //--- 現情報
        $sql_Shokuzai .= '     , WK_食材.UP率_現';
        $sql_Shokuzai .= '     , WK_食材.UP額_現';
        $sql_Shokuzai .= "     , CASE WHEN WK_食材.基準日 < IsNull( WK_食材.新単価開始日 , '9999/99/99' )";
        $sql_Shokuzai .= '            THEN dbo.fn_GetTenpoShiireTanka';
        $sql_Shokuzai .= '                       (WK_食材.本部旧売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗旧売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                        , WK_食材.UP率_現';
        $sql_Shokuzai .= '                        , WK_食材.UP額_現';
        $sql_Shokuzai .= '                        , WK_食材.端数処理区分';
        $sql_Shokuzai .= '                        , WK_食材.端数桁数';
        $sql_Shokuzai .= '                       )';
        $sql_Shokuzai .= '            ELSE dbo.fn_GetTenpoShiireTanka';
        $sql_Shokuzai .= '                       (WK_食材.本部新売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗新売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                        , WK_食材.UP率_現';
        $sql_Shokuzai .= '                        , WK_食材.UP額_現';
        $sql_Shokuzai .= '                        , WK_食材.端数処理区分';
        $sql_Shokuzai .= '                        , WK_食材.端数桁数';
        $sql_Shokuzai .= '                       )';
        $sql_Shokuzai .= '        END AS 店舗売価_現';
        //--- 新情報
        $sql_Shokuzai .= '     , WK_食材.開始日_新';
        $sql_Shokuzai .= '     , WK_食材.UP率_新';
        $sql_Shokuzai .= '     , WK_食材.UP額_新';
        $sql_Shokuzai .= "     , CASE WHEN WK_食材.基準日 < IsNull( WK_食材.新単価開始日 , '9999/99/99' ) AND WK_食材.開始日_新 < IsNull( WK_食材.新単価開始日 , '9999/99/99' )";
        $sql_Shokuzai .= '            THEN dbo.fn_GetTenpoShiireTanka';
        $sql_Shokuzai .= '                       (WK_食材.本部旧売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗旧売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                        , WK_食材.UP率_新';
        $sql_Shokuzai .= '                        , WK_食材.UP額_新';
        $sql_Shokuzai .= '                        , WK_食材.端数処理区分';
        $sql_Shokuzai .= '                        , WK_食材.端数桁数';
        $sql_Shokuzai .= '                       )';
        $sql_Shokuzai .= '            ELSE dbo.fn_GetTenpoShiireTanka';
        $sql_Shokuzai .= '                       (WK_食材.本部新売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗新売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                        , WK_食材.UP率_新';
        $sql_Shokuzai .= '                        , WK_食材.UP額_新';
        $sql_Shokuzai .= '                        , WK_食材.端数処理区分';
        $sql_Shokuzai .= '                        , WK_食材.端数桁数';
        $sql_Shokuzai .= '                       )';
        $sql_Shokuzai .= '        END AS 店舗売価_新';
        $sql_Shokuzai .= '     , WK_食材.FC_店舗名';
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '     , WK_食材.仕入先名 AS 仕入先略称';
        } else {
            $sql_Shokuzai .= "     , '' AS 仕入先略称";
        }
        //--- 大分類も単位指定の場合
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '     , WK_食材.大分類名 AS 大分類名称';
        } else {
            $sql_Shokuzai .= "     , '' AS 大分類名称";
        }
        //■FROM
        $sql_Shokuzai .= '  FROM (SELECT WK_マスタ.企業CD';
        $sql_Shokuzai .= '             , WK_マスタ.FCｵｰﾅｰ企業CD';
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '             , M_企業.企業略称 AS FC_店舗名';
        } else {
            $sql_Shokuzai .= '             , WK_マスタ.店舗CD';
            $sql_Shokuzai .= '             , WK_マスタ.店舗名称 AS FC_店舗名';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '             , WK_マスタ.仕入先CD';
            $sql_Shokuzai .= '             , M_企業仕入先.仕入先略称 AS 仕入先名';
        } else {
            $sql_Shokuzai .= "             , '' AS 仕入先名";
        }
        //--- 大分類も単位指定の場合
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '             , WK_マスタ.大分類CD';
            $sql_Shokuzai .= '             , M_大分類.大分類名称 AS 大分類名';
        } else {
            $sql_Shokuzai .= "             , '' AS 大分類名";
        }
        $sql_Shokuzai .= '             , WK_マスタ.企業食材CD';
        $sql_Shokuzai .= '             , WK_マスタ.企業食材名称';
        $sql_Shokuzai .= '             , WK_マスタ.規格';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_現.UP率 AS UP率_現';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_現.UP額 AS UP額_現';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_新.開始日 AS 開始日_新';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_新.UP額 AS UP額_新';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_新.UP率 AS UP率_新';
        $sql_Shokuzai .= '             , :sysShokuzaiDate_00 AS 基準日';
        $params['sysShokuzaiDate_00'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        $sql_Shokuzai .= '             , WK_マスタ.新単価開始日';
        $sql_Shokuzai .= '             , WK_マスタ.本部旧売価';
        $sql_Shokuzai .= '             , WK_マスタ.店舗旧売価';
        $sql_Shokuzai .= '             , WK_マスタ.本部新売価';
        $sql_Shokuzai .= '             , WK_マスタ.店舗新売価';
        $sql_Shokuzai .= '             , WK_マスタ.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '             , WK_マスタ.取扱開始日';
        $sql_Shokuzai .= '             , IsNull(M_店舗仕入単価端数設定_FC.端数処理区分, M_店舗仕入単価端数設定_企業.端数処理区分) As 端数処理区分';
        $sql_Shokuzai .= '             , IsNull(M_店舗仕入単価端数設定_FC.端数桁数, M_店舗仕入単価端数設定_企業.端数桁数) As 端数桁数';

        //***** FROM *****
        $sql_Shokuzai .= '          FROM (SELECT VM_店舗使用食材一覧.企業CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD';
        if ($criteria['priceSettingTani'] >= 3) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗CD';
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗名称';
        }
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.仕入先CD';
        }
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.大分類CD';
        }
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材名称';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.規格';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.新単価開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.終了日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.取扱開始日';
        $sql_Shokuzai .= '                  FROM VM_店舗使用食材一覧 WITH(NOLOCK)';
        $sql_Shokuzai .= '                       LEFT JOIN';
        $sql_Shokuzai .= '                       M_店舗 WITH(NOLOCK)';
        $sql_Shokuzai .= '                       ON';
        $sql_Shokuzai .= '                           VM_店舗使用食材一覧.企業CD = M_店舗.企業CD';
        $sql_Shokuzai .= '                       AND VM_店舗使用食材一覧.店舗CD = M_店舗.店舗CD';
        $sql_Shokuzai .= '                 WHERE VM_店舗使用食材一覧.企業CD = :shokuzaiKigyoCode_00';
        $params['shokuzaiKigyoCode_00'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $sql_Shokuzai .= '                   AND 店舗単価適用ﾌﾗｸﾞ = 1';
        $sql_Shokuzai .= '                   AND M_店舗.FC区分 = 1';
        $sql_Shokuzai .= '                   AND M_店舗.店舗区分 <> 2';
        $sql_Shokuzai .= '                   AND 半製品区分 = 0';
        //--- 仕入先単位が含まれず、食材ﾁｪｯｸありで仕入先ｾﾚｸﾄ選択時、VM_店舗使用食材一覧の仕入先で絞込み
        if (($criteria['priceSettingTani'] % 2) <> 0 && $criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shiiresaki'] <> '0') {
            $sql_Shokuzai .= '                   AND VM_店舗使用食材一覧.仕入先CD = :shiire_Shokuzai_00';
            $params['shiire_Shokuzai_00'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
        }
        //大分類ﾁｪｯｸなし、食材ﾁｪｯｸありで大分類ｾﾚｸﾄ選択時、VM_店舗使用食材一覧の大分類で絞込み
        if ($criteria['kensakuDisplay_daibunrui'] === '0' && $criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['daibunrui'] <> '0') {
            $sql_Shokuzai .= '                   AND VM_店舗使用食材一覧.大分類CD = :daibunrui_Shokuzai_0';
            $params['daibunrui_Shokuzai_0'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
        }
        //仕入先の単位指定ではない場合 ⇒ システム日時点の仕入先を選択
        if (($criteria['priceSettingTani'] % 2) <> 0) {
            $sql_Shokuzai .= '                     AND VM_店舗使用食材一覧.開始日 <= :sysShokuzaiDate_01';
            $sql_Shokuzai .= '                     AND VM_店舗使用食材一覧.終了日 > :sysShokuzaiDate_02';
            $params['sysShokuzaiDate_01'] = ['type' => 'string', 'value' => $criteria['baseDate']];
            $params['sysShokuzaiDate_02'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        }
        if ($criteria['priceSettingTani'] < 3) {
            //--- FCｵｰﾅｰ選択
            $sql_Shokuzai .= '   AND M_店舗.FCｵｰﾅｰ企業CD > 0';
            if ($criteria['fcOwner'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['fcOwner'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':fc_Shokuzai_' . $suffix;
                    $params['fc_Shokuzai_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Shokuzai .= '   AND M_店舗.FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
            }
        } else {
            //--- 店舗選択
            if ($criteria['tenpo'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['tenpo'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':tenpo_Shokuzai_' . $suffix;
                    $params['tenpo_Shokuzai_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Shokuzai .= '   AND M_店舗.店舗CD IN (' . implode(',', $parameterList) . ')';
            }
        }
        //--- 仕入先選択
        if ($criteria['shiiresaki'] <> '0' && ($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '   AND VM_店舗使用食材一覧.仕入先CD = :shiire_Shokuzai_01';
            $params['shiire_Shokuzai_01'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
        }
        //--- 大分類選択
        if ($criteria['kensakuDisplay_daibunrui'] === '1' && $criteria['daibunrui'] <> '0') {
            $sql_Shokuzai .= '   AND VM_店舗使用食材一覧.大分類CD = :daibunrui_Shokuzai_1';
            $params['daibunrui_Shokuzai_1'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
        }
        //--- 食材ｺｰﾄﾞ（From）
        if ($criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shokuzaiCodeFrom'] <> '') {
            $sql_Shokuzai .= '   AND (VM_店舗使用食材一覧.企業食材CD >= :shokuzaiCodeFrom)';
            $params['shokuzaiCodeFrom'] = ['type' => 'string', 'value' => $criteria['shokuzaiCodeFrom']];
        }
        //--- 食材ｺｰﾄﾞ（To）
        if ($criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shokuzaiCodeTo'] <> '') {
            $sql_Shokuzai .= '   AND (VM_店舗使用食材一覧.企業食材CD <= :shokuzaiCodeTo)';
            $params['shokuzaiCodeTo'] = ['type' => 'string', 'value' => $criteria['shokuzaiCodeTo']];
        }
        //--- 食材名称
        if ($criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shokuzaiName'] <> '') {
            $sql_Shokuzai .= '   AND VM_店舗使用食材一覧.企業食材名称 like :shokuzaiName ';
            $params['shokuzaiName'] = ['type' => 'string', 'value' => $this->formatToFuzzySearch($criteria['shokuzaiName'])];
        }

        $sql_Shokuzai .= '                 GROUP BY';
        $sql_Shokuzai .= '                       VM_店舗使用食材一覧.企業CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD';
        if ($criteria['priceSettingTani'] >= 3) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗CD';
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗名称';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.仕入先CD';
        }
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.大分類CD';
        }
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材名称';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.規格';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.新単価開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.終了日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.取扱開始日';
        //--- 検索条件「取扱終了」　含まない場合の条件
        if ($criteria['handingEnd'] <> 1) {
            $sql_Shokuzai .= '                HAVING (    MIN(VM_店舗使用食材一覧.取扱終了日) >= :sysShokuzaiDate_03)';
            $params['sysShokuzaiDate_03'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        }
        $sql_Shokuzai .= '               ) WK_マスタ';
        //****** 現情報JOIN ******
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               (SELECT *';
        $sql_Shokuzai .= '                  FROM M_店舗仕入単価設定 WITH(NOLOCK)';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD <> 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD = 0';
        } else {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD = 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD <> 0';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD <> 0';
        } else {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD = 0';
        }
        $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.大分類CD = 0';
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.企業食材CD <> '' ";
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.開始日 = '0000/00/00'";
        $sql_Shokuzai .= '               ) WK_店舗仕入単価設定_食材_現';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = WK_店舗仕入単価設定_食材_現.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '           AND WK_マスタ.FCｵｰﾅｰ企業CD = WK_店舗仕入単価設定_食材_現.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shokuzai .= '           AND WK_マスタ.店舗CD = WK_店舗仕入単価設定_食材_現.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '           AND WK_マスタ.仕入先CD = WK_店舗仕入単価設定_食材_現.仕入先CD';
        }
        $sql_Shokuzai .= '           AND WK_マスタ.企業食材CD = WK_店舗仕入単価設定_食材_現.企業食材CD';
        //****** 新情報JOIN ******
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               (SELECT *';
        $sql_Shokuzai .= '                  FROM M_店舗仕入単価設定 WITH(NOLOCK)';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD <> 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD = 0';
        } else {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD = 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD <> 0';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD <> 0';
        } else {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD = 0';
        }
        $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.大分類CD = 0';
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.企業食材CD <> ''";
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.開始日 <> '0000/00/00'";
        $sql_Shokuzai .= '               ) WK_店舗仕入単価設定_食材_新';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = WK_店舗仕入単価設定_食材_新.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '           AND WK_マスタ.FCｵｰﾅｰ企業CD = WK_店舗仕入単価設定_食材_新.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shokuzai .= '           AND WK_マスタ.店舗CD = WK_店舗仕入単価設定_食材_新.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '           AND WK_マスタ.仕入先CD = WK_店舗仕入単価設定_食材_新.仕入先CD';
        }
        $sql_Shokuzai .= '           AND WK_マスタ.企業食材CD = WK_店舗仕入単価設定_食材_新.企業食材CD';
        //****** その他JOIN ******
        //--- FC
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '          LEFT JOIN';
            $sql_Shokuzai .= '               M_企業 WITH(NOLOCK)';
            $sql_Shokuzai .= '            ON WK_マスタ.FCｵｰﾅｰ企業CD = M_企業.企業CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '          LEFT JOIN';
            $sql_Shokuzai .= '               M_企業仕入先 WITH(NOLOCK)';
            $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_企業仕入先.企業CD';
            $sql_Shokuzai .= '           AND WK_マスタ.仕入先CD =M_企業仕入先.仕入先CD';
        }
        //--- 大分類も単位指定の場合
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '          LEFT JOIN';
            $sql_Shokuzai .= '               M_大分類 WITH(NOLOCK)';
            $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_大分類.企業CD';
            $sql_Shokuzai .= '           AND WK_マスタ.大分類CD = M_大分類.大分類CD';
        }
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               M_店舗仕入単価端数設定 M_店舗仕入単価端数設定_FC WITH(NOLOCK)';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_店舗仕入単価端数設定_FC.企業CD';
        $sql_Shokuzai .= '           AND WK_マスタ.FCｵｰﾅｰ企業CD = M_店舗仕入単価端数設定_FC.FCｵｰﾅｰ企業CD';
        $sql_Shokuzai .= '           AND M_店舗仕入単価端数設定_FC.FCｵｰﾅｰ企業CD <> 0';
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               M_店舗仕入単価端数設定 M_店舗仕入単価端数設定_企業 WITH(NOLOCK)';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_店舗仕入単価端数設定_企業.企業CD';
        $sql_Shokuzai .= '           AND M_店舗仕入単価端数設定_企業.FCｵｰﾅｰ企業CD = 0';
        //--- 価格設定
        switch ($criteria['priceSettingExists']) {
            case '9';  //--- 全て
                break;
            case '0';  //--- 未設定
                $sql_Shokuzai .= '         WHERE WK_店舗仕入単価設定_食材_現.企業CD Is Null';
                break;
            case '1'; //--- 設定済
                $sql_Shokuzai .= '         WHERE WK_店舗仕入単価設定_食材_現.企業CD Is Not Null';
                break;
        }
        $sql_Shokuzai .= '       ) WK_食材';
        $sql_Shokuzai .= ' WHERE WK_食材.企業CD = :shokuzaiKigyoCode_01';
        $params['shokuzaiKigyoCode_01'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];

        return ['sql' => $sql_Shokuzai, 'params' => $params];
    }

    //endregion

    //region 登録レイヤ画面で利用するメソッド
    /**
     * M_店舗仕入単価設定の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 店舗リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPriceSettingData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    現設定.UP率 AS 現_UP率
    , 現設定.UP額 AS 現_UP額
    , 新設定.開始日 AS 新_開始日
    , 新設定.UP率 AS 新_UP率
    , 新設定.UP額 AS 新_UP額
FROM
    (
        SELECT
            *
        FROM
            M_店舗仕入単価設定 WITH(NOLOCK)
        WHERE
            企業CD = :kigyoCode00
            AND 仕入先CD = :shiiresakiCode00
            AND FCｵｰﾅｰ企業CD = :fcOwnerCode00
            AND 店舗CD = :tenpoCode00
            AND 大分類CD = :daibunruiCode00
            AND 企業食材CD = :shokuzaiCode00
            AND 開始日 = '0000/00/00'
    ) AS 現設定
    LEFT JOIN (
        SELECT
            *
        FROM
            M_店舗仕入単価設定 WITH(NOLOCK)
        WHERE
            企業CD = :kigyoCode01
            AND 仕入先CD = :shiiresakiCode01
            AND FCｵｰﾅｰ企業CD = :fcOwnerCode01
            AND 店舗CD = :tenpoCode01
            AND 大分類CD = :daibunruiCode01
            AND 企業食材CD = :shokuzaiCode01
            AND 開始日 <> '0000/00/00'
    ) AS 新設定
        ON 現設定.企業CD = 新設定.企業CD
        AND 現設定.仕入先CD = 新設定.仕入先CD
        AND 現設定.FCｵｰﾅｰ企業CD = 新設定.FCｵｰﾅｰ企業CD
        AND 現設定.店舗CD = 新設定.店舗CD
        AND 現設定.大分類CD = 新設定.大分類CD
        AND 現設定.企業食材CD = 新設定.企業食材CD

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode00', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode00', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('fcOwnerCode00', $requestData['fcOwnerCode']);
        $stmt->bindIntValue('tenpoCode00', $requestData['tenpoCode']);
        $stmt->bindIntValue('daibunruiCode00', $requestData['daibunruiCode']);
        $stmt->bindStrValue('shokuzaiCode00', $requestData['shokuzaiCode']);
        $stmt->bindIntValue('kigyoCode01', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode01', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('fcOwnerCode01', $requestData['fcOwnerCode']);
        $stmt->bindIntValue('tenpoCode01', $requestData['tenpoCode']);
        $stmt->bindIntValue('daibunruiCode01', $requestData['daibunruiCode']);
        $stmt->bindStrValue('shokuzaiCode01', $requestData['shokuzaiCode']);

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す
            return array();
        }
    }

    /**
     * 登録処理。
     *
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
        //INSERT実行(現設定)
        $count = $this->insertMasterTable_now($requestData, $updateDateTime);
        //INSERT実行(新設定)
        if (($requestData['hasOldSetting'] === "1" && $requestData['updateMode'] === '0') || ($requestData['hasNewSetting'] === "1")) {
            $count = $count + $this->insertMasterTable_new($requestData, $updateDateTime);
        }

        return $count;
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
     * [M_店舗仕入単価設定]削除処理
     *
     * @param array $requestData
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMasterTable(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE
FROM
    M_店舗仕入単価設定
WHERE
    企業CD = :kigyoCode
    AND FCｵｰﾅｰ企業CD = :fcOwnerCode
    AND 店舗CD = :tenpoCode
    AND 仕入先CD = :shiiresakiCode
    AND 大分類CD = :daibunruiCode
    AND 企業食材CD = :shokuzaiCode

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('fcOwnerCode', $requestData['fcOwnerCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('daibunruiCode', $requestData['daibunruiCode']);
        $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode']);
        //SQL実行
        $stmt->executeSql();
    }


    /**
     * [M_店舗仕入単価設定]のレコード登録処理(現設定)。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMasterTable_now(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT
INTO M_店舗仕入単価設定(
    企業CD
    , 仕入先CD
    , FCｵｰﾅｰ企業CD
    , 店舗CD
    , 大分類CD
    , 企業食材CD
    , 開始日
    , 終了日
    , UP率
    , UP額
    , ﾕｰｻﾞID
    , 更新日付
)
VALUES (
    :kigyoCode
    , :shiiresakiCode
    , :fcOwnerCode
    , :tenpoCode
    , :daibunruiCode
    , :shokuzaiCode
    , '0000/00/00'
    , :endDate
    , :upRate
    , :upPrice
    , :logonUserId
    , :updateDateTime
)
SQL;
        //パターン毎に値を変数に代入
        if (!$requestData['hasOldSetting']) {
            //新規登録
            $settingKubun = $requestData['settingKubun_now'];
            $priceSetting = $requestData['priceSetting_now'];
        } elseif (!$requestData['hasNewSetting']) {
            //現情報があり、新情報がない場合
            $settingKubun = $requestData['settingKubun_now'];
            $priceSetting = $requestData['priceSetting_now'];
        } else {
            //現情報があり、新情報もある場合
            if ($requestData['updateMode'] === '0') {
                //更新モード：新価格登録
                $settingKubun = $requestData['settingKubun_now_new'];
                $priceSetting = $requestData['priceSetting_now_new'];
            } else {
                //更新モード：データ修正
                $settingKubun = $requestData['settingKubun_now_old'];
                $priceSetting = $requestData['priceSetting_now_old'];
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('fcOwnerCode', $requestData['fcOwnerCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('daibunruiCode', $requestData['daibunruiCode']);
        $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode']);
        //終了日
        if (!$requestData['hasOldSetting'] || (!$requestData['hasNewSetting'] && $requestData['updateMode'] === '1')) {
            //新規登録 or 現情報があり新情報がない場合(更新モード：データ修正)
            $stmt->bindStrValue('endDate', '9999/99/99');
        } elseif (!$requestData['hasNewSetting'] || $requestData['updateMode'] === '0') {
            //現情報があり新情報がない場合(更新モード：新価格登録) or 現情報があり新情報もある場合(更新モード：新価格登録)
            $stmt->bindStrValue('endDate', $requestData['reserveDate_new']);
        } else {
            //現情報があり新情報もある場合(更新モード：データ修正)
            $stmt->bindStrValue('endDate', $requestData['reserveDate_now']);
        }
        //UP率、UP額
        switch ($settingKubun) {
            case 0;
                //UP率
                $stmt->bindDecValue('upRate', number_format(($priceSetting / 100) + 1, 3, '.', ''));
                $stmt->bindIntValue('upPrice', 0);
                break;
            case 1;
                //UP額
                $stmt->bindIntValue('upRate', 1);
                $stmt->bindDecValue('upPrice', $priceSetting);
                break;
            case 2;
                //金額
                $stmt->bindIntValue('upRate', 0);
                $stmt->bindDecValue('upPrice', $priceSetting);
                break;
        }
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * [M_店舗仕入単価設定]のレコード登録処理(新設定)。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMasterTable_new(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT
INTO M_店舗仕入単価設定(
    企業CD
    , 仕入先CD
    , FCｵｰﾅｰ企業CD
    , 店舗CD
    , 大分類CD
    , 企業食材CD
    , 開始日
    , 終了日
    , UP率
    , UP額
    , ﾕｰｻﾞID
    , 更新日付
)
VALUES (
    :kigyoCode
    , :shiiresakiCode
    , :fcOwnerCode
    , :tenpoCode
    , :daibunruiCode
    , :shokuzaiCode
    , :startDate
    , '9999/99/99'
    , :upRate
    , :upPrice
    , :logonUserId
    , :updateDateTime
)
SQL;

        //パターン毎に値を変数に代入
        if (!$requestData['hasNewSetting']) {
            //現情報があり、新情報がない場合
            //更新モード：新価格登録
            $settingKubun = $requestData['settingKubun_new_new'];
            $priceSetting = $requestData['priceSetting_new_new'];
        } else {
            //現情報があり、新情報もある場合
            if ($requestData['updateMode'] === '0') {
                //更新モード：新価格登録
                $settingKubun = $requestData['settingKubun_new_new'];
                $priceSetting = $requestData['priceSetting_new_new'];
            } else {
                //更新モード：データ修正
                $settingKubun = $requestData['settingKubun_now_new'];
                $priceSetting = $requestData['priceSetting_now_new'];
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('fcOwnerCode', $requestData['fcOwnerCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('daibunruiCode', $requestData['daibunruiCode']);
        $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode']);
        //開始日
        if ($requestData['hasNewSetting'] && $requestData['updateMode'] === '1') {
            //現情報があり新情報もある場合(更新モード：データ修正)
            $stmt->bindStrValue('startDate', $requestData['reserveDate_now']);
        } else {
            //現情報があり新情報がない場合(更新モード：新価格登録) or 現情報があり新情報もある場合(更新モード：新価格登録)
            $stmt->bindStrValue('startDate', $requestData['reserveDate_new']);
        }
        //UP率、UP額
        switch ($settingKubun) {
            case 0;
                //UP率
                $stmt->bindDecValue('upRate', number_format(($priceSetting / 100) + 1, 3, '.', ''));
                $stmt->bindIntValue('upPrice', 0);
                break;
            case 1;
                //UP額
                $stmt->bindIntValue('upRate', 1);
                $stmt->bindDecValue('upPrice', $priceSetting);
                break;
            case 2;
                //金額
                $stmt->bindIntValue('upRate', 0);
                $stmt->bindDecValue('upPrice', $priceSetting);
                break;
        }

        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }

    //endregion

    //region 複写登録レイヤ画面で利用するメソッド

    /**
     * 複写元件数データ取得処理(FC用)
     * @param array $requestData 画面からのリクエストデータ
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingListCopy_fc(array $requestData): array
    {
        $sql = 'SELECT';
        $sql .= ' TMP.FCｵｰﾅｰ企業CD';
        $sql .= ',TMP.FCｵｰﾅｰ企業名';
        $sql .= ',ISNULL(現行仕入先登録件数,0) AS 現行仕入先登録件数';
        $sql .= ',ISNULL(現行仕入先大分類登録件数,0) AS 現行仕入先大分類登録件数';
        $sql .= ',ISNULL(現行仕入先食材登録件数,0) AS 現行仕入先食材登録件数';
        $sql .= ',ISNULL(現行大分類登録件数,0) AS 現行大分類登録件数';
        $sql .= ',ISNULL(現行食材登録件数,0) AS 現行食材登録件数';
        $sql .= ' FROM';
        $sql .= ' (SELECT';
        $sql .= '   :kigyoCode AS 企業CD';
        $sql .= '  ,M_企業.企業CD AS FCｵｰﾅｰ企業CD';
        $sql .= '  ,M_企業.企業略称 AS FCｵｰﾅｰ企業名';
        $sql .= '  FROM M_企業 WITH(NOLOCK)';
        $sql .= '  WHERE M_企業.企業CD = (:fcOwnerCode)';
        $sql .= ' ) AS TMP';
        $sql .= ' LEFT JOIN';
        $sql .= " (SELECT 企業CD,FCｵｰﾅｰ企業CD,COUNT('X') 現行仕入先登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $sql .= '  WHERE 仕入先CD <> 0';
        $sql .= '    AND 大分類CD = 0';
        $sql .= "    AND 企業食材CD = ''";
        $sql .= "    AND 開始日 = '0000/00/00'";
        if ($requestData['handingEnd'] <> '1') {
            $sql .= '    AND NOT EXISTS (';
            $sql .= "     SELECT 'X' FROM M_店舗仕入先選択 WITH(NOLOCK)";
            $sql .= '     LEFT JOIN M_店舗 WITH(NOLOCK)';
            $sql .= '     ON M_店舗.企業CD = M_店舗仕入先選択.企業CD';
            $sql .= '     AND M_店舗.店舗CD = M_店舗仕入先選択.店舗CD';
            $sql .= '     WHERE M_店舗仕入先選択.企業CD = M_店舗仕入単価設定.企業CD';
            $sql .= '       AND M_店舗仕入先選択.仕入先CD = M_店舗仕入単価設定.仕入先CD';
            $sql .= '       AND M_店舗.FCｵｰﾅｰ企業CD = M_店舗仕入単価設定.FCｵｰﾅｰ企業CD';
            $sql .= '       AND M_店舗仕入先選択.取引終了日 < :sysDate00';
            $sql .= '    )';
        }
        $sql .= '  GROUP BY 企業CD,FCｵｰﾅｰ企業CD';
        $sql .= ' ) AS TMP1 ON TMP1.企業CD = TMP.企業CD AND TMP1.FCｵｰﾅｰ企業CD = TMP.FCｵｰﾅｰ企業CD';
        $sql .= ' LEFT JOIN';
        $sql .= " (SELECT 企業CD,FCｵｰﾅｰ企業CD,COUNT('X') 現行仕入先大分類登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $sql .= '  WHERE 仕入先CD <> 0';
        $sql .= '    AND 大分類CD <> 0';
        $sql .= "    AND 企業食材CD = ''";
        $sql .= "    AND 開始日 = '0000/00/00'";
        $sql .= '  GROUP BY 企業CD,FCｵｰﾅｰ企業CD';
        $sql .= ' ) AS TMP2 ON TMP2.企業CD = TMP.企業CD AND TMP2.FCｵｰﾅｰ企業CD = TMP.FCｵｰﾅｰ企業CD';
        if ($requestData['handingEnd'] <> '1') {
            $sql .= ' LEFT LOOP JOIN';
        } else {
            $sql .= ' LEFT JOIN';
        }
        $sql .= " (SELECT 企業CD,FCｵｰﾅｰ企業CD,COUNT('X') 現行仕入先食材登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $sql .= '  WHERE 仕入先CD <> 0';
        $sql .= '    AND 大分類CD = 0';
        $sql .= "    AND 企業食材CD <> ''";
        $sql .= "    AND 開始日 = '0000/00/00'";
        if ($requestData['handingEnd'] <> '1') {
            $sql .= '    AND EXISTS (';
            $sql .= "     SELECT 'X' FROM VM_店舗使用食材一覧 WITH(NOLOCK)";
            $sql .= '     WHERE VM_店舗使用食材一覧.企業CD = M_店舗仕入単価設定.企業CD';
            $sql .= '       AND VM_店舗使用食材一覧.仕入先CD = M_店舗仕入単価設定.仕入先CD';
            $sql .= '       AND VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD = M_店舗仕入単価設定.FCｵｰﾅｰ企業CD';
            $sql .= '       AND VM_店舗使用食材一覧.企業食材CD = M_店舗仕入単価設定.企業食材CD';
            $sql .= '       AND VM_店舗使用食材一覧.取扱終了日 >= :sysDate01';
            $sql .= '    )';
        }
        $sql .= '  GROUP BY 企業CD,FCｵｰﾅｰ企業CD';
        $sql .= ' ) AS TMP3 ON TMP3.企業CD = TMP.企業CD AND TMP3.FCｵｰﾅｰ企業CD = TMP.FCｵｰﾅｰ企業CD';
        $sql .= ' LEFT JOIN';
        $sql .= " (SELECT 企業CD,FCｵｰﾅｰ企業CD,COUNT('X') 現行大分類登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $sql .= '  WHERE 仕入先CD = 0';
        $sql .= '    AND 大分類CD <> 0';
        $sql .= "    AND 企業食材CD = ''";
        $sql .= "    AND 開始日 = '0000/00/00'";
        $sql .= '  GROUP BY 企業CD,FCｵｰﾅｰ企業CD';
        $sql .= ' ) AS TMP4 ON TMP4.企業CD = TMP.企業CD AND TMP4.FCｵｰﾅｰ企業CD = TMP.FCｵｰﾅｰ企業CD';
        if ($requestData['handingEnd'] <> '1') {
            $sql .= ' LEFT LOOP JOIN';
        } else {
            $sql .= ' LEFT JOIN';
        }
        $sql .= " (SELECT 企業CD,FCｵｰﾅｰ企業CD,COUNT('X') 現行食材登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $sql .= '  WHERE 仕入先CD = 0';
        $sql .= '    AND 大分類CD = 0';
        $sql .= "    AND 企業食材CD <> ''";
        $sql .= "    AND 開始日 = '0000/00/00'";
        if ($requestData['handingEnd'] <> '1') {
            $sql .= '    AND EXISTS (';
            $sql .= "     SELECT 'X' FROM VM_店舗使用食材一覧 WITH(NOLOCK)";
            $sql .= '     WHERE VM_店舗使用食材一覧.企業CD = M_店舗仕入単価設定.企業CD';
            $sql .= '       AND VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD = M_店舗仕入単価設定.FCｵｰﾅｰ企業CD';
            $sql .= '       AND VM_店舗使用食材一覧.企業食材CD = M_店舗仕入単価設定.企業食材CD';
            $sql .= '       AND VM_店舗使用食材一覧.取扱終了日 >= :sysDate02';
            $sql .= '    )';
        }
        $sql .= '  GROUP BY 企業CD,FCｵｰﾅｰ企業CD';
        $sql .= ' ) AS TMP5 ON TMP5.企業CD = TMP.企業CD AND TMP5.FCｵｰﾅｰ企業CD = TMP.FCｵｰﾅｰ企業CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcOwnerCode', $requestData['fcOwner'][0]);
        if ($requestData['handingEnd'] <> '1') {
            $stmt->bindStrValue('sysDate00', $requestData['baseDate']);
            $stmt->bindStrValue('sysDate01', $requestData['baseDate']);
            $stmt->bindStrValue('sysDate02', $requestData['baseDate']);
        }

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * 複写元件数データ取得処理(店舗用)
     * @param array $requestData 画面からのリクエストデータ
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingListCopy_tenpo(array $requestData): array
    {

        $sql = 'SELECT';
        $sql .= ' TMP.店舗CD';
        $sql .= ',TMP.店舗名称';
        $sql .= ',ISNULL(現行仕入先登録件数,0) AS 現行仕入先登録件数';
        $sql .= ',ISNULL(現行仕入先大分類登録件数,0) AS 現行仕入先大分類登録件数';
        $sql .= ',ISNULL(現行仕入先食材登録件数,0) AS 現行仕入先食材登録件数';
        $sql .= ',ISNULL(現行大分類登録件数,0) AS 現行大分類登録件数';
        $sql .= ',ISNULL(現行食材登録件数,0) AS 現行食材登録件数';
        $sql .= ' FROM';
        $sql .= ' (SELECT';
        $sql .= '   :kigyoCode00 AS 企業CD';
        $sql .= '  ,MT_店舗選択表示.表示店舗CD AS 店舗CD';
        $sql .= '  ,MT_店舗選択表示.表示名称 AS 店舗名称';
        $sql .= '  FROM MT_店舗選択表示 WITH(NOLOCK)';
        $sql .= '  WHERE MT_店舗選択表示.表示企業CD = :kigyoCode01';
        $sql .= '  AND MT_店舗選択表示.表示店舗CD = :tenpoCode';
        $sql .= ' ) AS TMP';
        $sql .= ' LEFT JOIN';
        $sql .= " (SELECT 企業CD,店舗CD,COUNT('X') 現行仕入先登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $sql .= '  WHERE 仕入先CD <> 0';
        $sql .= '    AND 大分類CD = 0';
        $sql .= "    AND 企業食材CD = ''";
        $sql .= "    AND 開始日 = '0000/00/00'";
        if ($requestData['handingEnd'] <> '1') {
            $sql .= '    AND NOT EXISTS (';
            $sql .= "     SELECT 'X' FROM M_店舗仕入先選択 WITH(NOLOCK)";
            $sql .= '     WHERE M_店舗仕入先選択.企業CD = M_店舗仕入単価設定.企業CD';
            $sql .= '       AND M_店舗仕入先選択.仕入先CD = M_店舗仕入単価設定.仕入先CD';
            $sql .= '       AND M_店舗仕入先選択.店舗CD = M_店舗仕入単価設定.店舗CD';
            $sql .= '       AND M_店舗仕入先選択.取引終了日 < :sysDate00';
            $sql .= '    )';
        }
        $sql .= '  GROUP BY 企業CD,店舗CD';
        $sql .= ' ) AS TMP1 ON TMP1.企業CD = TMP.企業CD AND TMP1.店舗CD = TMP.店舗CD';
        $sql .= ' LEFT JOIN';
        $sql .= " (SELECT 企業CD,店舗CD,COUNT('X') 現行仕入先大分類登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $sql .= '  WHERE 仕入先CD <> 0';
        $sql .= '    AND 大分類CD <> 0';
        $sql .= "    AND 企業食材CD = ''";
        $sql .= "    AND 開始日 = '0000/00/00'";
        $sql .= '  GROUP BY 企業CD,店舗CD';
        $sql .= ' ) AS TMP2 ON TMP2.企業CD = TMP.企業CD AND TMP2.店舗CD = TMP.店舗CD';
        if ($requestData['handingEnd'] <> '1') {
            $sql .= ' LEFT LOOP JOIN';
        } else {
            $sql .= ' LEFT JOIN';
        }
        $sql .= " (SELECT 企業CD,店舗CD,COUNT('X') 現行仕入先食材登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $sql .= '  WHERE 仕入先CD <> 0';
        $sql .= '    AND 大分類CD = 0';
        $sql .= "    AND 企業食材CD <> ''";
        $sql .= "    AND 開始日 = '0000/00/00'";
        if ($requestData['handingEnd'] <> '1') {
            $sql .= '    AND EXISTS (';
            $sql .= "     SELECT 'X' FROM VM_店舗使用食材一覧 WITH(NOLOCK)";
            $sql .= '     WHERE VM_店舗使用食材一覧.企業CD = M_店舗仕入単価設定.企業CD';
            $sql .= '       AND VM_店舗使用食材一覧.仕入先CD = M_店舗仕入単価設定.仕入先CD';
            $sql .= '       AND VM_店舗使用食材一覧.店舗CD = M_店舗仕入単価設定.店舗CD';
            $sql .= '       AND VM_店舗使用食材一覧.企業食材CD = M_店舗仕入単価設定.企業食材CD';
            $sql .= '       AND VM_店舗使用食材一覧.取扱終了日 >= :sysDate01';
            $sql .= '    )';
        }
        $sql .= '  GROUP BY 企業CD,店舗CD';
        $sql .= ' ) AS TMP3 ON TMP3.企業CD = TMP.企業CD AND TMP3.店舗CD = TMP.店舗CD';
        $sql .= ' LEFT JOIN';
        $sql .= " (SELECT 企業CD,店舗CD,COUNT('X') 現行大分類登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $sql .= '  WHERE 仕入先CD = 0';
        $sql .= '    AND 大分類CD <> 0';
        $sql .= "    AND 企業食材CD = ''";
        $sql .= "    AND 開始日 = '0000/00/00'";
        $sql .= '  GROUP BY 企業CD,店舗CD';
        $sql .= ' ) AS TMP4 ON TMP4.企業CD = TMP.企業CD AND TMP4.店舗CD = TMP.店舗CD';
        if ($requestData['handingEnd'] <> '1') {
            $sql .= ' LEFT LOOP JOIN';
        } else {
            $sql .= ' LEFT JOIN';
        }
        $sql .= " (SELECT 企業CD,店舗CD,COUNT('X') 現行食材登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $sql .= '  WHERE 仕入先CD = 0';
        $sql .= '    AND 大分類CD = 0';
        $sql .= "    AND 企業食材CD <> ''";
        $sql .= "    AND 開始日 = '0000/00/00'";
        if ($requestData['handingEnd'] <> '1') {
            $sql .= '    AND EXISTS (';
            $sql .= "     SELECT 'X' FROM VM_店舗使用食材一覧 WITH(NOLOCK)";
            $sql .= '     WHERE VM_店舗使用食材一覧.企業CD = M_店舗仕入単価設定.企業CD';
            $sql .= '       AND VM_店舗使用食材一覧.店舗CD = M_店舗仕入単価設定.店舗CD';
            $sql .= '       AND VM_店舗使用食材一覧.企業食材CD = M_店舗仕入単価設定.企業食材CD';
            $sql .= '       AND VM_店舗使用食材一覧.取扱終了日 >= :sysDate02';
            $sql .= '    )';
        }
        $sql .= '  GROUP BY 企業CD,店舗CD';
        $sql .= ' ) AS TMP5 ON TMP5.企業CD = TMP.企業CD AND TMP5.店舗CD = TMP.店舗CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode00', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode01', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $requestData['tenpo'][0]);
        if ($requestData['handingEnd'] <> '1') {
            $stmt->bindStrValue('sysDate00', $requestData['baseDate']);
            $stmt->bindStrValue('sysDate01', $requestData['baseDate']);
            $stmt->bindStrValue('sysDate02', $requestData['baseDate']);
        }

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * [WM_店舗価格複写登録先選択]登録処理。
     *
     * @param string $createDateTime [作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * [WM_店舗価格複写登録先選択]事前削除
     *
     * @param string $createDateTime [作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_店舗価格複写登録先選択]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WM_店舗価格複写登録先選択]登録処理。
     *
     * @param string $createDateTime [作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        // 明細レコード取得用SQLの構築
        $params = [];
        if ($criteria['copySettingTani'] === '1') {
            $result = $this->createSqlMeisaiCopy_FC($criteria);
        } else {
            $result = $this->createSqlMeisaiCopy_tenpo($criteria);
        }
        $meisai_select = $result['sql'];
        $params = array_merge($params, $result['params']);

        //SQL構築
        $sql = 'INSERT INTO';
        $sql .= ' [WM_店舗価格複写登録先選択]';
        $sql .= ' ([作成日時]';
        $sql .= ' ,[AspitID]';
        $sql .= ' ,[複写先CD]';
        $sql .= ' ,[複写先名称]';
        $sql .= ' ,[現行仕入先登録件数]';
        $sql .= ' ,[現行仕入先大分類登録件数]';
        $sql .= ' ,[現行仕入先食材登録件数]';
        $sql .= ' ,[現行大分類登録件数]';
        $sql .= ' ,[現行食材登録件数]';
        $sql .= ' ,[ﾕｰｻﾞID]';
        $sql .= ' ,[更新日付]';
        $sql .= ' )';
        $sql .= ' SELECT';
        $sql .= '  :createDateTime AS [作成日時]';
        $sql .= ' ,:aspitId AS [AspitID]';
        $sql .= ' ,複写先CD';
        $sql .= ' ,[複写先名称]';
        $sql .= ' ,[現行仕入先登録件数]';
        $sql .= ' ,[現行仕入先大分類登録件数]';
        $sql .= ' ,[現行仕入先食材登録件数]';
        $sql .= ' ,[現行大分類登録件数]';
        $sql .= ' ,[現行食材登録件数]';
        $sql .= ' ,:logonUserId';
        $sql .= ' ,:updateDateTime';
        $sql .= '  FROM ( ' . $meisai_select . ' ) AS TMP_MEISAI_SELECT';

        $params['createDateTime'] = ['type' => 'str', 'value' => $createDateTime];
        $params['aspitId'] = ['type' => 'str', 'value' => $this->getAspitID()];
        $params['logonUserId'] = ['type' => 'str', 'value' => $this->getAspitSession()->logonUserId()];
        $params['updateDateTime'] = ['type' => 'str', 'value' => $createDateTime];

        //プリペアドステートメント（※タイムアウトを180秒に指定）
        $stmt = $this->prepare($sql, 180);
        foreach ($params as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }
        return $stmt->executeSql();

    }

    /**
     * [WM_店舗価格複写登録先選択]の行番号更新処理。
     *
     * @param string $createDateTime [作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_店舗価格複写登録先選択] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WM_店舗価格複写登録先選択].[作成日時]
,[WM_店舗価格複写登録先選択].[AspitID]
,[WM_店舗価格複写登録先選択].[複写先CD]
,ROW_NUMBER() OVER (ORDER BY [WM_店舗価格複写登録先選択].[複写先CD]) AS 行番号
 FROM [WM_店舗価格複写登録先選択]
 WHERE [WM_店舗価格複写登録先選択].[作成日時] = :createDateTime
 AND [WM_店舗価格複写登録先選択].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WM_店舗価格複写登録先選択].[作成日時]
 AND TMP.[AspitID] = [WM_店舗価格複写登録先選択].[AspitID]
 AND TMP.[複写先CD] = [WM_店舗価格複写登録先選択].[複写先CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }


    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * @param string $createDateTime [作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_店舗価格複写登録先選択] SET
[選択フラグ] = :copyFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [複写先CD] = :code
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //デフォルト値の追加によりチェックボックス等の漏れを防止
                $requestData += [
                    'copyFlag_' . $key => '0',
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindBoolValue('copyFlag', ($requestData['copyFlag_' . $key] !== '0'));
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WM_店舗価格複写登録先選択]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisaiCopy(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_店舗価格複写登録先選択] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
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
        $sql = <<<SQL
SELECT
 [複写先CD]
,[複写先名称]
,[現行仕入先登録件数]
,[現行仕入先大分類登録件数]
,[現行仕入先食材登録件数]
,[現行大分類登録件数]
,[現行食材登録件数]
,[ﾕｰｻﾞID]
,[更新日付]
,[行番号]
,[選択フラグ]
 FROM [WM_店舗価格複写登録先選択] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        $pagingData->data = $data;

        return $pagingData;
    }

    /**
     * 複写先選択有無を取得
     *
     * @param string     $createDateTime [作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return bool 複写先選択有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistCopyFlag(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 *
 FROM [WM_店舗価格複写登録先選択] WITH(NOLOCK)
 WHERE 作成日時 = :createDateTime
   AND AspitID = :aspitId
   AND 選択フラグ = 1
   AND NOT [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //存在チェック
        return $stmt->selectExistData();
    }


    /**
     * 複写先件数データ取得用SQL作成(fc用)
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 明細取得用SQL,パラメーター
     */
    public function createSqlMeisaiCopy_FC(array $requestData): array
    {
        // 明細レコード取得用SQLの構築
        $params = [];

        $meisai_select = 'SELECT';
        $meisai_select .= ' TMP.FCｵｰﾅｰ企業CD AS 複写先CD';
        $meisai_select .= ',TMP.FCｵｰﾅｰ企業名 AS 複写先名称';
        $meisai_select .= ',ISNULL(現行仕入先登録件数,0) AS 現行仕入先登録件数';
        $meisai_select .= ',ISNULL(現行仕入先大分類登録件数,0) AS 現行仕入先大分類登録件数';
        $meisai_select .= ',ISNULL(現行仕入先食材登録件数,0) AS 現行仕入先食材登録件数';
        $meisai_select .= ',ISNULL(現行大分類登録件数,0) AS 現行大分類登録件数';
        $meisai_select .= ',ISNULL(現行食材登録件数,0) AS 現行食材登録件数';
        $meisai_select .= ' FROM';
        $meisai_select .= ' (SELECT';
        $meisai_select .= '   :kigyoCode AS 企業CD';
        $params['kigyoCode'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $meisai_select .= '  ,M_企業.企業CD AS FCｵｰﾅｰ企業CD';
        $meisai_select .= '  ,M_企業.企業略称 AS FCｵｰﾅｰ企業名';
        $meisai_select .= '  FROM M_企業 WITH(NOLOCK)';
        $parameterList = [];
        $i = 0;
        if ($requestData['fcOwnerCopy'][0] <> '0') {
            foreach ($requestData['fcOwnerCopy'] as $item) {
                $suffix = sprintf('%04d', $i);
                $parameterList[] = ':fcOwner_' . $suffix;
                $params['fcOwner_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                $i++;
            }
        } else {
            foreach ($requestData['selectList'] as $item) {
                $suffix = sprintf('%04d', $i);
                $parameterList[] = ':fcOwner_' . $suffix;
                $params['fcOwner_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                $i++;
            }
        }
        $meisai_select .= '  WHERE M_企業.企業CD IN (' . implode(',', $parameterList) . ')';
        $meisai_select .= ' ) AS TMP';
        $meisai_select .= ' LEFT JOIN';
        $meisai_select .= " (SELECT 企業CD,FCｵｰﾅｰ企業CD,COUNT('X') 現行仕入先登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $meisai_select .= '  WHERE 仕入先CD <> 0';
        $meisai_select .= '    AND 大分類CD = 0';
        $meisai_select .= "    AND 企業食材CD = ''";
        $meisai_select .= "    AND 開始日 = '0000/00/00'";
        if ($requestData['handingEnd'] <> '1') {
            $meisai_select .= '    AND NOT EXISTS (';
            $meisai_select .= "     SELECT 'X' FROM M_店舗仕入先選択 WITH(NOLOCK)";
            $meisai_select .= '     LEFT JOIN M_店舗 WITH(NOLOCK)';
            $meisai_select .= '     ON M_店舗.企業CD = M_店舗仕入先選択.企業CD';
            $meisai_select .= '     AND M_店舗.店舗CD = M_店舗仕入先選択.店舗CD';
            $meisai_select .= '     WHERE M_店舗仕入先選択.企業CD = M_店舗仕入単価設定.企業CD';
            $meisai_select .= '       AND M_店舗仕入先選択.仕入先CD = M_店舗仕入単価設定.仕入先CD';
            $meisai_select .= '       AND M_店舗.FCｵｰﾅｰ企業CD = M_店舗仕入単価設定.FCｵｰﾅｰ企業CD';
            $meisai_select .= '       AND M_店舗仕入先選択.取引終了日 < :sysDate00';
            $params['sysDate00'] = ['type' => 'str', 'value' => $requestData['baseDate']];
            $meisai_select .= '    )';
        }
        $meisai_select .= '  GROUP BY 企業CD,FCｵｰﾅｰ企業CD';
        $meisai_select .= ' ) AS TMP1 ON TMP1.企業CD = TMP.企業CD AND TMP1.FCｵｰﾅｰ企業CD = TMP.FCｵｰﾅｰ企業CD';
        $meisai_select .= ' LEFT JOIN';
        $meisai_select .= " (SELECT 企業CD,FCｵｰﾅｰ企業CD,COUNT('X') 現行仕入先大分類登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $meisai_select .= '  WHERE 仕入先CD <> 0';
        $meisai_select .= '    AND 大分類CD <> 0';
        $meisai_select .= "    AND 企業食材CD = ''";
        $meisai_select .= "    AND 開始日 = '0000/00/00'";
        $meisai_select .= '  GROUP BY 企業CD,FCｵｰﾅｰ企業CD';
        $meisai_select .= ' ) AS TMP2 ON TMP2.企業CD = TMP.企業CD AND TMP2.FCｵｰﾅｰ企業CD = TMP.FCｵｰﾅｰ企業CD';
        if ($requestData['handingEnd'] <> '1') {
            $meisai_select .= ' LEFT LOOP JOIN';
        } else {
            $meisai_select .= ' LEFT JOIN';
        }
        $meisai_select .= " (SELECT 企業CD,FCｵｰﾅｰ企業CD,COUNT('X') 現行仕入先食材登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $meisai_select .= '  WHERE 仕入先CD <> 0';
        $meisai_select .= '    AND 大分類CD = 0';
        $meisai_select .= "    AND 企業食材CD <> ''";
        $meisai_select .= "    AND 開始日 = '0000/00/00'";
        if ($requestData['handingEnd'] <> '1') {
            $meisai_select .= '    AND EXISTS (';
            $meisai_select .= "     SELECT 'X' FROM VM_店舗使用食材一覧_2018 AS VM_店舗使用食材一覧 WITH(NOLOCK)";
            $meisai_select .= '     WHERE VM_店舗使用食材一覧.企業CD = M_店舗仕入単価設定.企業CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.仕入先CD = M_店舗仕入単価設定.仕入先CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD = M_店舗仕入単価設定.FCｵｰﾅｰ企業CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.企業食材CD = M_店舗仕入単価設定.企業食材CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.取扱終了日 >= :sysDate01';
            $params['sysDate01'] = ['type' => 'str', 'value' => $requestData['baseDate']];
            $meisai_select .= '    )';
        }
        $meisai_select .= '  GROUP BY 企業CD,FCｵｰﾅｰ企業CD';
        $meisai_select .= ' ) AS TMP3 ON TMP3.企業CD = TMP.企業CD AND TMP3.FCｵｰﾅｰ企業CD = TMP.FCｵｰﾅｰ企業CD';
        $meisai_select .= ' LEFT JOIN';
        $meisai_select .= " (SELECT 企業CD,FCｵｰﾅｰ企業CD,COUNT('X') 現行大分類登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $meisai_select .= '  WHERE 仕入先CD = 0';
        $meisai_select .= '    AND 大分類CD <> 0';
        $meisai_select .= "    AND 企業食材CD = ''";
        $meisai_select .= "    AND 開始日 = '0000/00/00'";
        $meisai_select .= '  GROUP BY 企業CD,FCｵｰﾅｰ企業CD';
        $meisai_select .= ' ) AS TMP4 ON TMP4.企業CD = TMP.企業CD AND TMP4.FCｵｰﾅｰ企業CD = TMP.FCｵｰﾅｰ企業CD';
        if ($requestData['handingEnd'] <> '1') {
            $meisai_select .= ' LEFT LOOP JOIN';
        } else {
            $meisai_select .= ' LEFT JOIN';
        }
        $meisai_select .= " (SELECT 企業CD,FCｵｰﾅｰ企業CD,COUNT('X') 現行食材登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $meisai_select .= '  WHERE 仕入先CD = 0';
        $meisai_select .= '    AND 大分類CD = 0';
        $meisai_select .= "    AND 企業食材CD <> ''";
        $meisai_select .= "    AND 開始日 = '0000/00/00'";
        if ($requestData['handingEnd'] <> '1') {
            $meisai_select .= '    AND EXISTS (';
            $meisai_select .= "     SELECT 'X' FROM VM_店舗使用食材一覧_2018 AS VM_店舗使用食材一覧 WITH(NOLOCK)";
            $meisai_select .= '     WHERE VM_店舗使用食材一覧.企業CD = M_店舗仕入単価設定.企業CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD = M_店舗仕入単価設定.FCｵｰﾅｰ企業CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.企業食材CD = M_店舗仕入単価設定.企業食材CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.取扱終了日 >= :sysDate02';
            $params['sysDate02'] = ['type' => 'str', 'value' => $requestData['baseDate']];
            $meisai_select .= '    )';
        }
        $meisai_select .= '  GROUP BY 企業CD,FCｵｰﾅｰ企業CD';
        $meisai_select .= ' ) AS TMP5 ON TMP5.企業CD = TMP.企業CD AND TMP5.FCｵｰﾅｰ企業CD = TMP.FCｵｰﾅｰ企業CD';
        switch ($requestData['priceSettingExists_copy']) {
            case '0';  // 未設定
                $meisai_select .= ' WHERE ISNULL(現行仕入先登録件数,0) = 0';
                $meisai_select .= ' AND ISNULL(現行仕入先大分類登録件数,0) = 0';
                $meisai_select .= ' AND ISNULL(現行仕入先食材登録件数,0) = 0';
                $meisai_select .= ' AND ISNULL(現行大分類登録件数,0) = 0';
                $meisai_select .= ' AND ISNULL(現行食材登録件数,0) = 0';
                break;
            case '1';  // 設定済
                $meisai_select .= ' WHERE ISNULL(現行仕入先登録件数,0) > 0';
                $meisai_select .= ' OR ISNULL(現行仕入先大分類登録件数,0) > 0';
                $meisai_select .= ' OR ISNULL(現行仕入先食材登録件数,0) > 0';
                $meisai_select .= ' OR ISNULL(現行大分類登録件数,0) > 0';
                $meisai_select .= ' OR ISNULL(現行食材登録件数,0) > 0';
                break;
        }

        return ['sql' => $meisai_select, 'params' => $params];
    }

    /**
     * 複写先件数データ取得処理(店舗用)
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 明細取得用SQL,パラメーター
     */
    public function createSqlMeisaiCopy_tenpo(array $requestData): array
    {
        // 明細レコード取得用SQLの構築
        $params = [];

        $meisai_select = 'SELECT';
        $meisai_select .= ' TMP.店舗CD AS 複写先CD';
        $meisai_select .= ',TMP.店舗名称 AS 複写先名称';
        $meisai_select .= ',ISNULL(現行仕入先登録件数,0) AS 現行仕入先登録件数';
        $meisai_select .= ',ISNULL(現行仕入先大分類登録件数,0) AS 現行仕入先大分類登録件数';
        $meisai_select .= ',ISNULL(現行仕入先食材登録件数,0) AS 現行仕入先食材登録件数';
        $meisai_select .= ',ISNULL(現行大分類登録件数,0) AS 現行大分類登録件数';
        $meisai_select .= ',ISNULL(現行食材登録件数,0) AS 現行食材登録件数';
        $meisai_select .= ' FROM';
        $meisai_select .= ' (SELECT';
        $meisai_select .= '   :kigyoCode00 AS 企業CD';
        $params['kigyoCode00'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $meisai_select .= '  ,MT_店舗選択表示.表示店舗CD AS 店舗CD';
        $meisai_select .= '  ,MT_店舗選択表示.表示名称 AS 店舗名称';
        $meisai_select .= '  FROM MT_店舗選択表示 WITH(NOLOCK)';
        $meisai_select .= '  WHERE MT_店舗選択表示.表示企業CD = :kigyoCode01';
        $params['kigyoCode01'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $parameterList = [];
        $i = 0;
        if ($requestData['tenpoCopy'][0] <> '0') {
            foreach ($requestData['tenpoCopy'] as $item) {
                $suffix = sprintf('%04d', $i);
                $parameterList[] = ':tenpo_' . $suffix;
                $params['tenpo_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                $i++;
            }
        } else {
            foreach ($requestData['selectList'] as $item) {
                $suffix = sprintf('%04d', $i);
                $parameterList[] = ':tenpo_' . $suffix;
                $params['tenpo_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                $i++;
            }
        }
        $meisai_select .= '  AND MT_店舗選択表示.表示店舗CD IN (' . implode(',', $parameterList) . ')';
        $meisai_select .= ' ) AS TMP';
        $meisai_select .= ' LEFT JOIN';
        $meisai_select .= " (SELECT 企業CD,店舗CD,COUNT('X') 現行仕入先登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $meisai_select .= '  WHERE 仕入先CD <> 0';
        $meisai_select .= '    AND 大分類CD = 0';
        $meisai_select .= "    AND 企業食材CD = ''";
        $meisai_select .= "    AND 開始日 = '0000/00/00'";
        if ($requestData['handingEnd'] <> '1') {
            $meisai_select .= '    AND NOT EXISTS (';
            $meisai_select .= "     SELECT 'X' FROM M_店舗仕入先選択 WITH(NOLOCK)";
            $meisai_select .= '     WHERE M_店舗仕入先選択.企業CD = M_店舗仕入単価設定.企業CD';
            $meisai_select .= '       AND M_店舗仕入先選択.仕入先CD = M_店舗仕入単価設定.仕入先CD';
            $meisai_select .= '       AND M_店舗仕入先選択.店舗CD = M_店舗仕入単価設定.店舗CD';
            $meisai_select .= '       AND M_店舗仕入先選択.取引終了日 < :sysDate00';
            $params['sysDate00'] = ['type' => 'str', 'value' => $requestData['baseDate']];
            $meisai_select .= '    )';
        }
        $meisai_select .= '  GROUP BY 企業CD,店舗CD';
        $meisai_select .= ' ) AS TMP1 ON TMP1.企業CD = TMP.企業CD AND TMP1.店舗CD = TMP.店舗CD';
        $meisai_select .= ' LEFT JOIN';
        $meisai_select .= " (SELECT 企業CD,店舗CD,COUNT('X') 現行仕入先大分類登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $meisai_select .= '  WHERE 仕入先CD <> 0';
        $meisai_select .= '    AND 大分類CD <> 0';
        $meisai_select .= "    AND 企業食材CD = ''";
        $meisai_select .= "    AND 開始日 = '0000/00/00'";
        $meisai_select .= '  GROUP BY 企業CD,店舗CD';
        $meisai_select .= ' ) AS TMP2 ON TMP2.企業CD = TMP.企業CD AND TMP2.店舗CD = TMP.店舗CD';
        if ($requestData['handingEnd'] <> '1') {
            $meisai_select .= ' LEFT LOOP JOIN';
        } else {
            $meisai_select .= ' LEFT JOIN';
        }
        $meisai_select .= " (SELECT 企業CD,店舗CD,COUNT('X') 現行仕入先食材登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $meisai_select .= '  WHERE 仕入先CD <> 0';
        $meisai_select .= '    AND 大分類CD = 0';
        $meisai_select .= "    AND 企業食材CD <> ''";
        $meisai_select .= "    AND 開始日 = '0000/00/00'";
        if ($requestData['handingEnd'] <> '1') {
            $meisai_select .= '    AND EXISTS (';
            $meisai_select .= "     SELECT 'X' FROM VM_店舗使用食材一覧_2018 AS VM_店舗使用食材一覧 WITH(NOLOCK)";
            $meisai_select .= '     WHERE VM_店舗使用食材一覧.企業CD = M_店舗仕入単価設定.企業CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.仕入先CD = M_店舗仕入単価設定.仕入先CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.店舗CD = M_店舗仕入単価設定.店舗CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.企業食材CD = M_店舗仕入単価設定.企業食材CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.取扱終了日 >= :sysDate01';
            $params['sysDate01'] = ['type' => 'str', 'value' => $requestData['baseDate']];
            $meisai_select .= '    )';
        }
        $meisai_select .= '  GROUP BY 企業CD,店舗CD';
        $meisai_select .= ' ) AS TMP3 ON TMP3.企業CD = TMP.企業CD AND TMP3.店舗CD = TMP.店舗CD';
        $meisai_select .= ' LEFT JOIN';
        $meisai_select .= " (SELECT 企業CD,店舗CD,COUNT('X') 現行大分類登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $meisai_select .= '  WHERE 仕入先CD = 0';
        $meisai_select .= '    AND 大分類CD <> 0';
        $meisai_select .= "    AND 企業食材CD = ''";
        $meisai_select .= "    AND 開始日 = '0000/00/00'";
        $meisai_select .= '  GROUP BY 企業CD,店舗CD';
        $meisai_select .= ' ) AS TMP4 ON TMP4.企業CD = TMP.企業CD AND TMP4.店舗CD = TMP.店舗CD';
        if ($requestData['handingEnd'] <> '1') {
            $meisai_select .= ' LEFT LOOP JOIN';
        } else {
            $meisai_select .= ' LEFT JOIN';
        }
        $meisai_select .= " (SELECT 企業CD,店舗CD,COUNT('X') 現行食材登録件数 FROM M_店舗仕入単価設定 WITH(NOLOCK)";
        $meisai_select .= '  WHERE 仕入先CD = 0';
        $meisai_select .= '    AND 大分類CD = 0';
        $meisai_select .= "    AND 企業食材CD <> ''";
        $meisai_select .= "    AND 開始日 = '0000/00/00'";
        if ($requestData['handingEnd'] <> '1') {
            $meisai_select .= '    AND EXISTS (';
            $meisai_select .= "     SELECT 'X' FROM VM_店舗使用食材一覧_2018 AS VM_店舗使用食材一覧 WITH(NOLOCK)";
            $meisai_select .= '     WHERE VM_店舗使用食材一覧.企業CD = M_店舗仕入単価設定.企業CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.店舗CD = M_店舗仕入単価設定.店舗CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.企業食材CD = M_店舗仕入単価設定.企業食材CD';
            $meisai_select .= '       AND VM_店舗使用食材一覧.取扱終了日 >= :sysDate02';
            $params['sysDate02'] = ['type' => 'str', 'value' => $requestData['baseDate']];
            $meisai_select .= '    )';
        }
        $meisai_select .= '  GROUP BY 企業CD,店舗CD';
        $meisai_select .= ' ) AS TMP5 ON TMP5.企業CD = TMP.企業CD AND TMP5.店舗CD = TMP.店舗CD';
        switch ($requestData['priceSettingExists_copy']) {
            case '0';  // 未設定
                $meisai_select .= ' WHERE ISNULL(現行仕入先登録件数,0) = 0';
                $meisai_select .= ' AND ISNULL(現行仕入先大分類登録件数,0) = 0';
                $meisai_select .= ' AND ISNULL(現行仕入先食材登録件数,0) = 0';
                $meisai_select .= ' AND ISNULL(現行大分類登録件数,0) = 0';
                $meisai_select .= ' AND ISNULL(現行食材登録件数,0) = 0';
                break;
            case '1';  // 設定済
                $meisai_select .= ' WHERE ISNULL(現行仕入先登録件数,0) > 0';
                $meisai_select .= ' OR ISNULL(現行仕入先大分類登録件数,0) > 0';
                $meisai_select .= ' OR ISNULL(現行仕入先食材登録件数,0) > 0';
                $meisai_select .= ' OR ISNULL(現行大分類登録件数,0) > 0';
                $meisai_select .= ' OR ISNULL(現行食材登録件数,0) > 0';
                break;
        }

        return ['sql' => $meisai_select, 'params' => $params];
    }

    /**
     * 複写登録処理。
     *
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日付
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecordCopy(array $requestData, string $updateDateTime): int
    {

        //ワークテーブルから複写対象を取得
        $requestData['copyTarget'] = $this->selectCopyTarget($requestData);

        //事前削除
        $this->deleteMasterTableCopy($requestData);
        //INSERT実行
        return $this->insertMasterTableCopy($requestData, $updateDateTime);
    }

    /**
     * 複写対象を取得
     *
     * @param array $requestData
     * @return array 複写先CDリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCopyTarget(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [複写先CD]
 FROM [WM_店舗価格複写登録先選択] WITH(NOLOCK)
 WHERE 作成日時 = :createDateTime
   AND AspitID = :aspitId
   AND 選択フラグ = 1

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //１項目の全行取得
        return $stmt->selectFirstCol();
    }

    /**
     * [M_店舗仕入単価設定]削除処理（複写時）
     *
     * @param array $requestData
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMasterTableCopy(array $requestData)
    {
        $params = [];

        //SQL構築
        $sql = <<<SQL
DELETE
FROM
    M_店舗仕入単価設定
WHERE
    企業CD = :kigyoCode
SQL;
        $params['kigyoCode'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $parameterList = [];
        $i = 0;
        foreach ($requestData['copyTarget'] as $item) {
            $suffix = sprintf('%04d', $i);
            $parameterList[] = ':copyTarget_' . $suffix;
            $params['copyTarget_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
            $i++;
        }
        if ($requestData['copySettingTani'] === '1') {
            $sql .= ' AND FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
        } else {
            $sql .= ' AND 店舗CD IN (' . implode(',', $parameterList) . ')';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindIntValue($key, $value['value']);
        }

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_店舗仕入単価設定]のレコード登録処理(複写時)。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMasterTableCopy(array $requestData, string $updateDateTime): int
    {
        $params = [];

        $sql = 'INSERT INTO';
        $sql .= ' [M_店舗仕入単価設定]';
        $sql .= ' ([企業CD]';
        $sql .= ',[仕入先CD]';
        $sql .= ',[FCｵｰﾅｰ企業CD]';
        $sql .= ',[店舗CD]';
        $sql .= ',[大分類CD]';
        $sql .= ',[企業食材CD]';
        $sql .= ',[開始日]';
        $sql .= ',[終了日]';
        $sql .= ',[UP率]';
        $sql .= ',[UP額]';
        $sql .= ',[業者UP率]';
        $sql .= ',[業者UP額]';
        $sql .= ',[承認ｽﾃｰﾀｽ]';
        $sql .= ',[承認依頼ﾕｰｻﾞID]';
        $sql .= ',[承認依頼日付]';
        $sql .= ',[承認ﾕｰｻﾞID]';
        $sql .= ',[承認日付]';
        $sql .= ',[ﾕｰｻﾞID]';
        $sql .= ',[更新日付])';
        $sql .= ' ';
        $sql .= 'SELECT';
        $sql .= ' [企業CD]';
        $sql .= ',[仕入先CD]';
        $sql .= ',複写先FCｵｰﾅｰ企業CD';
        $sql .= ',複写先店舗CD';
        $sql .= ',[大分類CD]';
        $sql .= ',[企業食材CD]';
        $sql .= ',[開始日]';
        $sql .= ',[終了日]';
        $sql .= ',[UP率]';
        $sql .= ',[UP額]';
        $sql .= ',[業者UP率]';
        $sql .= ',[業者UP額]';
        $sql .= ',[承認ｽﾃｰﾀｽ]';
        $sql .= ',[承認依頼ﾕｰｻﾞID]';
        $sql .= ',[承認依頼日付]';
        $sql .= ',[承認ﾕｰｻﾞID]';
        $sql .= ',[承認日付]';
        $sql .= ',:logonUserId';
        $params['logonUserId'] = ['type' => 'str', 'value' => $this->getAspitSession()->logonUserId()];
        $sql .= ',:updateDateTime';
        $params['updateDateTime'] = ['type' => 'str', 'value' => $updateDateTime];
        $sql .= ' FROM [M_店舗仕入単価設定] WITH(NOLOCK)';
        $sql .= '  CROSS JOIN';
        $sql .= ' (SELECT';
        if ($requestData['copySettingTani'] === '1') {
            $sql .= '   企業CD AS 複写先FCｵｰﾅｰ企業CD';
            $sql .= '  ,0 AS 複写先店舗CD';
            $sql .= '  FROM M_企業 WITH(NOLOCK)';
            $parameterList = [];
            $i = 0;
            foreach ($requestData['copyTarget'] as $item) {
                $suffix = sprintf('%04d', $i);
                $parameterList[] = ':fcOwner_' . $suffix;
                $params['fcOwner_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                $i++;
            }
            $sql .= '  WHERE 企業CD IN (' . implode(',', $parameterList) . ')';
        } else {
            $sql .= '   0 AS 複写先FCｵｰﾅｰ企業CD';
            $sql .= '  ,店舗CD AS 複写先店舗CD';
            $sql .= '  FROM M_店舗 WITH(NOLOCK)';
            $sql .= '  WHERE 企業CD = :kigyoCode00';
            $params['kigyoCode00'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
            $parameterList = [];
            $i = 0;
            foreach ($requestData['copyTarget'] as $item) {
                $suffix = sprintf('%04d', $i);
                $parameterList[] = ':tenpo_' . $suffix;
                $params['tenpo_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                $i++;
            }
            $sql .= '  AND 店舗CD IN (' . implode(',', $parameterList) . ')';
        }
        $sql .= ' ) AS TMP';
        $sql .= '  WHERE [企業CD] = :kigyoCode01';
        $params['kigyoCode01'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        if ($requestData['priceSettingTani'] === '1') {
            $sql .= '  AND [FCｵｰﾅｰ企業CD] = :copyMotoFc';
            $params['copyMotoFc'] = ['type' => 'int', 'value' => $requestData['copyMotoCode']];
            $sql .= '  AND [店舗CD] = 0';
        } else {
            $sql .= '  AND [FCｵｰﾅｰ企業CD] = 0';
            $sql .= '  AND [店舗CD] = :copyMotoTenpo';
            $params['copyMotoTenpo'] = ['type' => 'int', 'value' => $requestData['copyMotoCode']];
        }
        if ($requestData['handingEnd'] <> 1) {
            $sql .= '  AND NOT EXISTS (';
            $sql .= "   SELECT 'X' FROM M_店舗仕入先選択 WITH(NOLOCK)";
            if ($requestData['copySettingTani'] === '1') {
                $sql .= '   LEFT JOIN M_店舗 WITH(NOLOCK)';
                $sql .= '   ON M_店舗.企業CD = M_店舗仕入先選択.企業CD';
                $sql .= '   AND M_店舗.店舗CD = M_店舗仕入先選択.店舗CD';
            }
            $sql .= '   WHERE M_店舗仕入先選択.企業CD = M_店舗仕入単価設定.企業CD';
            $sql .= '     AND M_店舗仕入先選択.仕入先CD = M_店舗仕入単価設定.仕入先CD';
            if ($requestData['copySettingTani'] === '1') {
                $sql .= '     AND M_店舗.FCｵｰﾅｰ企業CD = TMP.複写先FCｵｰﾅｰ企業CD';
            } else {
                $sql .= '     AND M_店舗仕入先選択.店舗CD = TMP.複写先店舗CD';
            }
            $sql .= '     AND M_店舗仕入先選択.取引終了日 < :sysDate00';
            $params['sysDate00'] = ['type' => 'str', 'value' => $requestData['baseDate']];
            $sql .= '     AND M_店舗仕入単価設定.仕入先CD <> 0';
            $sql .= '     AND M_店舗仕入単価設定.大分類CD = 0';
            $sql .= "     AND M_店舗仕入単価設定.企業食材CD = ''";
            $sql .= '  )';
            $sql .= '  AND NOT EXISTS (';
            $sql .= "   SELECT 'X' FROM VM_店舗使用食材一覧 WITH(NOLOCK)";
            $sql .= '   WHERE VM_店舗使用食材一覧.企業CD = M_店舗仕入単価設定.企業CD';
            $sql .= '     AND VM_店舗使用食材一覧.仕入先CD = M_店舗仕入単価設定.仕入先CD';
            if ($requestData['copySettingTani'] === '1') {
                $sql .= '     AND VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD = TMP.複写先FCｵｰﾅｰ企業CD';
            } else {
                $sql .= '     AND VM_店舗使用食材一覧.店舗CD = TMP.複写先店舗CD';
            }
            $sql .= '     AND VM_店舗使用食材一覧.大分類CD = M_店舗仕入単価設定.大分類CD';
            $sql .= '     AND VM_店舗使用食材一覧.企業食材CD = M_店舗仕入単価設定.企業食材CD';
            $sql .= '     AND VM_店舗使用食材一覧.取扱終了日 < :sysDate01';
            $params['sysDate01'] = ['type' => 'str', 'value' => $requestData['baseDate']];
            $sql .= '     AND M_店舗仕入単価設定.仕入先CD <> 0';
            $sql .= '     AND M_店舗仕入単価設定.大分類CD = 0';
            $sql .= "     AND M_店舗仕入単価設定.企業食材CD <> ''";
            $sql .= '  )';
            $sql .= '  AND NOT EXISTS (';
            $sql .= "   SELECT 'X' FROM VM_店舗使用食材一覧 WITH(NOLOCK)";
            $sql .= '   WHERE VM_店舗使用食材一覧.企業CD = M_店舗仕入単価設定.企業CD';
            $sql .= '     AND VM_店舗使用食材一覧.仕入先CD = M_店舗仕入単価設定.仕入先CD';
            if ($requestData['copySettingTani'] === '1') {
                $sql .= '     AND VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD = TMP.複写先FCｵｰﾅｰ企業CD';
            } else {
                $sql .= '     AND VM_店舗使用食材一覧.店舗CD = TMP.複写先店舗CD';
            }
            $sql .= '     AND VM_店舗使用食材一覧.大分類CD = M_店舗仕入単価設定.大分類CD';
            $sql .= '     AND VM_店舗使用食材一覧.企業食材CD = M_店舗仕入単価設定.企業食材CD';
            $sql .= '     AND VM_店舗使用食材一覧.取扱終了日 < :sysDate02';
            $params['sysDate02'] = ['type' => 'str', 'value' => $requestData['baseDate']];
            $sql .= '     AND M_店舗仕入単価設定.仕入先CD = 0';
            $sql .= '     AND M_店舗仕入単価設定.大分類CD = 0';
            $sql .= "     AND M_店舗仕入単価設定.企業食材CD <> ''";
            $sql .= '  )';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($params as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }

        //登録処理
        return $stmt->executeSql();
    }

    //endregion

    //region kickExeDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * @param string $createDateTime [作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・価格設定単位
        switch ($requestData['priceSettingTani']) {
            case '1';
                $criteria = 'FC';
                break;
            case '2';
                $criteria = 'FC + 仕入先';
                break;
            case '3';
                $criteria = '店舗';
                break;
            case '4';
                $criteria = '店舗 + 仕入先';
                break;
        }
        $criteriaList[] = ['name' => '価格設定単位', 'value' => $criteria];

        if ($requestData['priceSettingTani'] < '3') {
            //FCｵｰﾅｰ名
            $selectCount = count($requestData['fcOwner']);
            if ($selectCount > 1 && $requestData['fcOwner'][0] !== "0") {
                $criteria = $requestData['fcOwnerName'] . 'ほか、' . $selectCount . '件';
            } else {
                $criteria = $requestData['fcOwnerName'];
            }
            $criteriaList[] = ['name' => 'FCｵｰﾅｰ名', 'value' => $criteria];
        } else {
            //店舗名
            $selectCount = count($requestData['tenpo']);
            if ($selectCount > 1 && $requestData['tenpo'][0] !== "0") {
                $criteria = $requestData['tenpoName'] . 'ほか、' . $selectCount . '件';
            } else {
                $criteria = $requestData['tenpoName'];
            }
            $criteriaList[] = ['name' => '店舗名', 'value' => $criteria];
        }

        //仕入先
        $criteria = $requestData['shiiresakiName'];
        $criteriaList[] = ['name' => '仕入先', 'value' => $criteria];

        //大分類
        $criteria = $requestData['daibunruiName'];
        $criteriaList[] = ['name' => '大分類', 'value' => $criteria];

        //食材コード
        if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
            $criteria = $requestData['shokuzaiCodeFrom'];
            $criteria .= ' ～ ';
            if ($this->notEmpty($requestData['shokuzaiCodeTo'])) {
                $criteria .= $requestData['shokuzaiCodeTo'];
            }
        } else {
            if ($this->notEmpty($requestData['shokuzaiCodeTo'])) {
                $criteria = ' ～ ' . $requestData['shokuzaiCodeTo'];
            } else {
                $criteria = '指定無し';
            }
        }
        $criteriaList[] = ['name' => '食材コード', 'value' => $criteria];

        //食材名称
        $criteria = $requestData['shokuzaiName'];
        $criteriaList[] = ['name' => '食材名称', 'value' => $criteria];

        //価格設定
        switch ($requestData['priceSettingExists']) {
            case '9';
                $criteria = '全て';
                break;
            case '0';
                $criteria = '未設定';
                break;
            case '1';
                $criteria = '設定済';
                break;
        }
        $criteriaList[] = ['name' => '価格設定', 'value' => $criteria];

        //検索表示指定
        if ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
            $criteria = '大分類/食材';
        } elseif ($requestData['kensakuDisplay_daibunrui'] === '1') {
            $criteria = '大分類';
        } else {
            $criteria = '食材';
        }
        $criteriaList[] = ['name' => '検索表示指定', 'value' => $criteria];

        //取扱終了
        if ($requestData['handingEnd'] === '1') {
            $criteria = '含む';
        } else {
            $criteria = '含まない';
        }
        $criteriaList[] = ['name' => '取扱終了', 'value' => $criteria];

        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
     *
     *
     * ダウンロード用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteDownloadLogTables(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->deleteDownloadLogAndCriteria($shoriId);
    }

    /**
     * [Z_バッチ実行SQL]へのデータ取得SQL登録処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql_ForSelectData(array $requestData): string
    {
        //検索条件をバッチ実行SQLに保存し、処理IDを返す
        $stmt = $this->getStmt_selectDataByRequestData($requestData);
        $dao = new ZBatchSqlDao($this->info);
        return $dao->insertBatchSql($this->programId, $stmt);
    }

    /**
     * select用のステートメントを返却する。
     *
     * @param array $requestData 検索条件（画面のフォーム入力データ）
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_selectDataByRequestData(array $requestData): AspitStatementForBatch
    {
        $priceSettingTaniFlg = 0;
        //価格設定単位
        define("PRICE_SETTING_TANI_1", 1);  //--- FC
        define("PRICE_SETTING_TANI_2", 2);  //--- 店舗
        define("PRICE_SETTING_TANI_3", 3);  //--- FC＋仕入先
        define("PRICE_SETTING_TANI_4", 4); //--- 店舗＋仕入先
        define("PRICE_SETTING_TANI_5", 5);  //--- FC＋大分類
        define("PRICE_SETTING_TANI_6", 6);  //--- 店舗＋大分類
        define("PRICE_SETTING_TANI_7", 7);  //--- FC＋食材
        define("PRICE_SETTING_TANI_8", 8);  //--- 店舗＋食材
        define("PRICE_SETTING_TANI_9", 9);  //--- FC＋仕入先＋大分類
        define("PRICE_SETTING_TANI_10", 10); //--- 店舗＋仕入先＋大分類
        define("PRICE_SETTING_TANI_11", 11); //--- FC＋仕入先＋食材
        define("PRICE_SETTING_TANI_12", 12); //--- 店舗＋仕入先＋食材
        define("PRICE_SETTING_TANI_13", 13); //--- FC＋大分類＋食材
        define("PRICE_SETTING_TANI_14", 14); //--- 店舗＋大分類＋食材
        define("PRICE_SETTING_TANI_15", 15); //--- FC＋仕入先＋大分類＋食材
        define("PRICE_SETTING_TANI_16", 16); //--- 店舗＋仕入先＋大分類＋食材

        //■価格設定単位の判断
        switch ($requestData['priceSettingTani']) {
            case 1;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_1;        //--- FC
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_5;        //--- FC＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_7;        //--- FC＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_13;      //--- FC＋大分類＋食材
                }
                break;
            case 2;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_3;        //--- FC＋仕入先
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_9;        //--- FC＋仕入先＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_11;       //--- FC＋仕入先＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_15;       //--- FC＋仕入先＋大分類＋食材
                }
                break;
            case 3;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_2;        //--- 店舗
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_6;        //--- 店舗＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_8;        //--- 店舗＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_14;       //--- 店舗＋大分類＋食材
                }
                break;
            case 4;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_4;        //--- 店舗＋仕入先
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_10;       //--- 店舗＋仕入先＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_12;       //--- 店舗＋仕入先＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_16;       //--- 店舗＋仕入先＋大分類＋食材
                }
                break;
        }

        // 明細レコード取得用SQLの構築
        $meisai_select = "";
        $params = [];
        $orderByList = [];

        switch ($priceSettingTaniFlg) {
            case 1;                                 // FC
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD'];
                break;
            case 2;                                // 店舗
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $orderByList = ['企業CD', '店舗CD'];
                break;
            case 3;                                 // FC＋仕入先
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '仕入先CD'];
                break;
            case 4;                              // 店舗＋仕入先
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $orderByList = ['企業CD', '店舗CD', '仕入先CD'];
                break;
            case 5;     // FC＋大分類
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '大分類CD'];
                break;
            case 6;                                 // 店舗＋大分類
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $orderByList = ['企業CD', '店舗CD', '大分類CD'];
                break;
            case 7;                                  // FC＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '企業食材CD'];
                break;
            case 8;                                  // 店舗＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', '店舗CD', '企業食材CD'];
                break;
            case 9;                                 // FC＋仕入先＋大分類
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '仕入先CD', '大分類CD'];
                break;
            case 10;                                 // 店舗＋仕入先＋大分類
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $orderByList = ['企業CD', '店舗CD', '仕入先CD', '大分類CD'];
                break;
            case 11;                                 // FC＋仕入先＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '仕入先CD', '企業食材CD'];
                break;
            case 12;                                 // 店舗＋仕入先＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', '店舗CD', '仕入先CD', '企業食材CD'];
                break;
            case 13;                                // FC＋大分類＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '大分類CD', '企業食材CD'];
                break;
            case 14;                                 // 店舗＋大分類＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', '店舗CD', '大分類CD', '企業食材CD'];
                break;
            case 15;                                // FC＋仕入先＋大分類＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', 'FCｵｰﾅｰ企業CD', '仕入先CD', '大分類CD', '企業食材CD'];
                break;
            case 16;                                 // 店舗＋仕入先＋大分類＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ALL ';

                $meisai_select .= $sql_Shokuzai;

                $orderByList = ['企業CD', '店舗CD', '仕入先CD', '大分類CD', '企業食材CD'];
                break;
        }

        $meisai_select = str_replace('TOP 1001', '', $meisai_select);

        //SQL構築
        $sql = "SELECT *, :priceSettingTani AS 価格設定単位 ";
        $sql .= " FROM ( " . $meisai_select . " ) WK_Meisai";
        $sql .= ' ORDER BY ' . implode(',', $orderByList);

        $priceSettingTaniFlg_FCOwner = [1, 3, 5, 7, 9, 11, 13, 15];

        //プリペアドステートメント（※タイムアウトを180秒に指定）
        $stmt = $this->prepareForBatch($sql, 180);
        foreach ($params as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }
        if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
            //createSqlMeisai_FCOwnerの分
            $this->bindSelectedTenpoValue($stmt, $requestData['fcmode'], TenpoKubun::TENPO, $requestData['baseDate'], 'prefix');
        }
        $stmt->bindIntValue('priceSettingTani', $requestData['priceSettingTani']);
        return $stmt;
    }

    //endregion

    //region waitDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     *
     * @param string $shoriId 処理ID
     * @return string [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus(string $shoriId): string
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadStatus($shoriId);
    }

    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     *
     * ダウンロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateDownloadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region uploadFileメソッドでの利用メソッド
    /**
     * [L_アップロードログF] への登録処理。
     *
     * @param string $targetFileName 処理対象ファイル名
     * @param string $targetFilePath 処理対象のファイルパス
     * @return string [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog(string $targetFileName, string $targetFilePath): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_アップロードログF]
([実行日時]
,[ProgramId]
,[実行ユーザID]
,[ログオン利用者区分]
,[作業ユーザ企業CD]
,[作業ユーザ店舗CD]
,[ファイル名]
,[処理対象ファイルパス]
)
VALUES
(replace(CONVERT(varchar, getdate(), 121), '-', '/')
,:programId
,:logonUserId
,:logonUserType
,:kigyoCode
,:tenpoCode
,CONVERT(varchar(200), :targetFileName)
,:targetFilePath
)
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('logonUserType', $aspitSession->logonUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('targetFileName', $targetFileName);
        $stmt->bindStrValue('targetFilePath', $targetFilePath);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            if (is_numeric($shoriId)) {
                return $shoriId;
            } else {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //UPDATE実行
        $stmt->executeSql();
    }
    //endregion

    //region waitUploadメソッドでの利用メソッド
    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_アップロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_アップロードログF] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * アップロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateUploadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用メソッド
    /**
     * [L_ダウンロードログF] の取得処理。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_ダウンロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_ダウンロード検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_アップロードログF] の取得処理。
     *
     * @param int $limitCount 抽出件数
     * @return array [L_アップロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [処理ID]
,[実行日時]
,[実行ユーザID]
,[処理ｽﾃｰﾀｽ]
,[対象件数]
,[処理件数]
,[エラー件数]
,[ファイル名]
,[処理対象ファイルパス]
,[バックアップファイルパス]
,[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
 AND ログ.[ログオン利用者区分] = :logonUserType
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $sql = str_replace('TOP 100', "TOP $limitCount", $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ログオン利用者区分] = :logonUserType', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode
     * @param string $programId プログラムID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadFilePaths($shoriId, $fcmode, $programId);
    }

    /**
     * [L_アップロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadFileInfo(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[バックアップファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ファイル名'];
        $filePath = $fileInfo['バックアップファイルパス'];
        return [$fileName, $filePath];
    }

    /**
     * [L_アップロードログF] の取得処理（エラーファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadErrorFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['ファイル名'];
        $filePath = $fileInfo['エラーファイルパス'];
        return [$fileName, $filePath];
    }
    //endregion

}
