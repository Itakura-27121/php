<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Sales\Dao;

//インポート
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Controller\WebApi\Dao\BaseWebApiDao;

/**
 * WebAPI（日報データ）のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 25.5.26  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
class DailyDao extends BaseWebApiDao
{

    /**
     * 日報データのリスト取得処理。
     *
     * @param array $requestData リクエストデータ
     * @param int   $count       最大取得件数
     * @return array 日報データのリスト
     * @throws AspitDatabaseException データベースエラー時
     */
    public function selectList(array $requestData, int $count): array
    {
        //SQL構築 TODO: [A_日別売上F]以外にも参照が必要なテーブルが存在する・その他SQLを完成させる
        $sql = <<<SQL
SELECT TOP {$count}
 [A_日別売上F].[企業CD] AS company_code
,[M_企業].[企業略称] AS company_name
,[A_日別売上F].[店舗CD] AS store_code
,[A_日別売上F].[売上日]
,[A_日別売上F].[売上年度]
,[A_日別売上F].[週CD]
,[A_日別売上F].[曜日区分]
,[A_日別売上F].[休日区分]
,[A_日別売上F].[天候]
,[A_日別売上F].[総売上]
,[A_日別売上F].[割引件数]
,[A_日別売上F].[割引金額]
,[A_日別売上F].[値引件数]
,[A_日別売上F].[値引金額]
,[A_日別売上F].[販促券件数]
,[A_日別売上F].[販促券金額]
,[A_日別売上F].[ｻｰﾋﾞｽ料]
,[A_日別売上F].[純売上]
,[A_日別売上F].[外税対象売上]
,[A_日別売上F].[内税対象売上]
,[A_日別売上F].[非課税対象売上]
,[A_日別売上F].[消費税]
,[A_日別売上F].[内税消費税]
,[A_日別売上F].[組数]
,[A_日別売上F].[客数]
,[A_日別売上F].[現金売上件数]
,[A_日別売上F].[現金売上金額]
,[A_日別売上F].[ｸﾚｼﾞｯﾄ売上件数]
,[A_日別売上F].[ｸﾚｼﾞｯﾄ売上金額]
,[A_日別売上F].[金券売上件数]
,[A_日別売上F].[金券売上金額]
,[A_日別売上F].[ｸｰﾎﾟﾝ売上釣銭あり件数]
,[A_日別売上F].[ｸｰﾎﾟﾝ売上釣銭あり金額]
,[A_日別売上F].[ｸｰﾎﾟﾝ売上釣銭なし件数]
,[A_日別売上F].[ｸｰﾎﾟﾝ売上釣銭なし金額]
,[A_日別売上F].[掛売売上件数]
,[A_日別売上F].[掛売売上金額]
,[A_日別売上F].[端数値引件数]
,[A_日別売上F].[端数値引金額]
,[A_日別売上F].[戻し件数]
,[A_日別売上F].[戻し金額]
,[A_日別売上F].[訂正件数]
,[A_日別売上F].[訂正金額]
,[A_日別売上F].[準備金]
,[A_日別売上F].[入金件数]
,[A_日別売上F].[入金金額]
,[A_日別売上F].[出金件数]
,[A_日別売上F].[出金金額]
,[A_日別売上F].[返金件数]
,[A_日別売上F].[返金金額]
,[A_日別売上F].[ﾚｼﾞ残高]
,[A_日別売上F].[銀行入金額]
,[A_日別売上F].[釣銭回収額]
,[A_日別売上F].[過不足]
,[A_日別売上F].[仕入準備金]
,[A_日別売上F].[仕入金]
,[A_日別売上F].[繰越準備金]
,[A_日別売上F].[入金後過不足]
,[A_日別売上F].[金種10000]
,[A_日別売上F].[金種5000]
,[A_日別売上F].[金種2000]
,[A_日別売上F].[金種1000]
,[A_日別売上F].[金種500]
,[A_日別売上F].[金種100]
,[A_日別売上F].[金種50]
,[A_日別売上F].[金種10]
,[A_日別売上F].[金種5]
,[A_日別売上F].[金種1]
,[A_日別売上F].[値割引税]
,[A_日別売上F].[ﾕｰｻﾞID]
,[A_日別売上F].[更新日付]
,[A_日別売上F].[外税対象売上_標準税率分]
,[A_日別売上F].[外税対象売上_軽減税率分]
,[A_日別売上F].[内税対象売上_標準税率分]
,[A_日別売上F].[内税対象売上_軽減税率分]
,[A_日別売上F].[消費税_標準税率分]
,[A_日別売上F].[消費税_軽減税率分]
,[A_日別売上F].[内税消費税_標準税率分]
,[A_日別売上F].[内税消費税_軽減税率分]
 FROM [A_日別売上F] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [A_日別売上F].[企業CD]
SQL;
        //パラメータ情報
        $parameterInfoList = new ParameterInfoList();
        //条件リスト
        $conditionList = [];
        //標準絞り込み
        $conditionList[] = $this->getStandardCondition('[A_日別売上F]', 'prefix');
        $this->addStandardConditionParam($parameterInfoList, 'prefix');

        //企業CD絞り込み
        if ($this->notEmpty($requestData['company_code'])) {
            $conditionList[] = '[企業CD] = :companyCode';
            $parameterInfoList->addIntValue('companyCode', $requestData['company_code']);
        }

        //TODO: 実装する ： store_code
        //TODO: 実装する ： company_store_code
        //TODO: 実装する ： fiscal_year_from
        //TODO: 実装する ： fiscal_year_to
        //TODO: 実装する ： fiscal_month_from
        //TODO: 実装する ： fiscal_month_to
        //TODO: 実装する ： date_from
        //TODO: 実装する ： date_to
        //TODO: 実装する ： offset

        $sql .= ' WHERE ' . implode(' AND ', $conditionList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 日報データの件数取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return int 日報データの件数
     * @throws AspitDatabaseException データベースエラー時
     */
    public function selectCount(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*) FROM [A_日別売上F] WITH(NOLOCK)
SQL;
        //パラメータ情報
        $parameterInfoList = new ParameterInfoList();
        //条件リスト
        $conditionList = [];
        //標準絞り込み
        $conditionList[] = $this->getStandardCondition('[M_店舗]', 'prefix');
        $this->addStandardConditionParam($parameterInfoList, 'prefix');

        //企業CD絞り込み
        if ($this->notEmpty($requestData['company_code'])) {
            $conditionList[] = '[企業CD] = :companyCode';
            $parameterInfoList->addIntValue('companyCode', $requestData['company_code']);
        }

        //TODO: 実装する ： store_code
        //TODO: 実装する ： company_store_code
        //TODO: 実装する ： fiscal_year_from
        //TODO: 実装する ： fiscal_year_to
        //TODO: 実装する ： fiscal_month_from
        //TODO: 実装する ： fiscal_month_to
        //TODO: 実装する ： date_from
        //TODO: 実装する ： date_to
        //TODO: 実装する ： offset

        $sql .= ' WHERE ' . implode(' AND ', $conditionList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        try {
            //数値型単一項目取得
            return $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            return 0;
        }
    }
}
