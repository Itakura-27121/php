<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\Master\BrandKubun;
use App\Common\Enum\Food\Master\ButsuryuKubun;
use App\Common\Enum\Food\Master\DecimalHacchu;
use App\Common\Enum\Food\Master\DenpyoMeisaiInputTargetKubun;
use App\Common\Enum\Food\Master\ExpensesKubun;
use App\Common\Enum\Food\Master\FuteikanTargetKubun;
use App\Common\Enum\Food\Master\HacchuKubun;
use App\Common\Enum\Food\Master\HanseihinKubun;
use App\Common\Enum\Food\Master\InfoKanriKubun;
use App\Common\Enum\Food\Master\KowakeTargetFlag;
use App\Common\Enum\Food\Master\LossKanriTargetKubun;
use App\Common\Enum\Food\Master\ShiireKubun;
use App\Common\Enum\Food\Master\ShokuchiKubun;
use App\Common\Enum\Food\Master\ShoninStatus;
use App\Common\Enum\Food\Master\SoubahinKubun;
use App\Common\Enum\Food\Master\TankaKubun;
use App\Common\Enum\Food\Master\TaxKubun;
use App\Common\Enum\Food\Master\TaxRateKubun;
use App\Common\Enum\Food\Master\TemperatureZone;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「食材変更履歴（企業食材マスタ）」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @version  Rev 19.1.17  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 * @version  Rev 19.10.7  保守対応・20191004 食材マスタの変更履歴不具合対応・selectShokuzaiHistoryDataList()の判断処理修正 by 吉村
 * @version  Rev 23.9.14  V2A9-450 レスポンス向上対応 第2フェーズ（s-1208）selectKigyoShokuzaiHistoryListのSQLを修正 by 阿部
 * @version  Rev 23.10.11 V2A9-450 レスポンス向上対応 第2フェーズ（s-1208）本番未リリースの修正部分を本番に合わせて戻す修正 by 田坂
 * @version  Rev 25.8.7  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */
class Tmf431Dao extends BaseAspitFoodDao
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
     * 表示制御関連情報の取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return array 表示制御関連情報。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectControlInfo(array $requestData): array
    {
        switch ($requestData['hanseihinKubun']) {
            case HanseihinKubun::SHOKUZAI:
                //SQL構築（食材の場合）
                $sql = <<<SQL
SELECT
 CASE WHEN EXISTS (SELECT * FROM [M_中分類] WITH(NOLOCK) WHERE [M_中分類].[企業CD] = [M_企業修正].[企業CD])
 THEN 1
 ELSE 0
 END AS 中分類有無
,[M_企業修正].[食材承認ルート設定使用段階]
,[M_ｺﾝﾄﾛｰﾙ].[新消費税区分使用ﾌﾗｸﾞ]
,[M_ｺﾝﾄﾛｰﾙ].[伝票明細入力対象使用ﾌﾗｸﾞ]
,[M_ｺﾝﾄﾛｰﾙ].[ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ]
,ISNULL([M_企業仕入先].[食材承認ルート使用有無区分], 0) AS 食材承認ルート使用有無区分
,CASE WHEN EXISTS (SELECT * FROM [M_店舗] WITH(NOLOCK) WHERE [M_店舗].[企業CD] = [M_企業修正].[企業CD] AND [M_店舗].[店舗区分] = 2)
 THEN 1
 ELSE 0
 END AS 配送店舗有無
 FROM [M_業者企業食材] WITH(NOLOCK)
 CROSS JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
 INNER JOIN [M_企業修正] WITH(NOLOCK)
 ON [M_企業修正].[企業CD] = [M_業者企業食材].[企業CD]
 LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
 ON [M_企業仕入先].[企業CD] = [M_業者企業食材].[企業CD]
 AND [M_企業仕入先].[仕入先CD] = [M_業者企業食材].[業者CD]
 WHERE [M_業者企業食材].[食材ID] = :shokuzaiId
 AND [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('shokuzaiId', $requestData['shokuzaiId']);
                break;
            case HanseihinKubun::HANSEIHIN:
                //SQL構築（半製品の場合）
                $sql = <<<SQL
SELECT
 CASE WHEN EXISTS (SELECT * FROM [M_中分類] WITH(NOLOCK) WHERE [M_中分類].[企業CD] = [M_企業修正].[企業CD])
 THEN 1
 ELSE 0
 END AS 中分類有無
,[M_企業修正].[食材承認ルート設定使用段階]
,[M_ｺﾝﾄﾛｰﾙ].[ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ]
,CASE WHEN EXISTS (SELECT * FROM [M_店舗] WITH(NOLOCK) WHERE [M_店舗].[企業CD] = [M_企業修正].[企業CD] AND [M_店舗].[店舗区分] = 2)
 THEN 1
 ELSE 0
 END AS 配送店舗有無
 FROM [M_企業修正] WITH(NOLOCK)
 CROSS JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
 WHERE [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 AND [M_企業修正].[企業CD] = :kigyoCode
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }
        try {
            //１行の全項目取得
            $controlInfo = $stmt->selectFirstRow();
            if ($controlInfo['食材承認ルート設定使用段階'] === '2') {
                $controlInfo['updateMethod2Name'] = '最終承認';
            } else {
                $controlInfo['updateMethod2Name'] = '承認';
            }
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($requestData['hanseihinKubun'] === HanseihinKubun::SHOKUZAI) {
            //SQL構築
            $sql = <<<SQL
SELECT
 ISNULL((SELECT MAX([食材ID枝番]) FROM [M_業者企業食材_単価] WITH(NOLOCK) WHERE [食材ID] = :shokuzaiId_1), 1) AS MAX食材ID枝番
,ISNULL((SELECT MAX([食材ID枝番]) FROM [M_履歴_業者企業食材_単価] WITH(NOLOCK) WHERE [食材ID] = :shokuzaiId_2), 1) AS MAX履歴食材ID枝番
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shokuzaiId_1', $requestData['shokuzaiId']);
            $stmt->bindIntValue('shokuzaiId_2', $requestData['shokuzaiId']);
            try {
                //１行の全項目取得
                $controlInfo += $stmt->selectFirstRow();
                if ($controlInfo['MAX食材ID枝番'] < $controlInfo['MAX履歴食材ID枝番']) {
                    $controlInfo['MAX食材ID枝番'] = $controlInfo['MAX履歴食材ID枝番'];
                }
            } catch (AspitNoRecordException $e) {
                $controlInfo += ['MAX食材ID枝番' => 1];
            }
        }
        return $controlInfo;
    }

    /**
     * 履歴テーブルの列情報リストの取得処理。
     *
     * @param string $hanseihinKubun 半製品区分
     * @param array  $controlInfo    表示制御関連情報
     * @return array                 履歴テーブルの列情報リスト。列情報の意味は以下の通り。
     *                               [
     *                               'key'        => '一意識別用。selectHistoryDataList()での項目名と合わせる',
     *                               'level'      => '列のヘッダ最下行。現状、2 or 3。',
     *                               'level1Name' => '列のヘッダ１行目のテキスト',
     *                               'level2Name' => '列のヘッダ２行目のテキスト',
     *                               'level3Name' => '列のヘッダ３行目のテキスト',
     *                               'class'      => '列のヘッダ最下行での指定class。Tmf431.css の「履歴テーブルの列幅定義」を参照',
     *                               'align'      => 'left or right or center',
     *                               ]
     */
    public function selectColumnInfoList(string $hanseihinKubun, array $controlInfo): array
    {
        //・履歴テーブルの列情報リストの構築
        $columnInfoList = [];

        //★管理項目＝＞半製品区分を問わない
        $columnInfoList[] = ['key' => 'updateDateTime', 'level' => 2, 'level1Name' => '管理項目', 'level2Name' => '変更日時', 'level3Name' => '', 'class' => 'date-time', 'align' => 'center'];
        $columnInfoList[] = ['key' => 'updateUserType', 'level' => 2, 'level1Name' => '管理項目', 'level2Name' => '更新者', 'level3Name' => '', 'class' => 'user-type', 'align' => 'center'];
        $columnInfoList[] = ['key' => 'updateMethod', 'level' => 2, 'level1Name' => '管理項目', 'level2Name' => '更新方法', 'level3Name' => '', 'class' => 'update-method', 'align' => 'center'];
        $columnInfoList[] = ['key' => 'updateUserId', 'level' => 2, 'level1Name' => '管理項目', 'level2Name' => "更新\nユーザー", 'level3Name' => '', 'class' => 'user-id', 'align' => 'center'];

        //★食材基本情報＝＞半製品区分を問わない
        $columnInfoList[] = ['key' => 'kigyoShokuzaiName', 'level' => 2, 'level1Name' => '食材基本情報', 'level2Name' => '企業食材名称', 'level3Name' => '', 'class' => 'shokuzai-name', 'align' => 'left'];

        //★企業＝＞半製品区分による制御アリ・他の制御アリ
        $columnInfoList[] = ['key' => 'kigyoShokuzaiKana', 'level' => 2, 'level1Name' => '企業', 'level2Name' => '企業食材ｶﾅ名称', 'level3Name' => '', 'class' => 'shokuzai-name', 'align' => 'left'];
        $columnInfoList[] = ['key' => 'hanseihinKubun', 'level' => 2, 'level1Name' => '企業', 'level2Name' => "半製品\n区分", 'level3Name' => '', 'class' => 'hanseihin-kubun', 'align' => 'center'];
        $columnInfoList[] = ['key' => 'daibunrui', 'level' => 2, 'level1Name' => '企業', 'level2Name' => '大分類', 'level3Name' => '', 'class' => 'bunrui-name', 'align' => 'left'];
        if ($controlInfo['中分類有無']) {
            //中分類使用時のみ
            $columnInfoList[] = ['key' => 'chubunrui', 'level' => 2, 'level1Name' => '企業', 'level2Name' => '中分類', 'level3Name' => '', 'class' => 'bunrui-name', 'align' => 'left'];
        }
        if ($hanseihinKubun === HanseihinKubun::SHOKUZAI) {
            //・取扱開始日
            $columnInfoList[] = ['key' => 'useDateFrom_Kigyo', 'level' => 3, 'level1Name' => '企業', 'level2Name' => '取扱開始日', 'level3Name' => '企業', 'class' => 'date', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'useDateFrom_Shiire', 'level' => 3, 'level1Name' => '企業', 'level2Name' => '取扱開始日', 'level3Name' => '仕入先', 'class' => 'date', 'align' => 'center'];
            //・取扱終了日
            $columnInfoList[] = ['key' => 'useDateTo_Kigyo', 'level' => 3, 'level1Name' => '企業', 'level2Name' => '取扱終了日', 'level3Name' => '企業', 'class' => 'date', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'useDateTo_Shiire', 'level' => 3, 'level1Name' => '企業', 'level2Name' => '取扱終了日', 'level3Name' => '仕入先', 'class' => 'date', 'align' => 'center'];
        }
        $columnInfoList[] = ['key' => 'shiireKubun', 'level' => 2, 'level1Name' => '企業', 'level2Name' => '仕入区分', 'level3Name' => '', 'class' => 'kubun-name-normal', 'align' => 'center'];
        $columnInfoList[] = ['key' => 'expensesKubun', 'level' => 2, 'level1Name' => '企業', 'level2Name' => '経費区分', 'level3Name' => '', 'class' => 'kubun-name-normal', 'align' => 'center'];
        if ($hanseihinKubun === HanseihinKubun::SHOKUZAI) {
            $columnInfoList[] = ['key' => 'shohinInfoKanriKubun', 'level' => 2, 'level1Name' => '企業', 'level2Name' => "商品情報\n管理区分", 'level3Name' => '', 'class' => 'kubun-name-normal', 'align' => 'center'];
        }
        $columnInfoList[] = ['key' => 'tanaban', 'level' => 2, 'level1Name' => '企業', 'level2Name' => '棚番', 'level3Name' => '', 'class' => 'tanaban', 'align' => 'center'];
        $columnInfoList[] = ['key' => 'brandKubun', 'level' => 2, 'level1Name' => '企業', 'level2Name' => "PB/NB\n区分", 'level3Name' => '', 'class' => 'kubun-name-normal', 'align' => 'center'];
        $columnInfoList[] = ['key' => 'jishaKanriItem', 'level' => 2, 'level1Name' => '企業', 'level2Name' => '自社管理項目', 'level3Name' => '', 'class' => 'jisha-kanri-item', 'align' => 'left'];
        $columnInfoList[] = ['key' => 'lossKanriTargetKubun', 'level' => 2, 'level1Name' => '企業', 'level2Name' => 'ロス管理対象区分', 'level3Name' => '', 'class' => 'loss-kanri-target-kubun', 'align' => 'center'];
        if ($hanseihinKubun === HanseihinKubun::SHOKUZAI) {
            $columnInfoList[] = ['key' => 'kowakeTargetKubun', 'level' => 2, 'level1Name' => '企業', 'level2Name' => "小分け\n対象区分", 'level3Name' => '', 'class' => 'kubun-name-normal', 'align' => 'center'];
        }

        //★仕入先＝＞半製品では無し・他の制御アリ
        if ($hanseihinKubun === HanseihinKubun::SHOKUZAI) {
            $columnInfoList[] = ['key' => 'shiiresakiName', 'level' => 2, 'level1Name' => '仕入先', 'level2Name' => '仕入先名称', 'level3Name' => '', 'class' => 'shiiresaki-name', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'shiiresakiShokuzaiCode', 'level' => 2, 'level1Name' => '仕入先', 'level2Name' => "仕入先食材\nコード", 'level3Name' => '', 'class' => 'shokuzai-code', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'shiiresakiShokuzaiName', 'level' => 2, 'level1Name' => '仕入先', 'level2Name' => '仕入先食材名称', 'level3Name' => '', 'class' => 'shokuzai-name', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'shiiresakiShokuzaiKana', 'level' => 2, 'level1Name' => '仕入先', 'level2Name' => '仕入先食材ｶﾅ名称', 'level3Name' => '', 'class' => 'shokuzai-name', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'kikaku', 'level' => 2, 'level1Name' => '仕入先', 'level2Name' => '規格', 'level3Name' => '', 'class' => 'kikaku', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'kikakuKana', 'level' => 2, 'level1Name' => '仕入先', 'level2Name' => '規格ｶﾅ名称', 'level3Name' => '', 'class' => 'shokuzai-name', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'deliveryPattern', 'level' => 2, 'level1Name' => '仕入先', 'level2Name' => '配送パターン', 'level3Name' => '', 'class' => 'short-name', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'deliveryPatternAdditional', 'level' => 2, 'level1Name' => '仕入先', 'level2Name' => '追加配送パターン', 'level3Name' => '', 'class' => 'delivery-pattern-additional', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'temperatureZone', 'level' => 2, 'level1Name' => '仕入先', 'level2Name' => '温度帯', 'level3Name' => '', 'class' => 'short-name', 'align' => 'center'];
            if ($controlInfo['食材承認ルート使用有無区分'] > 0) {
                //M_企業仕入先の食材承認ルート使用有無区分=1
                $columnInfoList[] = ['key' => 'shoninRoute', 'level' => 2, 'level1Name' => '仕入先', 'level2Name' => '承認ルート', 'level3Name' => '', 'class' => 'shonin-route', 'align' => 'left'];
            }
        }


        //★単価設定＝＞半製品では無し・他の制御アリ
        if ($hanseihinKubun === HanseihinKubun::SHOKUZAI) {
            //・本部単価
            $columnInfoList[] = ['key' => 'tanka1_oldHonbuTanka_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '本部単価', 'level3Name' => '企業', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka1_oldHonbuTanka_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '本部単価', 'level3Name' => '仕入先', 'class' => 'tanka', 'align' => 'right'];
            //・店舗単価
            $columnInfoList[] = ['key' => 'tanka1_oldTenpoTanka_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '店舗単価', 'level3Name' => '企業', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka1_oldTenpoTanka_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '店舗単価', 'level3Name' => '仕入先', 'class' => 'tanka', 'align' => 'right'];
            //・店舗単価適用区分
            $columnInfoList[] = ['key' => 'tanka1_oldTenpoTankaKubun_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '店舗単価適用区分', 'level3Name' => '企業', 'class' => 'kubun-name-normal', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka1_oldTenpoTankaKubun_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '店舗単価適用区分', 'level3Name' => '仕入先', 'class' => 'kubun-name-normal', 'align' => 'center'];
            //・新単価開始日
            $columnInfoList[] = ['key' => 'tanka1_newTankaBeginDate_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '新単価開始日', 'level3Name' => '企業', 'class' => 'date', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka1_newTankaBeginDate_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '新単価開始日', 'level3Name' => '仕入先', 'class' => 'date', 'align' => 'center'];
            //・本部新単価
            $columnInfoList[] = ['key' => 'tanka1_newHonbuTanka_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '本部新単価', 'level3Name' => '企業', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka1_newHonbuTanka_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '本部新単価', 'level3Name' => '仕入先', 'class' => 'tanka', 'align' => 'right'];
            //・店舗新単価
            $columnInfoList[] = ['key' => 'tanka1_newTenpoTanka_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '店舗新単価', 'level3Name' => '企業', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka1_newTenpoTanka_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '店舗新単価', 'level3Name' => '仕入先', 'class' => 'tanka', 'align' => 'right'];
            //・店舗新単価適用区分
            $columnInfoList[] = ['key' => 'tanka1_newTenpoTankaKubun_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '店舗新単価適用区分', 'level3Name' => '企業', 'class' => 'kubun-name-normal', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka1_newTenpoTankaKubun_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '店舗新単価適用区分', 'level3Name' => '仕入先', 'class' => 'kubun-name-normal', 'align' => 'center'];
            //・発注単位
            $columnInfoList[] = ['key' => 'tanka1_hacchuUnit_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '発注単位', 'level3Name' => '企業', 'class' => 'kubun-name-short', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka1_hacchuUnit_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '発注単位', 'level3Name' => '仕入先', 'class' => 'kubun-name-short', 'align' => 'center'];
            //・発注入数
            $columnInfoList[] = ['key' => 'tanka1_hacchuIrisu_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '発注入数', 'level3Name' => '企業', 'class' => 'irisu', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka1_hacchuIrisu_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '発注入数', 'level3Name' => '仕入先', 'class' => 'irisu', 'align' => 'right'];
            //・備考
            $columnInfoList[] = ['key' => 'tanka1_biko_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '備考', 'level3Name' => '企業', 'class' => 'biko', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'tanka1_biko_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '備考', 'level3Name' => '仕入先', 'class' => 'biko', 'align' => 'left'];
            //・単価単位（在庫単位）
            $columnInfoList[] = ['key' => 'tanka1_tankaUnit_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => "単価単位\n（在庫単位）", 'level3Name' => '企業', 'class' => 'kubun-name-short', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka1_tankaUnit_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => "単価単位\n（在庫単位）", 'level3Name' => '仕入先', 'class' => 'kubun-name-short', 'align' => 'center'];
            //・小数発注
            $columnInfoList[] = ['key' => 'tanka1_decimalHacchu_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '小数発注', 'level3Name' => '企業', 'class' => 'kubun-name-short', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka1_decimalHacchu_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '小数発注', 'level3Name' => '仕入先', 'class' => 'kubun-name-short', 'align' => 'center'];
            //・消費税率区分
            $columnInfoList[] = ['key' => 'tanka1_taxRateKubun', 'level' => 2, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => "消費税率\n区分", 'level3Name' => '', 'class' => 'kubun-name-normal', 'align' => 'center'];
            //・消費税区分
            $columnInfoList[] = ['key' => 'tanka1_oldTaxKubun_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '消費税区分', 'level3Name' => '企業', 'class' => 'kubun-name-short', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka1_oldTaxKubun_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '消費税区分', 'level3Name' => '仕入先', 'class' => 'kubun-name-short', 'align' => 'center'];
            if ($controlInfo['新消費税区分使用ﾌﾗｸﾞ']) {
                //M_ｺﾝﾄﾛｰﾙの新消費税区分使用ﾌﾗｸﾞ＝1
                //・新消費税区分開始日
                $columnInfoList[] = ['key' => 'tanka1_newTaxKubunBeginDate_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '新消費税区分開始日', 'level3Name' => '企業', 'class' => 'date', 'align' => 'center'];
                $columnInfoList[] = ['key' => 'tanka1_newTaxKubunBeginDate_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '新消費税区分開始日', 'level3Name' => '仕入先', 'class' => 'date', 'align' => 'center'];
                //・新消費税区分
                $columnInfoList[] = ['key' => 'tanka1_newTaxKubun_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '新消費税区分', 'level3Name' => '企業', 'class' => 'kubun-name-short', 'align' => 'center'];
                $columnInfoList[] = ['key' => 'tanka1_newTaxKubun_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '新消費税区分', 'level3Name' => '仕入先', 'class' => 'kubun-name-short', 'align' => 'center'];
            }
            //・発注区分
            $columnInfoList[] = ['key' => 'tanka1_hacchuKubun_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '発注区分', 'level3Name' => '企業', 'class' => 'kubun-name-long', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka1_hacchuKubun_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '発注区分', 'level3Name' => '仕入先', 'class' => 'kubun-name-long', 'align' => 'center'];
            //・物流区分
            $columnInfoList[] = ['key' => 'tanka1_butsuryuKubun_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '物流区分', 'level3Name' => '企業', 'class' => 'kubun-name-normal', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka1_butsuryuKubun_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '物流区分', 'level3Name' => '仕入先', 'class' => 'kubun-name-normal', 'align' => 'center'];
            //・諸口区分
            $columnInfoList[] = ['key' => 'tanka1_shokuchiKubun', 'level' => 2, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => "諸口\n区分", 'level3Name' => '', 'class' => 'kubun-name-short', 'align' => 'center'];
            //・相場品区分
            $columnInfoList[] = ['key' => 'tanka1_soubahinKubun_Kigyo', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '相場品区分', 'level3Name' => '企業', 'class' => 'kubun-name-long', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka1_soubahinKubun_Shiire', 'level' => 3, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '相場品区分', 'level3Name' => '仕入先', 'class' => 'kubun-name-long', 'align' => 'center'];
            //・定貫／不定貫
            $columnInfoList[] = ['key' => 'tanka1_futeikanTargetKubun', 'level' => 2, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '定貫／不定貫', 'level3Name' => '', 'class' => 'kubun-name-short', 'align' => 'center'];
            //・伝票明細入力対象
            if ($controlInfo['伝票明細入力対象使用ﾌﾗｸﾞ']) {
                //M_ｺﾝﾄﾛｰﾙの伝票明細入力対象使用ﾌﾗｸﾞ＝1
                $columnInfoList[] = ['key' => 'tanka1_denpyoInputTarget', 'level' => 2, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => "伝票明細\n入力対象", 'level3Name' => '', 'class' => 'kubun-name-long', 'align' => 'center'];
            }
            //・添付ファイル
            $columnInfoList[] = ['key' => 'tanka1_file1', 'level' => 2, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '添付ファイル１', 'level3Name' => '', 'class' => 'file-name', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'tanka1_file2', 'level' => 2, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '添付ファイル２', 'level3Name' => '', 'class' => 'file-name', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'tanka1_file3', 'level' => 2, 'level1Name' => '単価設定（企業／仕入先）', 'level2Name' => '添付ファイル３', 'level3Name' => '', 'class' => 'file-name', 'align' => 'left'];
        }

        //★２価設定＝＞半製品では無し・２価設定使用時
        if ($hanseihinKubun === HanseihinKubun::SHOKUZAI && $controlInfo['MAX食材ID枝番'] >= 2) {
            //・本部単価
            $columnInfoList[] = ['key' => 'tanka2_oldHonbuTanka_Kigyo', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '本部単価', 'level3Name' => '企業', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka2_oldHonbuTanka_Shiire', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '本部単価', 'level3Name' => '仕入先', 'class' => 'tanka', 'align' => 'right'];
            //・店舗単価
            $columnInfoList[] = ['key' => 'tanka2_oldTenpoTanka_Kigyo', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '店舗単価', 'level3Name' => '企業', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka2_oldTenpoTanka_Shiire', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '店舗単価', 'level3Name' => '仕入先', 'class' => 'tanka', 'align' => 'right'];
            //・店舗単価適用区分
            $columnInfoList[] = ['key' => 'tanka2_oldTenpoTankaKubun_Kigyo', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '店舗単価適用区分', 'level3Name' => '企業', 'class' => 'kubun-name-normal', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka2_oldTenpoTankaKubun_Shiire', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '店舗単価適用区分', 'level3Name' => '仕入先', 'class' => 'kubun-name-normal', 'align' => 'center'];
            //・新単価開始日
            $columnInfoList[] = ['key' => 'tanka2_newTankaBeginDate_Kigyo', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '新単価開始日', 'level3Name' => '企業', 'class' => 'date', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka2_newTankaBeginDate_Shiire', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '新単価開始日', 'level3Name' => '仕入先', 'class' => 'date', 'align' => 'center'];
            //・本部新単価
            $columnInfoList[] = ['key' => 'tanka2_newHonbuTanka_Kigyo', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '本部新単価', 'level3Name' => '企業', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka2_newHonbuTanka_Shiire', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '本部新単価', 'level3Name' => '仕入先', 'class' => 'tanka', 'align' => 'right'];
            //・店舗新単価
            $columnInfoList[] = ['key' => 'tanka2_newTenpoTanka_Kigyo', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '店舗新単価', 'level3Name' => '企業', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka2_newTenpoTanka_Shiire', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '店舗新単価', 'level3Name' => '仕入先', 'class' => 'tanka', 'align' => 'right'];
            //・店舗新単価適用区分
            $columnInfoList[] = ['key' => 'tanka2_newTenpoTankaKubun_Kigyo', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '店舗新単価適用区分', 'level3Name' => '企業', 'class' => 'kubun-name-normal', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka2_newTenpoTankaKubun_Shiire', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '店舗新単価適用区分', 'level3Name' => '仕入先', 'class' => 'kubun-name-normal', 'align' => 'center'];
            //・発注単位
            $columnInfoList[] = ['key' => 'tanka2_hacchuUnit_Kigyo', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '発注単位', 'level3Name' => '企業', 'class' => 'kubun-name-short', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka2_hacchuUnit_Shiire', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '発注単位', 'level3Name' => '仕入先', 'class' => 'kubun-name-short', 'align' => 'center'];
            //・発注入数
            $columnInfoList[] = ['key' => 'tanka2_hacchuIrisu_Kigyo', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '発注入数', 'level3Name' => '企業', 'class' => 'irisu', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka2_hacchuIrisu_Shiire', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '発注入数', 'level3Name' => '仕入先', 'class' => 'irisu', 'align' => 'right'];
            //・備考
            $columnInfoList[] = ['key' => 'tanka2_biko_Kigyo', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '備考', 'level3Name' => '企業', 'class' => 'biko', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'tanka2_biko_Shiire', 'level' => 3, 'level1Name' => '2価設定（企業／仕入先）', 'level2Name' => '備考', 'level3Name' => '仕入先', 'class' => 'biko', 'align' => 'left'];
        }

        //★３価設定＝＞半製品では無し・３価設定使用時
        if ($hanseihinKubun === HanseihinKubun::SHOKUZAI && $controlInfo['MAX食材ID枝番'] >= 3) {
            //・本部単価
            $columnInfoList[] = ['key' => 'tanka3_oldHonbuTanka_Kigyo', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '本部単価', 'level3Name' => '企業', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka3_oldHonbuTanka_Shiire', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '本部単価', 'level3Name' => '仕入先', 'class' => 'tanka', 'align' => 'right'];
            //・店舗単価
            $columnInfoList[] = ['key' => 'tanka3_oldTenpoTanka_Kigyo', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '店舗単価', 'level3Name' => '企業', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka3_oldTenpoTanka_Shiire', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '店舗単価', 'level3Name' => '仕入先', 'class' => 'tanka', 'align' => 'right'];
            //・店舗単価適用区分
            $columnInfoList[] = ['key' => 'tanka3_oldTenpoTankaKubun_Kigyo', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '店舗単価適用区分', 'level3Name' => '企業', 'class' => 'kubun-name-normal', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka3_oldTenpoTankaKubun_Shiire', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '店舗単価適用区分', 'level3Name' => '仕入先', 'class' => 'kubun-name-normal', 'align' => 'center'];
            //・新単価開始日
            $columnInfoList[] = ['key' => 'tanka3_newTankaBeginDate_Kigyo', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '新単価開始日', 'level3Name' => '企業', 'class' => 'date', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka3_newTankaBeginDate_Shiire', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '新単価開始日', 'level3Name' => '仕入先', 'class' => 'date', 'align' => 'center'];
            //・本部新単価
            $columnInfoList[] = ['key' => 'tanka3_newHonbuTanka_Kigyo', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '本部新単価', 'level3Name' => '企業', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka3_newHonbuTanka_Shiire', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '本部新単価', 'level3Name' => '仕入先', 'class' => 'tanka', 'align' => 'right'];
            //・店舗新単価
            $columnInfoList[] = ['key' => 'tanka3_newTenpoTanka_Kigyo', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '店舗新単価', 'level3Name' => '企業', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka3_newTenpoTanka_Shiire', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '店舗新単価', 'level3Name' => '仕入先', 'class' => 'tanka', 'align' => 'right'];
            //・店舗新単価適用区分
            $columnInfoList[] = ['key' => 'tanka3_newTenpoTankaKubun_Kigyo', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '店舗新単価適用区分', 'level3Name' => '企業', 'class' => 'kubun-name-normal', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka3_newTenpoTankaKubun_Shiire', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '店舗新単価適用区分', 'level3Name' => '仕入先', 'class' => 'kubun-name-normal', 'align' => 'center'];
            //・発注単位
            $columnInfoList[] = ['key' => 'tanka3_hacchuUnit_Kigyo', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '発注単位', 'level3Name' => '企業', 'class' => 'kubun-name-short', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'tanka3_hacchuUnit_Shiire', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '発注単位', 'level3Name' => '仕入先', 'class' => 'kubun-name-short', 'align' => 'center'];
            //・発注入数
            $columnInfoList[] = ['key' => 'tanka3_hacchuIrisu_Kigyo', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '発注入数', 'level3Name' => '企業', 'class' => 'irisu', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'tanka3_hacchuIrisu_Shiire', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '発注入数', 'level3Name' => '仕入先', 'class' => 'irisu', 'align' => 'right'];
            //・備考
            $columnInfoList[] = ['key' => 'tanka3_biko_Kigyo', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '備考', 'level3Name' => '企業', 'class' => 'biko', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'tanka3_biko_Shiire', 'level' => 3, 'level1Name' => '3価設定（企業／仕入先）', 'level2Name' => '備考', 'level3Name' => '仕入先', 'class' => 'biko', 'align' => 'left'];
        }

        //★半製品情報＝＞食材では無し
        if ($hanseihinKubun === HanseihinKubun::HANSEIHIN) {
            $columnInfoList[] = ['key' => 'hanseihin_oldTanka', 'level' => 2, 'level1Name' => '半製品情報', 'level2Name' => '半製品単価', 'level3Name' => '', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'hanseihin_newTankaBeginDate', 'level' => 2, 'level1Name' => '半製品情報', 'level2Name' => "新半製品\n単価開始日", 'level3Name' => '', 'class' => 'date', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'hanseihin_newTanka', 'level' => 2, 'level1Name' => '半製品情報', 'level2Name' => "新半製品\n単価", 'level3Name' => '', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'hanseihin_tankaUnit', 'level' => 2, 'level1Name' => '半製品情報', 'level2Name' => "単価\n単位\n（在庫\n単位）", 'level3Name' => '', 'class' => 'kubun-name-short', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'hanseihin_useDateFrom', 'level' => 2, 'level1Name' => '半製品情報', 'level2Name' => '取扱開始日', 'level3Name' => '', 'class' => 'date', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'hanseihin_useDateTo', 'level' => 2, 'level1Name' => '半製品情報', 'level2Name' => '取扱終了日', 'level3Name' => '', 'class' => 'date', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'hanseihin_file1', 'level' => 2, 'level1Name' => '半製品情報', 'level2Name' => '添付ファイル１', 'level3Name' => '', 'class' => 'file-name', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'hanseihin_file2', 'level' => 2, 'level1Name' => '半製品情報', 'level2Name' => '添付ファイル２', 'level3Name' => '', 'class' => 'file-name', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'hanseihin_file3', 'level' => 2, 'level1Name' => '半製品情報', 'level2Name' => '添付ファイル３', 'level3Name' => '', 'class' => 'file-name', 'align' => 'left'];
        }

        //★レシピ情報＝＞半製品区分を問わない・他の制御アリ
        $columnInfoList[] = ['key' => 'cookUnit', 'level' => 2, 'level1Name' => 'レシピ情報', 'level2Name' => "調理\n単位", 'level3Name' => '', 'class' => 'kubun-name-short', 'align' => 'center'];
        $columnInfoList[] = ['key' => 'cookRate', 'level' => 2, 'level1Name' => 'レシピ情報', 'level2Name' => '調理倍率', 'level3Name' => '', 'class' => 'cook-rate', 'align' => 'right'];
        $columnInfoList[] = ['key' => 'lossRate', 'level' => 2, 'level1Name' => 'レシピ情報', 'level2Name' => '廃棄率', 'level3Name' => '', 'class' => 'loss-rate', 'align' => 'right'];
        if ($controlInfo['ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ']) {
            //M_ｺﾝﾄﾛｰﾙのﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ＝1
            $columnInfoList[] = ['key' => 'soubahinInitialTanka', 'level' => 2, 'level1Name' => 'レシピ情報', 'level2Name' => "相場品\n初期単価", 'level3Name' => '', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'cook2_cookUnit', 'level' => 3, 'level1Name' => 'レシピ情報', 'level2Name' => '調理単位２', 'level3Name' => "調理\n単位", 'class' => 'kubun-name-short', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'cook2_cookRate', 'level' => 3, 'level1Name' => 'レシピ情報', 'level2Name' => '調理単位２', 'level3Name' => '調理倍率', 'class' => 'cook-rate', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'cook2_lossRate', 'level' => 3, 'level1Name' => 'レシピ情報', 'level2Name' => '調理単位２', 'level3Name' => '廃棄率', 'class' => 'loss-rate', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'cook3_cookUnit', 'level' => 3, 'level1Name' => 'レシピ情報', 'level2Name' => '調理単位３', 'level3Name' => "調理\n単位", 'class' => 'kubun-name-short', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'cook3_cookRate', 'level' => 3, 'level1Name' => 'レシピ情報', 'level2Name' => '調理単位３', 'level3Name' => '調理倍率', 'class' => 'cook-rate', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'cook3_lossRate', 'level' => 3, 'level1Name' => 'レシピ情報', 'level2Name' => '調理単位３', 'level3Name' => '廃棄率', 'class' => 'loss-rate', 'align' => 'right'];
        }

        //★配送部門情報＝＞半製品区分を問わない・配送店舗有無による制御アリ
        if ($controlInfo['配送店舗有無']) {
            $columnInfoList[] = ['key' => 'deliveryBumon', 'level' => 2, 'level1Name' => '配送部門情報', 'level2Name' => '配送部門', 'level3Name' => '', 'class' => 'delivery-bumon-name', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'deliveryBumon_deliveryPattern', 'level' => 2, 'level1Name' => '配送部門情報', 'level2Name' => '配送パターン', 'level3Name' => '', 'class' => 'short-name', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'deliveryBumon_deliveryPatternAdditional', 'level' => 2, 'level1Name' => '配送部門情報', 'level2Name' => '追加配送パターン', 'level3Name' => '', 'class' => 'delivery-pattern-additional', 'align' => 'left'];
            $columnInfoList[] = ['key' => 'deliveryBumon_hacchuUnit', 'level' => 2, 'level1Name' => '配送部門情報', 'level2Name' => "発注\n単位", 'level3Name' => '', 'class' => 'kubun-name-short', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'deliveryBumon_hacchuIrisu', 'level' => 2, 'level1Name' => '配送部門情報', 'level2Name' => '発注入数', 'level3Name' => '', 'class' => 'irisu', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'deliveryBumon_tankaUnit', 'level' => 2, 'level1Name' => '配送部門情報', 'level2Name' => "単価\n単位\n（在庫\n単位）", 'level3Name' => '', 'class' => 'kubun-name-short', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'deliveryBumon_oldFurikaeTanka', 'level' => 2, 'level1Name' => '配送部門情報', 'level2Name' => '振替単価', 'level3Name' => '', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'deliveryBumon_oldFurikaeTankaKubun', 'level' => 2, 'level1Name' => '配送部門情報', 'level2Name' => "振替単価\n適用区分", 'level3Name' => '', 'class' => 'kubun-name-normal', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'deliveryBumon_newFurikaeTankaBeginDate', 'level' => 2, 'level1Name' => '配送部門情報', 'level2Name' => "新\n振替単価\n開始日", 'level3Name' => '', 'class' => 'date', 'align' => 'center'];
            $columnInfoList[] = ['key' => 'deliveryBumon_newFurikaeTanka', 'level' => 2, 'level1Name' => '配送部門情報', 'level2Name' => "新\n振替単価", 'level3Name' => '', 'class' => 'tanka', 'align' => 'right'];
            $columnInfoList[] = ['key' => 'deliveryBumon_newFurikaeTankaKubun', 'level' => 2, 'level1Name' => '配送部門情報', 'level2Name' => "新\n振替単価\n適用区分", 'level3Name' => '', 'class' => 'kubun-name-normal', 'align' => 'center'];
        }

        return $columnInfoList;
    }

    /**
     * [M_業者企業食材_承認履歴].[ステータス] の取得処理
     *
     * @param string $shokuzaiId 食材ID
     * @return string [M_業者企業食材_承認履歴].[ステータス]
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectShoninStatus(string $shokuzaiId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
       [ステータス]
  FROM [M_業者企業食材_承認履歴] WITH(NOLOCK)
 WHERE [食材ID] = :shokuzaiId
 ORDER BY [更新日時] DESC
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    //region 食材のデータ抽出用

    /**
     * 企業食材データ（最新データ）の取得処理（食材用）。
     *
     * @param string $shokuzaiId  食材ID
     * @param array  $controlInfo 表示制御関連情報
     * @return array              企業食材データ。データのキーは一部を除き、履歴テーブルの列情報の'key'。
     *                            'visible' は特殊キーで、管理者の変更を非管理者ユーザに対して表示させないために用いる。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコード無し時。
     */
    public function selectKigyoShokuzaiData(string $shokuzaiId, array $controlInfo): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 業者企業食材.[食材ID] AS shokuzaiId
,企業食材.[最終更新日付] AS updateDateTime
,CASE 企業食材.[最終更新利用者区分]
 WHEN 1 THEN '管理者'
 WHEN 2 THEN '仕入先'
 WHEN 3 THEN '企業本部'
 END AS updateUserType
,CASE 企業食材.[最終更新ｽﾃｰﾀｽ]
 WHEN 1 THEN '一次承認'
 WHEN 2 THEN :updateMethod2Name
 WHEN 3 THEN '差し戻し'
 WHEN 4 THEN '却下'
 WHEN 5 THEN 'チェック済み'
 WHEN 10 THEN '画面編集'
 WHEN 11 THEN 'アップロード'
 WHEN 12 THEN 'FTP'
 END AS updateMethod
,企業食材.[最終更新ﾕｰｻﾞID] AS updateUserId
 ,ISNULL(企業食材.[企業CD], 業者企業食材.[企業CD]) AS kigyoCode
 ,[M_企業].[企業略称] AS kigyoName
,ISNULL(企業食材.[企業食材CD], 業者企業食材.[企業食材CD]) AS kigyoShokuzaiCode
,ISNULL(企業食材.[企業食材名称], 業者企業食材.[企業食材名称]) AS kigyoShokuzaiName
,ISNULL(企業食材.[企業食材ｶﾅ名称], 業者企業食材.[企業食材ｶﾅ名称]) AS kigyoShokuzaiKana
,企業食材.[半製品区分] AS hanseihinKubun
,ISNULL([M_大分類].[大分類名称], '') AS daibunrui
,ISNULL([M_中分類].[中分類名称], '') AS chubunrui
,企業食材.[仕入区分] AS shiireKubun
,企業食材.[経費区分] AS expensesKubun
,ISNULL([M_棚番].[棚番名称], '') AS tanaban
,企業食材.[商品区分] AS brandKubun
,企業食材.[自社管理項目] AS jishaKanriItem
,企業食材.[ロス管理対象区分] AS lossKanriTargetKubun
,企業食材.[小分け対象ﾌﾗｸﾞ] AS kowakeTargetKubun
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[調理単位CD]) AS cookUnit
,企業食材.[調理倍率] AS cookRate
,企業食材.[廃棄率] AS lossRate
,企業食材.[相場品初期単価] AS soubahinInitialTanka
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[調理単位2CD]) AS cook2_cookUnit
,企業食材.[調理倍率2] AS cook2_cookRate
,企業食材.[廃棄率2] AS cook2_lossRate
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[調理単位3CD]) AS cook3_cookUnit
,企業食材.[調理倍率3] AS cook3_cookRate
,企業食材.[廃棄率3] AS cook3_lossRate
,配送部門.[店舗名称] AS deliveryBumon
,CASE WHEN 企業食材.[本部配送ﾊﾟﾀｰﾝCD] = 0
 THEN '基本配送'
 ELSE ISNULL([M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '(' + CONVERT(VARCHAR, 企業食材.[本部配送ﾊﾟﾀｰﾝCD]) + ')')
 END AS deliveryBumon_deliveryPattern
,'' AS deliveryBumon_deliveryPatternAdditional
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[本部発注単位]) AS deliveryBumon_hacchuUnit
,企業食材.[本部入数] AS deliveryBumon_hacchuIrisu
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[本部在庫単位]) AS deliveryBumon_tankaUnit
,企業食材.[振替単価] AS deliveryBumon_oldFurikaeTanka
,企業食材.[振替単価適用区分] AS deliveryBumon_oldFurikaeTankaKubun
,CASE WHEN 企業食材.[新振替単価開始日] = '9999/99/99' THEN '' ELSE 企業食材.[新振替単価開始日] END AS deliveryBumon_newFurikaeTankaBeginDate
,CASE WHEN 企業食材.[新振替単価開始日] = '9999/99/99' THEN NULL ELSE 企業食材.[新振替単価] END AS deliveryBumon_newFurikaeTanka
,CASE WHEN 企業食材.[新振替単価開始日] = '9999/99/99' THEN NULL ELSE 企業食材.[新振替単価適用区分] END AS deliveryBumon_newFurikaeTankaKubun
,1 AS visible
,業者企業食材.[企業CD]
,業者企業食材.[企業食材CD]
 FROM [M_業者企業食材] AS 業者企業食材 WITH(NOLOCK)
 LEFT JOIN [M_企業食材] AS 企業食材 WITH(NOLOCK)
 ON 企業食材.[企業CD] = 業者企業食材.[企業CD]
 AND 企業食材.[企業食材CD] = 業者企業食材.[企業食材CD]
  LEFT JOIN [M_企業] WITH(NOLOCK)
  ON [M_企業].[企業CD] = 企業食材.[企業CD]
 LEFT JOIN [M_大分類] WITH(NOLOCK)
 ON [M_大分類].[企業CD] = 企業食材.[企業CD]
 AND [M_大分類].[大分類CD] = 企業食材.[大分類CD]
 LEFT JOIN [M_中分類] WITH(NOLOCK)
 ON [M_中分類].[企業CD] = 企業食材.[企業CD]
 AND [M_中分類].[大分類CD] = 企業食材.[大分類CD]
 AND [M_中分類].[中分類CD] = 企業食材.[中分類CD]
 LEFT JOIN [M_棚番] WITH(NOLOCK)
 ON [M_棚番].[企業CD] = 企業食材.[企業CD]
 AND [M_棚番].[棚番CD] = 企業食材.[棚番CD]
 LEFT JOIN [M_店舗]
 AS 配送部門 WITH(NOLOCK)
 ON 配送部門.[企業CD] = 企業食材.[企業CD]
 AND 配送部門.[店舗CD] = 企業食材.[配送部門CD]
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = 企業食材.[企業CD]
 AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 企業食材.[本部配送ﾊﾟﾀｰﾝCD]
 WHERE 業者企業食材.[食材ID] = :shokuzaiId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindStrValue('updateMethod2Name', $controlInfo['updateMethod2Name']);
        //１行の全項目取得
        $kigyoShokuzaiData = $stmt->selectFirstRow();

        //配送部門追加配送パターンの取得処理
        $kigyoShokuzaiData['deliveryBumon_deliveryPatternAdditional'] = $this->selectKigyoShokuzaiData_DeliveryPatternAdditional($kigyoShokuzaiData['企業CD'], $kigyoShokuzaiData['企業食材CD']);

        return $kigyoShokuzaiData;
    }

    /**
     * 企業食材の履歴データリストの取得処理（食材用）。
     *
     * @param string $shokuzaiId         食材ID
     * @param array  $controlInfo        表示制御関連情報
     * @param string $updateDateTimeBase 履歴抽出用の[最終更新日付]の基準日
     * @param string $kigyoCode          企業CD
     * @param string $kigyoShokuzaiCode  企業食材CD
     * @return array                     企業食材の履歴データリスト。履歴データのキーは一部を除き、履歴テーブルの列情報の'key'。
     *                                   'visible' は特殊キーで、管理者の変更を非管理者ユーザに対して表示させないために用いる。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectKigyoShokuzaiHistoryList(string $shokuzaiId, array $controlInfo, string $updateDateTimeBase, string $kigyoCode, string $kigyoShokuzaiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 業者企業食材.[食材ID] AS shokuzaiId
,企業食材.[最終更新日付] AS updateDateTime
,CASE 企業食材.[最終更新利用者区分]
 WHEN 1 THEN '管理者'
 WHEN 2 THEN '仕入先'
 WHEN 3 THEN '企業本部'
 END AS updateUserType
,CASE 企業食材.[最終更新ｽﾃｰﾀｽ]
 WHEN 1 THEN '一次承認'
 WHEN 2 THEN :updateMethod2Name
 WHEN 3 THEN '差し戻し'
 WHEN 4 THEN '却下'
 WHEN 5 THEN 'チェック済み'
 WHEN 10 THEN '画面編集'
 WHEN 11 THEN 'アップロード'
 WHEN 12 THEN 'FTP'
 END AS updateMethod
,企業食材.[最終更新ﾕｰｻﾞID] AS updateUserId
,ISNULL(企業食材.[企業食材CD], 業者企業食材.[企業食材CD]) AS kigyoShokuzaiCode
,ISNULL(企業食材.[企業食材名称], 業者企業食材.[企業食材名称]) AS kigyoShokuzaiName
,ISNULL(企業食材.[企業食材ｶﾅ名称], 業者企業食材.[企業食材ｶﾅ名称]) AS kigyoShokuzaiKana
,企業食材.[半製品区分] AS hanseihinKubun
,ISNULL([M_大分類].[大分類名称], '') AS daibunrui
,ISNULL([M_中分類].[中分類名称], '') AS chubunrui
,企業食材.[仕入区分] AS shiireKubun
,企業食材.[経費区分] AS expensesKubun
,ISNULL([M_棚番].[棚番名称], '') AS tanaban
,企業食材.[商品区分] AS brandKubun
,企業食材.[自社管理項目] AS jishaKanriItem
,企業食材.[ロス管理対象区分] AS lossKanriTargetKubun
,企業食材.[小分け対象ﾌﾗｸﾞ] AS kowakeTargetKubun
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[調理単位CD]) AS cookUnit
,企業食材.[調理倍率] AS cookRate
,企業食材.[廃棄率] AS lossRate
,企業食材.[相場品初期単価] AS soubahinInitialTanka
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[調理単位2CD]) AS cook2_cookUnit
,企業食材.[調理倍率2] AS cook2_cookRate
,企業食材.[廃棄率2] AS cook2_lossRate
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[調理単位3CD]) AS cook3_cookUnit
,企業食材.[調理倍率3] AS cook3_cookRate
,企業食材.[廃棄率3] AS cook3_lossRate
,配送部門.[店舗名称] AS deliveryBumon
,CASE WHEN 企業食材.[本部配送ﾊﾟﾀｰﾝCD] = 0
 THEN '基本配送'
 ELSE ISNULL([M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '(' + CONVERT(VARCHAR, 企業食材.[本部配送ﾊﾟﾀｰﾝCD]) + ')')
 END AS deliveryBumon_deliveryPattern
,企業食材.[追加本部配送パターン] AS deliveryBumon_deliveryPatternAdditional
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[本部発注単位]) AS deliveryBumon_hacchuUnit
,企業食材.[本部入数] AS deliveryBumon_hacchuIrisu
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[本部在庫単位]) AS deliveryBumon_tankaUnit
,企業食材.[振替単価] AS deliveryBumon_oldFurikaeTanka
,企業食材.[振替単価適用区分] AS deliveryBumon_oldFurikaeTankaKubun
,CASE WHEN 企業食材.[新振替単価開始日] = '9999/99/99' THEN '' ELSE 企業食材.[新振替単価開始日] END AS deliveryBumon_newFurikaeTankaBeginDate
,CASE WHEN 企業食材.[新振替単価開始日] = '9999/99/99' THEN NULL ELSE 企業食材.[新振替単価] END AS deliveryBumon_newFurikaeTanka
,CASE WHEN 企業食材.[新振替単価開始日] = '9999/99/99' THEN NULL ELSE 企業食材.[新振替単価適用区分] END AS deliveryBumon_newFurikaeTankaKubun
,CASE WHEN 企業食材.[最終更新利用者区分] = 1 THEN 0 ELSE 1 END AS visible
FROM [M_業者企業食材] AS 業者企業食材 WITH(NOLOCK)
,(SELECT * FROM [M_履歴_企業食材] AS 企業食材 WITH(NOLOCK)
 WHERE 企業食材.[最終更新日付] >= :updateDateTimeBase
 AND 企業食材.企業CD = :kigyoCode
 AND 企業食材.企業食材CD = :kigyoShokuzaiCode
) AS 企業食材
 LEFT JOIN [M_大分類] WITH(NOLOCK)
 ON [M_大分類].[企業CD] = 企業食材.[企業CD]
 AND [M_大分類].[大分類CD] = 企業食材.[大分類CD]
 LEFT JOIN [M_中分類] WITH(NOLOCK)
 ON [M_中分類].[企業CD] = 企業食材.[企業CD]
 AND [M_中分類].[大分類CD] = 企業食材.[大分類CD]
 AND [M_中分類].[中分類CD] = 企業食材.[中分類CD]
 LEFT JOIN [M_棚番] WITH(NOLOCK)
 ON [M_棚番].[企業CD] = 企業食材.[企業CD]
 AND [M_棚番].[棚番CD] = 企業食材.[棚番CD]
 LEFT JOIN [M_店舗]
 AS 配送部門 WITH(NOLOCK)
 ON 配送部門.[企業CD] = 企業食材.[企業CD]
 AND 配送部門.[店舗CD] = 企業食材.[配送部門CD]
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = 企業食材.[企業CD]
 AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 企業食材.[本部配送ﾊﾟﾀｰﾝCD]
 WHERE 業者企業食材.[食材ID] = :shokuzaiId

 ORDER BY
 企業食材.[最終更新日付] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindStrValue('updateDateTimeBase', $updateDateTimeBase);
        $stmt->bindStrValue('updateMethod2Name', $controlInfo['updateMethod2Name']);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 企業食材データ（最新データ）の追加配送パターン（"、"区切り文字列）の取得処理
     *
     * @param string $kigyoCode         企業CD
     * @param string $kigyoShokuzaiCode 企業食材CD
     * @return string 配送部門追加配送パターン（"、"区切り文字列）
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectKigyoShokuzaiData_DeliveryPatternAdditional(string $kigyoCode, string $kigyoShokuzaiCode): string
    {
        //SQL構築（追加配送パターンの取得）
        $sql = <<<SQL
SELECT
 ISNULL([M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '(' + CONVERT(VARCHAR, [M_配送部門追加配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]) + ')') AS 名称
 FROM [M_配送部門追加配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = [M_配送部門追加配送ﾊﾟﾀｰﾝ].[企業CD]
 AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [M_配送部門追加配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 WHERE [M_配送部門追加配送ﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode
 AND [M_配送部門追加配送ﾊﾟﾀｰﾝ].[企業食材CD] = :kigyoShokuzaiCode
 ORDER BY
 [M_配送部門追加配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        //１項目の全行取得
        $list = $stmt->selectFirstCol();
        if ($list) {
            $deliveryPattern = implode('、', $list);
        } else {
            $deliveryPattern = '';
        }
        return $deliveryPattern;
    }


    /**
     * 履歴データリストの取得処理（食材用）。
     *
     * @param string $shokuzaiId         食材ID
     * @param array  $controlInfo        表示制御関連情報
     * @param string $shoninStatus       [M_業者企業食材_承認履歴].[ステータス]
     * @param array  $kigyoShokuzaiData  企業食材データ（最新データ）
     * @param string $kigyoCode          企業CD
     * @param string $kigyoShokuzaiCode  企業食材CD
     * @return array                    履歴データリスト。履歴データのキーは一部を除き、履歴テーブルの列情報の'key'。
     *                                   'visible' は特殊キーで、管理者の変更を非管理者ユーザに対して表示させないために用いる。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコード無し時。
     */
    public function selectShokuzaiHistoryDataList(string $shokuzaiId, array $controlInfo, string $shoninStatus, array $kigyoShokuzaiData, string $kigyoCode, string $kigyoShokuzaiCode): array
    {
        $historyDataList = [];

        if ($shoninStatus === ShoninStatus::FIRST_APPROVED_INSERT ||
            $shoninStatus === ShoninStatus::FIRST_APPROVED_UPDATE ||
            $shoninStatus === ShoninStatus::REMANDED_INSERT ||
            $shoninStatus === ShoninStatus::REMANDED_UPDATE) {
            //★一次承認済のため、TMPテーブルからの取得データが最新
            $shiiresakiShokuzaiData = $this->selectShiiresakiShokuzaiData($shokuzaiId, $controlInfo, true);
            $tanka2Data = $this->selectTankaData($shokuzaiId, 2, true);
            $tanka3Data = $this->selectTankaData($shokuzaiId, 3, true);
        } else {
            //・仕入先食材データ・食材単価設定２価データ・食材単価設定３価データの最新データの取得
            $shiiresakiShokuzaiData = $this->selectShiiresakiShokuzaiData($shokuzaiId, $controlInfo);
            $tanka2Data = $this->selectTankaData($shokuzaiId, 2);
            $tanka3Data = $this->selectTankaData($shokuzaiId, 3);
        }


        //・履歴データの構築（企業食材名称等は企業食材データがあれば上書き）
        $historyData = $shiiresakiShokuzaiData + $tanka2Data + $tanka3Data + $kigyoShokuzaiData;
        if ($kigyoShokuzaiData['kigyoShokuzaiName']) {
            $historyData['kigyoShokuzaiName'] = $kigyoShokuzaiData['kigyoShokuzaiName'];
        }
        if ($kigyoShokuzaiData['kigyoShokuzaiKana']) {
            $historyData['kigyoShokuzaiKana'] = $kigyoShokuzaiData['kigyoShokuzaiKana'];
        }
        if ($kigyoShokuzaiData['hanseihinKubun']) {
            $historyData['kigyoShokuzaiKana'] = $kigyoShokuzaiData['hanseihinKubun'];
        }
        if ($kigyoShokuzaiData['daibunrui']) {
            $historyData['daibunrui'] = $kigyoShokuzaiData['daibunrui'];
        }
        if ($kigyoShokuzaiData['chubunrui']) {
            $historyData['chubunrui'] = $kigyoShokuzaiData['chubunrui'];
        }
        $historyDataList[] = $historyData;

        /* ===========================
         * ここから履歴テーブルのデータ
         */

        //・最終更新日付リストの取得
        $updateDateTimeList = $this->selectUpdateDateTimeList($shokuzaiId);
        if ($updateDateTimeList) {
            $updateDateTimeBase = $this->selectUpdateDateTimeBase($shokuzaiId, $updateDateTimeList);
        } else {
            //履歴データが無かった
            return $historyDataList;
        }

        //・仕入先食材データ・食材単価設定２価データ・食材単価設定３価データ・企業食材データの履歴データの取得
        $shiiresakiShokuzaiHistoryList = $this->selectShiiresakiShokuzaiHistoryList($shokuzaiId, $controlInfo, $updateDateTimeBase);
        $tanka2HistoryList = $this->selectTankaHistoryList($shokuzaiId, 2, $updateDateTimeBase);
        $tanka3HistoryList = $this->selectTankaHistoryList($shokuzaiId, 3, $updateDateTimeBase);
        $kigyoShokuzaiHistoryList = $this->selectKigyoShokuzaiHistoryList($shokuzaiId, $controlInfo, $updateDateTimeBase, $kigyoCode, $kigyoShokuzaiCode);

        //・返却データの構築
        $isAdmin = ($this->getAspitSession()->logonUserType() === UserType::ASPIT);
        foreach ($updateDateTimeList as $updateDateTime) {
            //・仕入先食材データ
            if ($shiiresakiShokuzaiData && $shiiresakiShokuzaiData['updateDateTime'] <= $updateDateTime) {
                //継続
            } else {
                foreach ($shiiresakiShokuzaiHistoryList as $shiiresakiShokuzaiHistory) {
                    $shiiresakiShokuzaiData = $shiiresakiShokuzaiHistory;
                    if ($shiiresakiShokuzaiData['updateDateTime'] <= $updateDateTime) {
                        break;
                    }
                }
            }
            if ($shiiresakiShokuzaiData['updateDateTime'] > $updateDateTime) {
                $shiiresakiShokuzaiData = $this->getDefaultShiiresakiShokuzaiData();
            }
            //・食材単価設定２価データ
            foreach ($tanka2HistoryList as $tanka2History) {
                $tanka2Data = $tanka2History;
                if ($tanka2Data['updateDateTime'] <= $updateDateTime) {
                    break;
                }
            }
            if ($tanka2Data['updateDateTime'] > $updateDateTime || ($tanka2Data['削除トリガ日時'] > '' && $tanka2Data['削除トリガ日時'] < $updateDateTime)) {
                $tanka2Data = $this->getDefaultTankaData(2);
            }
            //・食材単価設定３価データ
            foreach ($tanka3HistoryList as $tanka3History) {
                $tanka3Data = $tanka3History;
                if ($tanka3Data['updateDateTime'] <= $updateDateTime) {
                    break;
                }
            }
            if ($tanka3Data['updateDateTime'] > $updateDateTime || ($tanka3Data['削除トリガ日時'] > '' && $tanka3Data['削除トリガ日時'] < $updateDateTime)) {
                $tanka3Data = $this->getDefaultTankaData(3);
            }
            //・企業食材データ
            if ($kigyoShokuzaiData && $kigyoShokuzaiData['updateDateTime'] <= $updateDateTime) {
                //継続
            } else {
                foreach ($kigyoShokuzaiHistoryList as $kigyoShokuzaiHistory) {
                    $kigyoShokuzaiData = $kigyoShokuzaiHistory;
                    if ($kigyoShokuzaiData['updateDateTime'] <= $updateDateTime) {
                        break;
                    }
                }
            }
            if ($kigyoShokuzaiData['updateDateTime'] > $updateDateTime) {
                $kigyoShokuzaiData = $this->getDefaultKigyoShokuzaiData();
            }
            //履歴データの構築（企業食材名称等は企業食材データがあれば上書き）
            $historyData = $shiiresakiShokuzaiData + $tanka2Data + $tanka3Data + $kigyoShokuzaiData;
            if ($kigyoShokuzaiData['kigyoShokuzaiName']) {
                $historyData['kigyoShokuzaiName'] = $kigyoShokuzaiData['kigyoShokuzaiName'];
            }
            if ($kigyoShokuzaiData['kigyoShokuzaiKana']) {
                $historyData['kigyoShokuzaiKana'] = $kigyoShokuzaiData['kigyoShokuzaiKana'];
            }
            if ($kigyoShokuzaiData['hanseihinKubun']) {
                $historyData['hanseihinKubun'] = $kigyoShokuzaiData['hanseihinKubun'];
            }
            if ($kigyoShokuzaiData['daibunrui']) {
                $historyData['daibunrui'] = $kigyoShokuzaiData['daibunrui'];
            }
            if ($kigyoShokuzaiData['chubunrui']) {
                $historyData['chubunrui'] = $kigyoShokuzaiData['chubunrui'];
            }
            if ($shiiresakiShokuzaiData['updateDateTime'] !== $updateDateTime) {
                if ($kigyoShokuzaiData['updateDateTime'] === $updateDateTime) {
                    //企業食材だけ更新はあり得る
                    $historyData['updateDateTime'] = $kigyoShokuzaiData['updateDateTime'];
                    $historyData['updateUserType'] = $kigyoShokuzaiData['updateUserType'];
                    $historyData['updateMethod'] = $kigyoShokuzaiData['updateMethod'];
                    $historyData['updateUserId'] = $kigyoShokuzaiData['updateUserId'];
                }
            }
            if ($isAdmin) {
                //管理者は全履歴を表示
                $historyData['visible'] = 1;
            }

            $historyDataList[] = $historyData;
        }

        //最大100件だけ返却
        return array_slice($historyDataList, 0, 100, true);
    }

    /**
     * 最終更新日付リストの取得処理（食材用）。
     *
     * @param string $shokuzaiId 食材ID
     * @return array 最終更新日付リスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectUpdateDateTimeList(string $shokuzaiId)
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [最終更新日付]
 FROM (
SELECT
 [最終更新日付]
 FROM [M_履歴_業者企業食材] WITH(NOLOCK)
 WHERE [食材ID] = :shokuzaiId_1
 AND [最終更新日付] > ''
 UNION
SELECT
 [最終更新日付]
 FROM [M_履歴_企業食材] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM [M_業者企業食材] WITH(NOLOCK)
 WHERE [食材ID] = :shokuzaiId_2
 AND [M_履歴_企業食材].[企業CD] = [M_業者企業食材].[企業CD]
 AND [M_履歴_企業食材].[企業食材CD] = [M_業者企業食材].[企業食材CD]
)
 AND [最終更新日付] > ''
) AS TMP
 ORDER BY
 [最終更新日付] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId_1', $shokuzaiId);
        $stmt->bindIntValue('shokuzaiId_2', $shokuzaiId);
        //１項目の全行取得
        return $stmt->selectFirstCol();
    }

    /**
     * 履歴抽出用の[最終更新日付]の基準日取得処理。
     *
     * @param string $shokuzaiId         食材ID
     * @param array  $updateDateTimeList 最終更新日付リスト
     * @return string 履歴抽出用の[最終更新日付]の基準日
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectUpdateDateTimeBase(string $shokuzaiId, array $updateDateTimeList): string
    {
        //・最古の$updateDateTimeListが基本
        $updateDateTimeBase = $updateDateTimeList[count($updateDateTimeList) - 1];

        //★パターンとして考えられるのは以下の例の通り
        //（１）最古の[最終更新日付]に企業食材履歴も仕入先食材履歴もある
        //（２）最古の[最終更新日付]は企業食材履歴で、より古い仕入先食材履歴がない
        //（３）最古の[最終更新日付]は企業食材履歴で、より古い仕入先食材履歴がある
        //（４）最古の[最終更新日付]は仕入先食材履歴で、より古い企業食材履歴がない
        //（５）最古の[最終更新日付]は仕入先食材履歴で、より古い企業食材履歴がある
        //
        //＝＞上記のうち、（１）・（２）・（４）は$updateDateTimeBaseのままで良い
        //＝＞上記のうち、（３）は$updateDateTimeBaseより一つ古い仕入先食材履歴の[最終更新日付]が欲しい
        //＝＞上記のうち、（５）は$updateDateTimeBaseより一つ古い企業食材履歴の[最終更新日付]が欲しい
        //
        //つまり、$updateDateTimeBase以前直近の[最終更新日付]を取得すればよい

        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
 [最終更新日付]
 FROM (
SELECT
 [最終更新日付]
 FROM [M_履歴_業者企業食材] WITH(NOLOCK)
 WHERE [食材ID] = :shokuzaiId_1
 AND [最終更新日付] > ''
 AND [最終更新日付] <= :updateDateTimeBase_1
 UNION
SELECT
 [最終更新日付]
 FROM [M_履歴_企業食材] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM [M_業者企業食材] WITH(NOLOCK)
 WHERE [食材ID] = :shokuzaiId_2
 AND [M_履歴_企業食材].[企業CD] = [M_業者企業食材].[企業CD]
 AND [M_履歴_企業食材].[企業食材CD] = [M_業者企業食材].[企業食材CD]
)
 AND [最終更新日付] > ''
 AND [最終更新日付] <= :updateDateTimeBase_2
) AS TMP
 ORDER BY
 [最終更新日付] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId_1', $shokuzaiId);
        $stmt->bindStrValue('updateDateTimeBase_1', $updateDateTimeBase);
        $stmt->bindIntValue('shokuzaiId_2', $shokuzaiId);
        $stmt->bindStrValue('updateDateTimeBase_2', $updateDateTimeBase);
        try {
            //単一項目取得
            $updateDateTimeBase = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //$updateDateTimeBaseをそのまま使う
        }
        return $updateDateTimeBase;
    }

    /**
     * 仕入先食材データ（最新データ）の取得処理（食材用）。
     *
     * @param string $shokuzaiId  食材ID
     * @param array  $controlInfo 表示制御関連情報
     * @param bool   $useTmpTable 一時テーブル使用時はtrue
     * @return array              仕入先食材データ。データのキーは一部を除き、履歴テーブルの列情報の'key'。
     *                            'visible' は特殊キーで、管理者の変更を非管理者ユーザに対して表示させないために用いる。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコード無し時。
     */
    private function selectShiiresakiShokuzaiData(string $shokuzaiId, array $controlInfo, bool $useTmpTable = false): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 業者企業食材.[食材ID] AS shokuzaiId
,業者企業食材.[最終更新日付] AS updateDateTime
,CASE 業者企業食材.[最終更新利用者区分]
 WHEN 1 THEN '管理者'
 WHEN 2 THEN '仕入先'
 WHEN 3 THEN '企業本部'
 END AS updateUserType
,CASE 業者企業食材.[最終更新ｽﾃｰﾀｽ]
 WHEN 1 THEN '一次承認'
 WHEN 2 THEN :updateMethod2Name
 WHEN 3 THEN '差し戻し'
 WHEN 4 THEN '却下'
 WHEN 5 THEN 'チェック済み'
 WHEN 10 THEN '画面編集'
 WHEN 11 THEN 'アップロード'
 WHEN 12 THEN 'FTP'
 END AS updateMethod
,業者企業食材.[最終更新ﾕｰｻﾞID] AS updateUserId
,業者企業食材.[企業食材CD] AS kigyoShokuzaiCode
,業者企業食材.[企業食材名称] AS kigyoShokuzaiName
,業者企業食材.[企業食材ｶﾅ名称] AS kigyoShokuzaiKana
,0 AS hanseihinKubun
,ISNULL([M_大分類].[大分類名称], '') AS daibunrui
,ISNULL([M_中分類].[中分類名称], '') AS chubunrui
,CASE WHEN 業者企業食材.[取扱開始日] = '0000/00/00' THEN '' ELSE 業者企業食材.[取扱開始日] END AS useDateFrom_Kigyo
,CASE WHEN 業者企業食材.[業者取扱開始日] = '0000/00/00' THEN '' ELSE 業者企業食材.[業者取扱開始日] END AS useDateFrom_Shiire
,CASE WHEN 業者企業食材.[取扱終了日] = '9999/99/99' THEN '' ELSE 業者企業食材.[取扱終了日] END AS useDateTo_Kigyo
,CASE WHEN 業者企業食材.[業者取扱終了日] = '9999/99/99' THEN '' ELSE 業者企業食材.[業者取扱終了日] END AS useDateTo_Shiire
,業者企業食材.[商品情報管理区分] AS shohinInfoKanriKubun
,[M_企業仕入先].[仕入先略称] AS shiiresakiName
,業者企業食材.[業者食材CD] AS shiiresakiShokuzaiCode
,業者企業食材.[業者食材名称] AS shiiresakiShokuzaiName
,業者企業食材.[業者食材ｶﾅ名称] AS shiiresakiShokuzaiKana
,業者企業食材.[規格] AS kikaku
,業者企業食材.[規格ｶﾅ名称] AS kikakuKana
,CASE WHEN 業者企業食材.[配送ﾊﾟﾀｰﾝCD] = 0
 THEN '基本配送'
 ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '(' + CONVERT(VARCHAR, 業者企業食材.[配送ﾊﾟﾀｰﾝCD]) + ')')
 END AS deliveryPattern
,'' AS deliveryPatternAdditional
,業者企業食材.[温度帯] AS temperatureZone
,[M_食材承認ルート].[食材承認ﾙｰﾄ名] AS shoninRoute
,業者企業食材.[本部旧売価] AS tanka1_oldHonbuTanka_Kigyo
,業者企業食材.[業者本部旧売価] AS tanka1_oldHonbuTanka_Shiire
,業者企業食材.[店舗旧売価] AS tanka1_oldTenpoTanka_Kigyo
,業者企業食材.[業者店舗旧売価] AS tanka1_oldTenpoTanka_Shiire
,業者企業食材.[店舗旧単価適用区分] AS tanka1_oldTenpoTankaKubun_Kigyo
,業者企業食材.[業者店舗旧単価適用区分] AS tanka1_oldTenpoTankaKubun_Shiire
,CASE WHEN 業者企業食材.[新単価開始日] = '9999/99/99' THEN '' ELSE 業者企業食材.[新単価開始日] END AS tanka1_newTankaBeginDate_Kigyo
,CASE WHEN 業者企業食材.[業者新単価開始日] = '9999/99/99' THEN '' ELSE 業者企業食材.[業者新単価開始日] END AS tanka1_newTankaBeginDate_Shiire
,CASE WHEN 業者企業食材.[新単価開始日] = '9999/99/99' THEN NULL ELSE 業者企業食材.[本部新売価] END AS tanka1_newHonbuTanka_Kigyo
,CASE WHEN 業者企業食材.[業者新単価開始日] = '9999/99/99' THEN NULL ELSE 業者企業食材.[業者本部新売価] END AS tanka1_newHonbuTanka_Shiire
,CASE WHEN 業者企業食材.[新単価開始日] = '9999/99/99' THEN NULL ELSE 業者企業食材.[店舗新売価] END AS tanka1_newTenpoTanka_Kigyo
,CASE WHEN 業者企業食材.[業者新単価開始日] = '9999/99/99' THEN NULL ELSE 業者企業食材.[業者店舗新売価] END AS tanka1_newTenpoTanka_Shiire
,CASE WHEN 業者企業食材.[新単価開始日] = '9999/99/99' THEN NULL ELSE 業者企業食材.[店舗新単価適用区分] END AS tanka1_newTenpoTankaKubun_Kigyo
,CASE WHEN 業者企業食材.[業者新単価開始日] = '9999/99/99' THEN NULL ELSE 業者企業食材.[業者店舗新単価適用区分] END AS tanka1_newTenpoTankaKubun_Shiire
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 業者企業食材.[発注単位]) AS tanka1_hacchuUnit_Kigyo
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 業者企業食材.[業者発注単位]) AS tanka1_hacchuUnit_Shiire
,業者企業食材.[発注入数] AS tanka1_hacchuIrisu_Kigyo
,業者企業食材.[業者発注入数] AS tanka1_hacchuIrisu_Shiire
,業者企業食材.[備考] AS tanka1_biko_Kigyo
,業者企業食材.[業者備考] AS tanka1_biko_Shiire
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 業者企業食材.[単価単位]) AS tanka1_tankaUnit_Kigyo
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 業者企業食材.[業者単価単位]) AS tanka1_tankaUnit_Shiire
,業者企業食材.[小数発注] AS tanka1_decimalHacchu_Kigyo
,業者企業食材.[業者小数発注] AS tanka1_decimalHacchu_Shiire
,業者企業食材.[消費税率区分] AS tanka1_taxRateKubun
,業者企業食材.[消費税区分] AS tanka1_oldTaxKubun_Kigyo
,業者企業食材.[業者消費税区分] AS tanka1_oldTaxKubun_Shiire
,CASE WHEN 業者企業食材.[新消費税区分開始日] < '9999/99/99' THEN 業者企業食材.[新消費税区分開始日] ELSE '' END AS tanka1_newTaxKubunBeginDate_Kigyo
,CASE WHEN 業者企業食材.[業者新消費税区分開始日] < '9999/99/99' THEN 業者企業食材.[業者新消費税区分開始日] ELSE '' END AS tanka1_newTaxKubunBeginDate_Shiire
,CASE WHEN (CASE WHEN 業者企業食材.[新消費税区分開始日] > '' THEN 業者企業食材.[新消費税区分開始日] ELSE '9999/99/99' END) < '9999/99/99' THEN 業者企業食材.[新消費税区分] ELSE NULL END AS tanka1_newTaxKubun_Kigyo
,CASE WHEN (CASE WHEN 業者企業食材.[業者新消費税区分開始日] > '' THEN 業者企業食材.[業者新消費税区分開始日] ELSE '9999/99/99' END) < '9999/99/99' THEN 業者企業食材.[業者新消費税区分] ELSE NULL END AS tanka1_newTaxKubun_Shiire
,業者企業食材.[発注区分] AS tanka1_hacchuKubun_Kigyo
,業者企業食材.[業者発注区分] AS tanka1_hacchuKubun_Shiire
,業者企業食材.[物流区分] AS tanka1_butsuryuKubun_Kigyo
,業者企業食材.[業者物流区分] AS tanka1_butsuryuKubun_Shiire
,業者企業食材.[諸口区分] AS tanka1_shokuchiKubun
,業者企業食材.[相場品区分] AS tanka1_soubahinKubun_Kigyo
,業者企業食材.[業者相場品区分] AS tanka1_soubahinKubun_Shiire
,業者企業食材.[不定貫対象区分] AS tanka1_futeikanTargetKubun
,業者企業食材.[伝票明細入力対象区分] AS tanka1_denpyoInputTarget
,添付ファイル１.[表示ファイル名] AS tanka1_file1
,添付ファイル２.[表示ファイル名] AS tanka1_file2
,添付ファイル３.[表示ファイル名] AS tanka1_file3
,1 AS visible
 FROM [M_業者企業食材] AS 業者企業食材 WITH(NOLOCK)
 LEFT JOIN [M_大分類] WITH(NOLOCK)
 ON [M_大分類].[企業CD] = 業者企業食材.[企業CD]
 AND [M_大分類].[大分類CD] = 業者企業食材.[大分類CD]
 LEFT JOIN [M_中分類] WITH(NOLOCK)
 ON [M_中分類].[企業CD] = 業者企業食材.[企業CD]
 AND [M_中分類].[大分類CD] = 業者企業食材.[大分類CD]
 AND [M_中分類].[中分類CD] = 業者企業食材.[中分類CD]
 LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
 ON [M_企業仕入先].[企業CD] = 業者企業食材.[企業CD]
 AND [M_企業仕入先].[仕入先CD] = 業者企業食材.[業者CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = 業者企業食材.[企業CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = 業者企業食材.[業者CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 業者企業食材.[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_食材承認ルート] WITH(NOLOCK)
 ON [M_食材承認ルート].[企業CD] = 業者企業食材.[企業CD]
 AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = 業者企業食材.[食材承認ﾙｰﾄCD]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
 AS 添付ファイル１ WITH(NOLOCK)
 ON 添付ファイル１.[添付ファイルID] = 業者企業食材.[添付ﾌｧｲﾙID1]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
 AS 添付ファイル２ WITH(NOLOCK)
 ON 添付ファイル２.[添付ファイルID] = 業者企業食材.[添付ﾌｧｲﾙID2]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
 AS 添付ファイル３ WITH(NOLOCK)
 ON 添付ファイル３.[添付ファイルID] = 業者企業食材.[添付ﾌｧｲﾙID3]
 WHERE 業者企業食材.[食材ID] = :shokuzaiId
SQL;
        if ($useTmpTable) {
            $sql = str_replace('[M_業者企業食材]', '[TMP_M_業者企業食材_1次承認]', $sql);
        }
        //・店舗単価のSQL置き換え
        $sql = self::sqlTenpoTanka_replace('業者企業食材.[本部旧売価]', '業者企業食材.[店舗旧売価]', '業者企業食材.[店舗旧単価適用区分]', $sql);
        $sql = self::sqlTenpoTanka_replace('業者企業食材.[業者本部旧売価]', '業者企業食材.[業者店舗旧売価]', '業者企業食材.[業者店舗旧単価適用区分]', $sql);
        $sql = self::sqlTenpoTanka_replace('業者企業食材.[本部新売価]', '業者企業食材.[店舗新売価]', '業者企業食材.[店舗新単価適用区分]', $sql);
        $sql = self::sqlTenpoTanka_replace('業者企業食材.[業者本部新売価]', '業者企業食材.[業者店舗新売価]', '業者企業食材.[業者店舗新単価適用区分]', $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindStrValue('updateMethod2Name', $controlInfo['updateMethod2Name']);
        //１行の全項目取得
        $gyoshaKigyoShokuzaiData = $stmt->selectFirstRow();

        //仕入先追加配送パターンの取得処理
        $gyoshaKigyoShokuzaiData['deliveryPatternAdditional'] = $this->selectShiiresakiShokuzaiData_DeliveryPatternAdditional($shokuzaiId);

        return $gyoshaKigyoShokuzaiData;
    }

    /**
     * 仕入先食材の履歴データリストの取得処理（食材用）。
     *
     * @param string $shokuzaiId         食材ID
     * @param array  $controlInfo        表示制御関連情報
     * @param string $updateDateTimeBase 履歴抽出用の[最終更新日付]の基準日
     * @return array                     仕入先食材の履歴データリスト。履歴データのキーは一部を除き、履歴テーブルの列情報の'key'。
     *                                   'visible' は特殊キーで、管理者の変更を非管理者ユーザに対して表示させないために用いる。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectShiiresakiShokuzaiHistoryList(string $shokuzaiId, array $controlInfo, string $updateDateTimeBase)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 業者企業食材.[食材ID] AS shokuzaiId
,業者企業食材.[最終更新日付] AS updateDateTime
,CASE 業者企業食材.[最終更新利用者区分]
 WHEN 1 THEN '管理者'
 WHEN 2 THEN '仕入先'
 WHEN 3 THEN '企業本部'
 END AS updateUserType
,CASE 業者企業食材.[最終更新ｽﾃｰﾀｽ]
 WHEN 1 THEN '一次承認'
 WHEN 2 THEN :updateMethod2Name
 WHEN 3 THEN '差し戻し'
 WHEN 4 THEN '却下'
 WHEN 5 THEN 'チェック済み'
 WHEN 10 THEN '画面編集'
 WHEN 11 THEN 'アップロード'
 WHEN 12 THEN 'FTP'
 END AS updateMethod
,業者企業食材.[最終更新ﾕｰｻﾞID] AS updateUserId
,業者企業食材.[企業食材CD] AS kigyoShokuzaiCode
,業者企業食材.[企業食材名称] AS kigyoShokuzaiName
,業者企業食材.[企業食材ｶﾅ名称] AS kigyoShokuzaiKana
,0 AS hanseihinKubun
,ISNULL([M_大分類].[大分類名称], '') AS daibunrui
,ISNULL([M_中分類].[中分類名称], '') AS chubunrui
,CASE WHEN 業者企業食材.[取扱開始日] = '0000/00/00' THEN '' ELSE 業者企業食材.[取扱開始日] END AS useDateFrom_Kigyo
,CASE WHEN 業者企業食材.[業者取扱開始日] = '0000/00/00' THEN '' ELSE 業者企業食材.[業者取扱開始日] END AS useDateFrom_Shiire
,CASE WHEN 業者企業食材.[取扱終了日] = '9999/99/99' THEN '' ELSE 業者企業食材.[取扱終了日] END AS useDateTo_Kigyo
,CASE WHEN 業者企業食材.[業者取扱終了日] = '9999/99/99' THEN '' ELSE 業者企業食材.[業者取扱終了日] END AS useDateTo_Shiire
,業者企業食材.[商品情報管理区分] AS shohinInfoKanriKubun
,[M_企業仕入先].[仕入先略称] AS shiiresakiName
,業者企業食材.[業者食材CD] AS shiiresakiShokuzaiCode
,業者企業食材.[業者食材名称] AS shiiresakiShokuzaiName
,業者企業食材.[業者食材ｶﾅ名称] AS shiiresakiShokuzaiKana
,業者企業食材.[規格] AS kikaku
,業者企業食材.[規格ｶﾅ名称] AS kikakuKana
,CASE WHEN 業者企業食材.[配送ﾊﾟﾀｰﾝCD] = 0
 THEN '基本配送'
 ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '(' + CONVERT(VARCHAR, 業者企業食材.[配送ﾊﾟﾀｰﾝCD]) + ')')
 END AS deliveryPattern
,業者企業食材.[追加配送パターン] AS deliveryPatternAdditional
,業者企業食材.[温度帯] AS temperatureZone
,[M_食材承認ルート].[食材承認ﾙｰﾄ名] AS shoninRoute
,業者企業食材.[本部旧売価] AS tanka1_oldHonbuTanka_Kigyo
,業者企業食材.[業者本部旧売価] AS tanka1_oldHonbuTanka_Shiire
,業者企業食材.[店舗旧売価] AS tanka1_oldTenpoTanka_Kigyo
,業者企業食材.[業者店舗旧売価] AS tanka1_oldTenpoTanka_Shiire
,業者企業食材.[店舗旧単価適用区分] AS tanka1_oldTenpoTankaKubun_Kigyo
,業者企業食材.[業者店舗旧単価適用区分] AS tanka1_oldTenpoTankaKubun_Shiire
,CASE WHEN 業者企業食材.[新単価開始日] = '9999/99/99' THEN '' ELSE 業者企業食材.[新単価開始日] END AS tanka1_newTankaBeginDate_Kigyo
,CASE WHEN 業者企業食材.[業者新単価開始日] = '9999/99/99' THEN '' ELSE 業者企業食材.[業者新単価開始日] END AS tanka1_newTankaBeginDate_Shiire
,CASE WHEN 業者企業食材.[新単価開始日] = '9999/99/99' THEN NULL ELSE 業者企業食材.[本部新売価] END AS tanka1_newHonbuTanka_Kigyo
,CASE WHEN 業者企業食材.[業者新単価開始日] = '9999/99/99' THEN NULL ELSE 業者企業食材.[業者本部新売価] END AS tanka1_newHonbuTanka_Shiire
,CASE WHEN 業者企業食材.[新単価開始日] = '9999/99/99' THEN NULL ELSE 業者企業食材.[店舗新売価] END AS tanka1_newTenpoTanka_Kigyo
,CASE WHEN 業者企業食材.[業者新単価開始日] = '9999/99/99' THEN NULL ELSE 業者企業食材.[業者店舗新売価] END AS tanka1_newTenpoTanka_Shiire
,CASE WHEN 業者企業食材.[新単価開始日] = '9999/99/99' THEN NULL ELSE 業者企業食材.[店舗新単価適用区分] END AS tanka1_newTenpoTankaKubun_Kigyo
,CASE WHEN 業者企業食材.[業者新単価開始日] = '9999/99/99' THEN NULL ELSE 業者企業食材.[業者店舗新単価適用区分] END AS tanka1_newTenpoTankaKubun_Shiire
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 業者企業食材.[発注単位]) AS tanka1_hacchuUnit_Kigyo
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 業者企業食材.[業者発注単位]) AS tanka1_hacchuUnit_Shiire
,業者企業食材.[発注入数] AS tanka1_hacchuIrisu_Kigyo
,業者企業食材.[業者発注入数] AS tanka1_hacchuIrisu_Shiire
,業者企業食材.[備考] AS tanka1_biko_Kigyo
,業者企業食材.[業者備考] AS tanka1_biko_Shiire
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 業者企業食材.[単価単位]) AS tanka1_tankaUnit_Kigyo
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 業者企業食材.[業者単価単位]) AS tanka1_tankaUnit_Shiire
,業者企業食材.[小数発注] AS tanka1_decimalHacchu_Kigyo
,業者企業食材.[業者小数発注] AS tanka1_decimalHacchu_Shiire
,業者企業食材.[消費税率区分] AS tanka1_taxRateKubun
,業者企業食材.[消費税区分] AS tanka1_oldTaxKubun_Kigyo
,業者企業食材.[業者消費税区分] AS tanka1_oldTaxKubun_Shiire
,CASE WHEN 業者企業食材.[新消費税区分開始日] < '9999/99/99' THEN 業者企業食材.[新消費税区分開始日] ELSE '' END AS tanka1_newTaxKubunBeginDate_Kigyo
,CASE WHEN 業者企業食材.[業者新消費税区分開始日] < '9999/99/99' THEN 業者企業食材.[業者新消費税区分開始日] ELSE '' END AS tanka1_newTaxKubunBeginDate_Shiire
,CASE WHEN (CASE WHEN 業者企業食材.[新消費税区分開始日] > '' THEN 業者企業食材.[新消費税区分開始日] ELSE '9999/99/99' END) < '9999/99/99' THEN 業者企業食材.[新消費税区分] ELSE NULL END AS tanka1_newTaxKubun_Kigyo
,CASE WHEN (CASE WHEN 業者企業食材.[業者新消費税区分開始日] > '' THEN 業者企業食材.[業者新消費税区分開始日] ELSE '9999/99/99' END) < '9999/99/99' THEN 業者企業食材.[業者新消費税区分] ELSE NULL END AS tanka1_newTaxKubun_Shiire
,業者企業食材.[発注区分] AS tanka1_hacchuKubun_Kigyo
,業者企業食材.[業者発注区分] AS tanka1_hacchuKubun_Shiire
,業者企業食材.[物流区分] AS tanka1_butsuryuKubun_Kigyo
,業者企業食材.[業者物流区分] AS tanka1_butsuryuKubun_Shiire
,業者企業食材.[諸口区分] AS tanka1_shokuchiKubun
,業者企業食材.[相場品区分] AS tanka1_soubahinKubun_Kigyo
,業者企業食材.[業者相場品区分] AS tanka1_soubahinKubun_Shiire
,業者企業食材.[不定貫対象区分] AS tanka1_futeikanTargetKubun
,業者企業食材.[伝票明細入力対象区分] AS tanka1_denpyoInputTarget
,添付ファイル１.[表示ファイル名] AS tanka1_file1
,添付ファイル２.[表示ファイル名] AS tanka1_file2
,添付ファイル３.[表示ファイル名] AS tanka1_file3
,CASE WHEN 業者企業食材.[最終更新利用者区分] = 1 THEN 0 ELSE 1 END AS visible
 FROM [M_履歴_業者企業食材] AS 業者企業食材 WITH(NOLOCK)
 LEFT JOIN [M_大分類] WITH(NOLOCK)
 ON [M_大分類].[企業CD] = 業者企業食材.[企業CD]
 AND [M_大分類].[大分類CD] = 業者企業食材.[大分類CD]
 LEFT JOIN [M_中分類] WITH(NOLOCK)
 ON [M_中分類].[企業CD] = 業者企業食材.[企業CD]
 AND [M_中分類].[大分類CD] = 業者企業食材.[大分類CD]
 AND [M_中分類].[中分類CD] = 業者企業食材.[中分類CD]
 LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
 ON [M_企業仕入先].[企業CD] = 業者企業食材.[企業CD]
 AND [M_企業仕入先].[仕入先CD] = 業者企業食材.[業者CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = 業者企業食材.[企業CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = 業者企業食材.[業者CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 業者企業食材.[配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_食材承認ルート] WITH(NOLOCK)
 ON [M_食材承認ルート].[企業CD] = 業者企業食材.[企業CD]
 AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = 業者企業食材.[食材承認ﾙｰﾄCD]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
 AS 添付ファイル１ WITH(NOLOCK)
 ON 添付ファイル１.[添付ファイルID] = 業者企業食材.[添付ﾌｧｲﾙID1]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
 AS 添付ファイル２ WITH(NOLOCK)
 ON 添付ファイル２.[添付ファイルID] = 業者企業食材.[添付ﾌｧｲﾙID2]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
 AS 添付ファイル３ WITH(NOLOCK)
 ON 添付ファイル３.[添付ファイルID] = 業者企業食材.[添付ﾌｧｲﾙID3]
 WHERE 業者企業食材.[食材ID] = :shokuzaiId
 AND 業者企業食材.[最終更新日付] >= :updateDateTimeBase
 ORDER BY
 業者企業食材.[最終更新日付] DESC
SQL;
        //・店舗単価のSQL置き換え
        $sql = self::sqlTenpoTanka_replace('業者企業食材.[本部旧売価]', '業者企業食材.[店舗旧売価]', '業者企業食材.[店舗旧単価適用区分]', $sql);
        $sql = self::sqlTenpoTanka_replace('業者企業食材.[業者本部旧売価]', '業者企業食材.[業者店舗旧売価]', '業者企業食材.[業者店舗旧単価適用区分]', $sql);
        $sql = self::sqlTenpoTanka_replace('業者企業食材.[本部新売価]', '業者企業食材.[店舗新売価]', '業者企業食材.[店舗新単価適用区分]', $sql);
        $sql = self::sqlTenpoTanka_replace('業者企業食材.[業者本部新売価]', '業者企業食材.[業者店舗新売価]', '業者企業食材.[業者店舗新単価適用区分]', $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindStrValue('updateDateTimeBase', $updateDateTimeBase);
        $stmt->bindStrValue('updateMethod2Name', $controlInfo['updateMethod2Name']);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 仕入先食材データ（最新データ）の追加配送パターン（"、"区切り文字列）の取得処理
     *
     * @param string $shokuzaiId 食材ID
     * @return string 仕入先追加配送パターン（"、"区切り文字列）
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectShiiresakiShokuzaiData_DeliveryPatternAdditional(string $shokuzaiId): string
    {
        //SQL構築（追加配送パターンの取得）
        $sql = <<<SQL
SELECT
 ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '(' + CONVERT(VARCHAR, [M_仕入先追加配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]) + ')') AS 名称
 FROM [M_仕入先追加配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = [M_仕入先追加配送ﾊﾟﾀｰﾝ].[企業CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = [M_仕入先追加配送ﾊﾟﾀｰﾝ].[仕入先CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先追加配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
 WHERE [M_仕入先追加配送ﾊﾟﾀｰﾝ].[食材ID] = :shokuzaiId
 ORDER BY
 [M_仕入先追加配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        //１項目の全行取得
        $list = $stmt->selectFirstCol();
        if ($list) {
            $deliveryPattern = implode('、', $list);
        } else {
            $deliveryPattern = '';
        }
        return $deliveryPattern;
    }

    /**
     * 食材単価設定２価or３価データ（最新データ）の取得処理（食材用）。
     *
     * @param string $shokuzaiId  食材ID
     * @param int    $branch      枝番（2 or 3）
     * @param bool   $useTmpTable 一時テーブル使用時はtrue
     * @return array              食材単価設定データ。データのキーは一部を除き、履歴テーブルの列情報の'key'。
     *                            'visible' は特殊キーで、管理者の変更を非管理者ユーザに対して表示させないために用いる。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectTankaData(string $shokuzaiId, int $branch, bool $useTmpTable = false): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 単価設定.[食材ID] AS shokuzaiId
,単価設定.[最終更新日付] AS updateDateTime
,単価設定.[本部旧売価] AS tanka_oldHonbuTanka_Kigyo
,単価設定.[業者本部旧売価] AS tanka_oldHonbuTanka_Shiire
,単価設定.[店舗旧売価] AS tanka_oldTenpoTanka_Kigyo
,単価設定.[業者店舗旧売価] AS tanka_oldTenpoTanka_Shiire
,単価設定.[店舗旧単価適用区分] AS tanka_oldTenpoTankaKubun_Kigyo
,単価設定.[業者店舗旧単価適用区分] AS tanka_oldTenpoTankaKubun_Shiire
,CASE WHEN 単価設定.[新単価開始日] = '9999/99/99' THEN '' ELSE 単価設定.[新単価開始日] END AS tanka_newTankaBeginDate_Kigyo
,CASE WHEN 単価設定.[業者新単価開始日] = '9999/99/99' THEN '' ELSE 単価設定.[業者新単価開始日] END AS tanka_newTankaBeginDate_Shiire
,CASE WHEN 単価設定.[新単価開始日] = '9999/99/99' THEN NULL ELSE 単価設定.[本部新売価] END AS tanka_newHonbuTanka_Kigyo
,CASE WHEN 単価設定.[業者新単価開始日] = '9999/99/99' THEN NULL ELSE 単価設定.[業者本部新売価] END AS tanka_newHonbuTanka_Shiire
,CASE WHEN 単価設定.[新単価開始日] = '9999/99/99' THEN NULL ELSE 単価設定.[店舗新売価] END AS tanka_newTenpoTanka_Kigyo
,CASE WHEN 単価設定.[業者新単価開始日] = '9999/99/99' THEN NULL ELSE 単価設定.[業者店舗新売価] END AS tanka_newTenpoTanka_Shiire
,CASE WHEN 単価設定.[新単価開始日] = '9999/99/99' THEN NULL ELSE 単価設定.[店舗新単価適用区分] END AS tanka_newTenpoTankaKubun_Kigyo
,CASE WHEN 単価設定.[業者新単価開始日] = '9999/99/99' THEN NULL ELSE 単価設定.[業者店舗新単価適用区分] END AS tanka_newTenpoTankaKubun_Shiire
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 単価設定.[発注単位]) AS tanka_hacchuUnit_Kigyo
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 単価設定.[業者発注単位]) AS tanka_hacchuUnit_Shiire
,単価設定.[発注入数] AS tanka_hacchuIrisu_Kigyo
,単価設定.[業者発注入数] AS tanka_hacchuIrisu_Shiire
,単価設定.[備考] AS tanka_biko_Kigyo
,単価設定.[業者備考] AS tanka_biko_Shiire
 FROM [M_業者企業食材_単価] AS 単価設定 WITH(NOLOCK)
 WHERE 単価設定.[食材ID] = :shokuzaiId
 AND 単価設定.[食材ID枝番] = :branch
SQL;
        $sql = str_replace('tanka_', "tanka{$branch}_", $sql);
        if ($useTmpTable) {
            $sql = str_replace('[M_業者企業食材_単価]', '[TMP_M_業者企業食材_単価_1次承認]', $sql);
        }
        //・店舗単価のSQL置き換え
        $sql = self::sqlTenpoTanka_replace('単価設定.[本部旧売価]', '単価設定.[店舗旧売価]', '単価設定.[店舗旧単価適用区分]', $sql);
        $sql = self::sqlTenpoTanka_replace('単価設定.[業者本部旧売価]', '単価設定.[業者店舗旧売価]', '単価設定.[業者店舗旧単価適用区分]', $sql);
        $sql = self::sqlTenpoTanka_replace('単価設定.[本部新売価]', '単価設定.[店舗新売価]', '単価設定.[店舗新単価適用区分]', $sql);
        $sql = self::sqlTenpoTanka_replace('単価設定.[業者本部新売価]', '単価設定.[業者店舗新売価]', '単価設定.[業者店舗新単価適用区分]', $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('branch', $branch);
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return $this->getDefaultTankaData($branch);
        }
    }

    /**
     * 食材単価設定２価or３価の履歴データリストの取得処理（食材用）。
     *
     * @param string $shokuzaiId         食材ID
     * @param int    $branch             枝番（2 or 3）
     * @param string $updateDateTimeBase 履歴抽出用の[最終更新日付]の基準日
     * @return array             食材単価設定の履歴データリスト。履歴データのキーは一部を除き、履歴テーブルの列情報の'key'。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectTankaHistoryList(string $shokuzaiId, int $branch, string $updateDateTimeBase)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 単価設定.[食材ID] AS shokuzaiId
,単価設定.[最終更新日付] AS updateDateTime
,単価設定.[本部旧売価] AS tanka_oldHonbuTanka_Kigyo
,単価設定.[業者本部旧売価] AS tanka_oldHonbuTanka_Shiire
,単価設定.[店舗旧売価] AS tanka_oldTenpoTanka_Kigyo
,単価設定.[業者店舗旧売価] AS tanka_oldTenpoTanka_Shiire
,単価設定.[店舗旧単価適用区分] AS tanka_oldTenpoTankaKubun_Kigyo
,単価設定.[業者店舗旧単価適用区分] AS tanka_oldTenpoTankaKubun_Shiire
,CASE WHEN 単価設定.[新単価開始日] = '9999/99/99' THEN '' ELSE 単価設定.[新単価開始日] END AS tanka_newTankaBeginDate_Kigyo
,CASE WHEN 単価設定.[業者新単価開始日] = '9999/99/99' THEN '' ELSE 単価設定.[業者新単価開始日] END AS tanka_newTankaBeginDate_Shiire
,CASE WHEN 単価設定.[新単価開始日] = '9999/99/99' THEN NULL ELSE 単価設定.[本部新売価] END AS tanka_newHonbuTanka_Kigyo
,CASE WHEN 単価設定.[業者新単価開始日] = '9999/99/99' THEN NULL ELSE 単価設定.[業者本部新売価] END AS tanka_newHonbuTanka_Shiire
,CASE WHEN 単価設定.[新単価開始日] = '9999/99/99' THEN NULL ELSE 単価設定.[店舗新売価] END AS tanka_newTenpoTanka_Kigyo
,CASE WHEN 単価設定.[業者新単価開始日] = '9999/99/99' THEN NULL ELSE 単価設定.[業者店舗新売価] END AS tanka_newTenpoTanka_Shiire
,CASE WHEN 単価設定.[新単価開始日] = '9999/99/99' THEN NULL ELSE 単価設定.[店舗新単価適用区分] END AS tanka_newTenpoTankaKubun_Kigyo
,CASE WHEN 単価設定.[業者新単価開始日] = '9999/99/99' THEN NULL ELSE 単価設定.[業者店舗新単価適用区分] END AS tanka_newTenpoTankaKubun_Shiire
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 単価設定.[発注単位]) AS tanka_hacchuUnit_Kigyo
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 単価設定.[業者発注単位]) AS tanka_hacchuUnit_Shiire
,単価設定.[発注入数] AS tanka_hacchuIrisu_Kigyo
,単価設定.[業者発注入数] AS tanka_hacchuIrisu_Shiire
,単価設定.[備考] AS tanka_biko_Kigyo
,単価設定.[業者備考] AS tanka_biko_Shiire
,ISNULL(単価設定.[削除トリガ日時], '') AS 削除トリガ日時
 FROM [M_履歴_業者企業食材_単価] AS 単価設定 WITH(NOLOCK)
 WHERE 単価設定.[食材ID] = :shokuzaiId
 AND 単価設定.[食材ID枝番] = :branch
 AND 単価設定.[最終更新日付] >= :updateDateTimeBase
 ORDER BY
 単価設定.[最終更新日付] DESC
SQL;
        $sql = str_replace('tanka_', "tanka{$branch}_", $sql);
        //・店舗単価のSQL置き換え
        $sql = self::sqlTenpoTanka_replace('単価設定.[本部旧売価]', '単価設定.[店舗旧売価]', '単価設定.[店舗旧単価適用区分]', $sql);
        $sql = self::sqlTenpoTanka_replace('単価設定.[業者本部旧売価]', '単価設定.[業者店舗旧売価]', '単価設定.[業者店舗旧単価適用区分]', $sql);
        $sql = self::sqlTenpoTanka_replace('単価設定.[本部新売価]', '単価設定.[店舗新売価]', '単価設定.[店舗新単価適用区分]', $sql);
        $sql = self::sqlTenpoTanka_replace('単価設定.[業者本部新売価]', '単価設定.[業者店舗新売価]', '単価設定.[業者店舗新単価適用区分]', $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('branch', $branch);
        $stmt->bindStrValue('updateDateTimeBase', $updateDateTimeBase);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 仕入先食材データ（デフォルト値）の取得処理（食材用）。
     *
     * @return array 仕入先食材データ（デフォルト値）。データのキーは一部を除き、履歴テーブルの列情報の'key'。
     */
    private function getDefaultShiiresakiShokuzaiData()
    {
        return [
            'updateDateTime'                     => '',
            'updateUserType'                     => '',
            'updateMethod'                       => '',
            'updateUserId'                       => '',
            'kigyoShokuzaiCode'                  => '',
            'kigyoShokuzaiName'                  => '',
            'daibunrui'                          => '',
            'chubunrui'                          => '',
            'useDateFrom_Kigyo'                  => '',
            'useDateFrom_Shiire'                 => '',
            'useDateTo_Kigyo'                    => '',
            'useDateTo_Shiire'                   => '',
            'shohinInfoKanriKubun'               => '',
            'shiiresakiName'                     => '',
            'shiiresakiShokuzaiCode'             => '',
            'shiiresakiShokuzaiName'             => '',
            'shiiresakiShokuzaiKana'             => '',
            'kikaku'                             => '',
            'kikakuKana'                         => '',
            'deliveryPattern'                    => '',
            'deliveryPatternAdditional'          => '',
            'temperatureZone'                    => '',
            'shoninRoute'                        => '',
            'tanka1_oldHonbuTanka_Kigyo'         => '',
            'tanka1_oldHonbuTanka_Shiire'        => '',
            'tanka1_oldTenpoTanka_Kigyo'         => '',
            'tanka1_oldTenpoTanka_Shiire'        => '',
            'tanka1_oldTenpoTankaKubun_Kigyo'    => '',
            'tanka1_oldTenpoTankaKubun_Shiire'   => '',
            'tanka1_newTankaBeginDate_Kigyo'     => '',
            'tanka1_newTankaBeginDate_Shiire'    => '',
            'tanka1_newHonbuTanka_Kigyo'         => '',
            'tanka1_newHonbuTanka_Shiire'        => '',
            'tanka1_newTenpoTanka_Kigyo'         => '',
            'tanka1_newTenpoTanka_Shiire'        => '',
            'tanka1_newTenpoTankaKubun_Kigyo'    => '',
            'tanka1_newTenpoTankaKubun_Shiire'   => '',
            'tanka1_hacchuUnit_Kigyo'            => '',
            'tanka1_hacchuUnit_Shiire'           => '',
            'tanka1_hacchuIrisu_Kigyo'           => '',
            'tanka1_hacchuIrisu_Shiire'          => '',
            'tanka1_biko_Kigyo'                  => '',
            'tanka1_biko_Shiire'                 => '',
            'tanka1_tankaUnit_Kigyo'             => '',
            'tanka1_tankaUnit_Shiire'            => '',
            'tanka1_decimalHacchu_Kigyo'         => '',
            'tanka1_decimalHacchu_Shiire'        => '',
            'tanka1_taxRateKubun'                => '',
            'tanka1_oldTaxKubun_Kigyo'           => '',
            'tanka1_oldTaxKubun_Shiire'          => '',
            'tanka1_newTaxKubunBeginDate_Kigyo'  => '',
            'tanka1_newTaxKubunBeginDate_Shiire' => '',
            'tanka1_newTaxKubun_Kigyo'           => '',
            'tanka1_newTaxKubun_Shiire'          => '',
            'tanka1_hacchuKubun_Kigyo'           => '',
            'tanka1_hacchuKubun_Shiire'          => '',
            'tanka1_butsuryuKubun_Kigyo'         => '',
            'tanka1_butsuryuKubun_Shiire'        => '',
            'tanka1_shokuchiKubun'               => '',
            'tanka1_soubahinKubun_Kigyo'         => '',
            'tanka1_soubahinKubun_Shiire'        => '',
            'tanka1_futeikanTargetKubun'         => '',
            'tanka1_denpyoInputTarget'           => '',
            'tanka1_file1'                       => '',
            'tanka1_file2'                       => '',
            'tanka1_file3'                       => '',
            'visible'                            => 1,
        ];
    }

    /**
     * 企業食材データ（デフォルト値）の取得処理（食材用）。
     *
     * @return array 企業食材データ（デフォルト値）。データのキーは一部を除き、履歴テーブルの列情報の'key'。
     */
    private function getDefaultKigyoShokuzaiData()
    {
        return [
            'shokuzaiId'                              => '',
            'updateDateTime'                          => '',
            'updateUserType'                          => '',
            'updateMethod'                            => '',
            'updateUserId'                            => '',
            'kigyoShokuzaiCode'                       => '',
            'kigyoShokuzaiName'                       => '',
            'kigyoShokuzaiKana'                       => '',
            'hanseihinKubun'                          => '',
            'daibunrui'                               => '',
            'chubunrui'                               => '',
            'shiireKubun'                             => '',
            'expensesKubun'                           => '',
            'tanaban'                                 => '',
            'brandKubun'                              => '',
            'jishaKanriItem'                          => '',
            'lossKanriTargetKubun'                    => '',
            'kowakeTargetKubun'                       => '',
            'cookUnit'                                => '',
            'cookRate'                                => '',
            'lossRate'                                => '',
            'soubahinInitialTanka'                    => '',
            'cook2_cookUnit'                          => '',
            'cook2_cookRate'                          => '',
            'cook2_lossRate'                          => '',
            'cook3_cookUnit'                          => '',
            'cook3_cookRate'                          => '',
            'cook3_lossRate'                          => '',
            'deliveryBumon'                           => '',
            'deliveryBumon_deliveryPattern'           => '',
            'deliveryBumon_deliveryPatternAdditional' => '',
            'deliveryBumon_hacchuUnit'                => '',
            'deliveryBumon_hacchuIrisu'               => '',
            'deliveryBumon_tankaUnit'                 => '',
            'deliveryBumon_oldFurikaeTanka'           => '',
            'deliveryBumon_oldFurikaeTankaKubun'      => '',
            'deliveryBumon_newFurikaeTankaBeginDate'  => '',
            'deliveryBumon_newFurikaeTanka'           => '',
            'deliveryBumon_newFurikaeTankaKubun'      => '',
            'visible'                                 => 0,
        ];
    }

    /**
     * 食材単価設定２価or３価データ（デフォルト値）の取得処理（食材用）。
     *
     * @param int $branch 枝番（2 or 3）
     * @return array 食材単価設定データ（デフォルト値）。データのキーは一部を除き、履歴テーブルの列情報の'key'。
     */
    private function getDefaultTankaData(int $branch)
    {
        return [
            'shokuzaiId'                               => '',
            'updateDateTime'                           => '',
            "tanka{$branch}_oldHonbuTanka_Kigyo"       => '',
            "tanka{$branch}_oldHonbuTanka_Shiire"      => '',
            "tanka{$branch}_oldTenpoTanka_Kigyo"       => '',
            "tanka{$branch}_oldTenpoTanka_Shiire"      => '',
            "tanka{$branch}_oldTenpoTankaKubun_Kigyo"  => '',
            "tanka{$branch}_oldTenpoTankaKubun_Shiire" => '',
            "tanka{$branch}_newTankaBeginDate_Kigyo"   => '',
            "tanka{$branch}_newTankaBeginDate_Shiire"  => '',
            "tanka{$branch}_newHonbuTanka_Kigyo"       => '',
            "tanka{$branch}_newHonbuTanka_Shiire"      => '',
            "tanka{$branch}_newTenpoTanka_Kigyo"       => '',
            "tanka{$branch}_newTenpoTanka_Shiire"      => '',
            "tanka{$branch}_newTenpoTankaKubun_Kigyo"  => '',
            "tanka{$branch}_newTenpoTankaKubun_Shiire" => '',
            "tanka{$branch}_hacchuUnit_Kigyo"          => '',
            "tanka{$branch}_hacchuUnit_Shiire"         => '',
            "tanka{$branch}_hacchuIrisu_Kigyo"         => '',
            "tanka{$branch}_hacchuIrisu_Shiire"        => '',
            "tanka{$branch}_biko_Kigyo"                => '',
            "tanka{$branch}_biko_Shiire"               => '',
            '削除トリガ日時'                              => '',
        ];
    }

    /**
     * 履歴データリストの区分値の変換処理。
     *
     * @param string $hanseihinKubun  半製品区分
     * @param array  $controlInfo     表示制御関連情報
     * @param array  $historyDataList 履歴データリスト。履歴データのキーは一部を除き、履歴テーブルの列情報の'key'。
     * @return array 変換後の履歴データリスト
     */
    public function convertHistoryDataList(string $hanseihinKubun, array $controlInfo, array $historyDataList): array
    {
        $resultList = [];
        $isAdmin = ($this->getAspitSession()->logonUserType() === UserType::ASPIT);
        foreach ($historyDataList as $historyData) {
            //・更新者
            if (!$isAdmin) {
                if ($historyData['updateUserType'] === '管理者') {
                    $historyData['updateUserType'] = '';
                }
            }

            //・半製品区分
            $historyData['hanseihinKubun'] = HanseihinKubun::getText($historyData['hanseihinKubun']);

            //・仕入区分
            $historyData['shiireKubun'] = ShiireKubun::getText($historyData['shiireKubun']);

            //・経費区分
            $historyData['expensesKubun'] = ExpensesKubun::getText($historyData['expensesKubun']);

            //・商品区分
            $historyData['brandKubun'] = BrandKubun::getText($historyData['brandKubun']);

            //・ロス管理対象区分
            $historyData['lossKanriTargetKubun'] = LossKanriTargetKubun::getText($historyData['lossKanriTargetKubun']);

            if ($hanseihinKubun === HanseihinKubun::SHOKUZAI) {
                //・小分け対象フラグ
                $historyData['kowakeTargetKubun'] = KowakeTargetFlag::getText($historyData['kowakeTargetKubun']);
            }

            //・店舗単価適用区分
            if ($hanseihinKubun === HanseihinKubun::SHOKUZAI) {
                $historyData['tanka1_oldTenpoTankaKubun_Kigyo'] = TankaKubun::getText($historyData['tanka1_oldTenpoTankaKubun_Kigyo']);
                $historyData['tanka1_oldTenpoTankaKubun_Shiire'] = TankaKubun::getText($historyData['tanka1_oldTenpoTankaKubun_Shiire']);
                $historyData['tanka1_newTenpoTankaKubun_Kigyo'] = TankaKubun::getText($historyData['tanka1_newTenpoTankaKubun_Kigyo']);
                $historyData['tanka1_newTenpoTankaKubun_Shiire'] = TankaKubun::getText($historyData['tanka1_newTenpoTankaKubun_Shiire']);
                if ($controlInfo['MAX食材ID枝番'] >= 2) {
                    $historyData['tanka2_oldTenpoTankaKubun_Kigyo'] = TankaKubun::getText($historyData['tanka2_oldTenpoTankaKubun_Kigyo']);
                    $historyData['tanka2_oldTenpoTankaKubun_Shiire'] = TankaKubun::getText($historyData['tanka2_oldTenpoTankaKubun_Shiire']);
                    $historyData['tanka2_newTenpoTankaKubun_Kigyo'] = TankaKubun::getText($historyData['tanka2_newTenpoTankaKubun_Kigyo']);
                    $historyData['tanka2_newTenpoTankaKubun_Shiire'] = TankaKubun::getText($historyData['tanka2_newTenpoTankaKubun_Shiire']);
                }
                if ($controlInfo['MAX食材ID枝番'] >= 3) {
                    $historyData['tanka3_oldTenpoTankaKubun_Kigyo'] = TankaKubun::getText($historyData['tanka3_oldTenpoTankaKubun_Kigyo']);
                    $historyData['tanka3_oldTenpoTankaKubun_Shiire'] = TankaKubun::getText($historyData['tanka3_oldTenpoTankaKubun_Shiire']);
                    $historyData['tanka3_newTenpoTankaKubun_Kigyo'] = TankaKubun::getText($historyData['tanka3_newTenpoTankaKubun_Kigyo']);
                    $historyData['tanka3_newTenpoTankaKubun_Shiire'] = TankaKubun::getText($historyData['tanka3_newTenpoTankaKubun_Shiire']);
                }
            }
            if ($controlInfo['配送店舗有無']) {
                $historyData['deliveryBumon_oldFurikaeTankaKubun'] = TankaKubun::getText($historyData['deliveryBumon_oldFurikaeTankaKubun']);
                $historyData['deliveryBumon_newFurikaeTankaKubun'] = TankaKubun::getText($historyData['deliveryBumon_newFurikaeTankaKubun']);
            }

            if ($hanseihinKubun === HanseihinKubun::SHOKUZAI) {
                //・温度帯
                $historyData['temperatureZone'] = TemperatureZone::getText($historyData['temperatureZone']);

                //・商品情報管理区分
                $historyData['shohinInfoKanriKubun'] = InfoKanriKubun::getText($historyData['shohinInfoKanriKubun']);

                //・小数発注
                $historyData['tanka1_decimalHacchu_Kigyo'] = DecimalHacchu::getText($historyData['tanka1_decimalHacchu_Kigyo']);
                $historyData['tanka1_decimalHacchu_Shiire'] = DecimalHacchu::getText($historyData['tanka1_decimalHacchu_Shiire']);

                //・消費税率区分
                $historyData['tanka1_taxRateKubun'] = TaxRateKubun::getText($historyData['tanka1_taxRateKubun']);

                //・消費税区分
                $historyData['tanka1_oldTaxKubun_Kigyo'] = TaxKubun::getText($historyData['tanka1_oldTaxKubun_Kigyo']);
                $historyData['tanka1_oldTaxKubun_Shiire'] = TaxKubun::getText($historyData['tanka1_oldTaxKubun_Shiire']);
                if ($controlInfo['新消費税区分使用ﾌﾗｸﾞ']) {
                    $historyData['tanka1_newTaxKubun_Kigyo'] = TaxKubun::getText($historyData['tanka1_newTaxKubun_Kigyo']);
                    $historyData['tanka1_newTaxKubun_Shiire'] = TaxKubun::getText($historyData['tanka1_newTaxKubun_Shiire']);
                }

                //・発注区分
                $historyData['tanka1_hacchuKubun_Kigyo'] = HacchuKubun::getText($historyData['tanka1_hacchuKubun_Kigyo']);
                $historyData['tanka1_hacchuKubun_Shiire'] = HacchuKubun::getText($historyData['tanka1_hacchuKubun_Shiire']);

                //・物流区分
                $historyData['tanka1_butsuryuKubun_Kigyo'] = ButsuryuKubun::getText($historyData['tanka1_butsuryuKubun_Kigyo']);
                $historyData['tanka1_butsuryuKubun_Shiire'] = ButsuryuKubun::getText($historyData['tanka1_butsuryuKubun_Shiire']);

                //・相場品区分
                if ($historyData['tanka1_shokuchiKubun'] === '1') {
                    $historyData['tanka1_soubahinKubun_Kigyo'] = '諸口';
                    $historyData['tanka1_soubahinKubun_Shiire'] = '諸口';
                } else {
                    $historyData['tanka1_soubahinKubun_Kigyo'] = SoubahinKubun::getText($historyData['tanka1_soubahinKubun_Kigyo']);
                    $historyData['tanka1_soubahinKubun_Shiire'] = SoubahinKubun::getText($historyData['tanka1_soubahinKubun_Shiire']);
                }

                //・諸口区分
                $historyData['tanka1_shokuchiKubun'] = ShokuchiKubun::getText($historyData['tanka1_shokuchiKubun']);

                //・不定貫対象区分
                $historyData['tanka1_futeikanTargetKubun'] = FuteikanTargetKubun::getText($historyData['tanka1_futeikanTargetKubun']);

                if ($controlInfo['伝票明細入力対象使用ﾌﾗｸﾞ']) {
                    //・伝票明細入力対象区分
                    $historyData['tanka1_denpyoInputTarget'] = DenpyoMeisaiInputTargetKubun::getText($historyData['tanka1_denpyoInputTarget']);
                }
            }

            $resultList[] = $historyData;
        }
        return $resultList;
    }

    /**
     * $tenpoTanka を店舗単価適用区分を適用したSQLに置き換える処理。
     *
     * @param string $honbuTanka 本部単価
     * @param string $tenpoTanka 店舗単価(置換対象）
     * @param string $tankaKubun 店舗単価適用区分
     * @param string $sql        変換元SQL
     * @return string 変換後SQL
     */
    private static function sqlTenpoTanka_replace(string $honbuTanka, string $tenpoTanka, string $tankaKubun, string $sql): string
    {
        $replace = "CASE {$tankaKubun} WHEN 0 THEN {$honbuTanka} * (100 + {$tenpoTanka}) / 100 WHEN 1 THEN {$honbuTanka} + {$tenpoTanka} ELSE {$tenpoTanka} END";
        return str_replace($tenpoTanka, $replace, $sql);
    }
    //endregion


    //region 半製品のデータ抽出用
    /**
     * 企業食材データ（最新データ）の取得処理（半製品用）。
     *
     * @param string $kigyoCode         企業CD
     * @param string $kigyoShokuzaiCode 企業食材CD
     * @return array                    企業食材データ。データのキーは一部を除き、履歴テーブルの列情報の'key'。
     *                                  'visible' は特殊キーで、管理者の変更を非管理者ユーザに対して表示させないために用いる。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコード無し時。
     */
    public function selectHanseihinShokuzaiData(string $kigyoCode, string $kigyoShokuzaiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 企業食材.[企業CD] AS shokuzaiId
,企業食材.[最終更新日付] AS updateDateTime
,CASE 企業食材.[最終更新利用者区分]
 WHEN 1 THEN '管理者'
 WHEN 2 THEN '仕入先'
 WHEN 3 THEN '企業本部'
 END AS updateUserType
,CASE 企業食材.[最終更新ｽﾃｰﾀｽ]
 WHEN 1 THEN '一次承認'
 WHEN 2 THEN '承認'
 WHEN 3 THEN '差し戻し'
 WHEN 4 THEN '却下'
 WHEN 5 THEN 'チェック済み'
 WHEN 10 THEN '画面編集'
 WHEN 11 THEN 'アップロード'
 WHEN 12 THEN 'FTP'
 END AS updateMethod
,企業食材.[最終更新ﾕｰｻﾞID] AS updateUserId
,企業食材.[企業CD] AS kigyoCode
,[M_企業].[企業略称] AS kigyoName
,企業食材.[企業食材CD] AS kigyoShokuzaiCode
,企業食材.[企業食材名称] AS kigyoShokuzaiName
,企業食材.[企業食材ｶﾅ名称] AS kigyoShokuzaiKana
,企業食材.[半製品区分] AS hanseihinKubun
,ISNULL([M_大分類].[大分類名称], '') AS daibunrui
,ISNULL([M_中分類].[中分類名称], '') AS chubunrui
,企業食材.[仕入区分] AS shiireKubun
,企業食材.[経費区分] AS expensesKubun
,ISNULL([M_棚番].[棚番名称], '') AS tanaban
,企業食材.[商品区分] AS brandKubun
,企業食材.[自社管理項目] AS jishaKanriItem
,企業食材.[ロス管理対象区分] AS lossKanriTargetKubun
,企業食材.[半製品原価] AS hanseihin_oldTanka
,CASE WHEN 企業食材.[新半製品開始日] = '9999/99/99' THEN '' ELSE 企業食材.[新半製品開始日] END AS hanseihin_newTankaBeginDate
,CASE WHEN 企業食材.[新半製品開始日] = '9999/99/99' THEN NULL ELSE 企業食材.[新半製品原価] END AS hanseihin_newTanka
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[本部在庫単位]) AS hanseihin_tankaUnit
,CASE WHEN 企業食材.[半製品取扱開始日] = '0000/00/00' THEN '' ELSE 企業食材.[半製品取扱開始日] END AS hanseihin_useDateFrom
,CASE WHEN 企業食材.[半製品取扱終了日] = '9999/99/99' THEN '' ELSE 企業食材.[半製品取扱終了日] END AS hanseihin_useDateTo
,添付ファイル１.[表示ファイル名] AS hanseihin_file1
,添付ファイル２.[表示ファイル名] AS hanseihin_file2
,添付ファイル３.[表示ファイル名] AS hanseihin_file3
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[調理単位CD]) AS cookUnit
,企業食材.[調理倍率] AS cookRate
,企業食材.[廃棄率] AS lossRate
,企業食材.[相場品初期単価] AS soubahinInitialTanka
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[調理単位2CD]) AS cook2_cookUnit
,企業食材.[調理倍率2] AS cook2_cookRate
,企業食材.[廃棄率2] AS cook2_lossRate
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[調理単位3CD]) AS cook3_cookUnit
,企業食材.[調理倍率3] AS cook3_cookRate
,企業食材.[廃棄率3] AS cook3_lossRate
,配送部門.[店舗名称] AS deliveryBumon
,CASE WHEN 企業食材.[本部配送ﾊﾟﾀｰﾝCD] = 0
 THEN '基本配送'
 ELSE ISNULL([M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '(' + CONVERT(VARCHAR, 企業食材.[本部配送ﾊﾟﾀｰﾝCD]) + ')')
 END AS deliveryBumon_deliveryPattern
,'' AS deliveryBumon_deliveryPatternAdditional
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[本部発注単位]) AS deliveryBumon_hacchuUnit
,企業食材.[本部入数] AS deliveryBumon_hacchuIrisu
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[本部在庫単位]) AS deliveryBumon_tankaUnit
,企業食材.[振替単価] AS deliveryBumon_oldFurikaeTanka
,企業食材.[振替単価適用区分] AS deliveryBumon_oldFurikaeTankaKubun
,CASE WHEN 企業食材.[新振替単価開始日] = '9999/99/99' THEN '' ELSE 企業食材.[新振替単価開始日] END AS deliveryBumon_newFurikaeTankaBeginDate
,CASE WHEN 企業食材.[新振替単価開始日] = '9999/99/99' THEN NULL ELSE 企業食材.[新振替単価] END AS deliveryBumon_newFurikaeTanka
,CASE WHEN 企業食材.[新振替単価開始日] = '9999/99/99' THEN NULL ELSE 企業食材.[新振替単価適用区分] END AS deliveryBumon_newFurikaeTankaKubun
,1 AS visible
 FROM [M_企業食材] AS 企業食材 WITH(NOLOCK)
 LEFT JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = 企業食材.[企業CD]
 LEFT JOIN [M_大分類] WITH(NOLOCK)
 ON [M_大分類].[企業CD] = 企業食材.[企業CD]
 AND [M_大分類].[大分類CD] = 企業食材.[大分類CD]
 LEFT JOIN [M_中分類] WITH(NOLOCK)
 ON [M_中分類].[企業CD] = 企業食材.[企業CD]
 AND [M_中分類].[大分類CD] = 企業食材.[大分類CD]
 AND [M_中分類].[中分類CD] = 企業食材.[中分類CD]
 LEFT JOIN [M_棚番] WITH(NOLOCK)
 ON [M_棚番].[企業CD] = 企業食材.[企業CD]
 AND [M_棚番].[棚番CD] = 企業食材.[棚番CD]
 LEFT JOIN [M_店舗]
 AS 配送部門 WITH(NOLOCK)
 ON 配送部門.[企業CD] = 企業食材.[企業CD]
 AND 配送部門.[店舗CD] = 企業食材.[配送部門CD]
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = 企業食材.[企業CD]
 AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 企業食材.[本部配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
 AS 添付ファイル１ WITH(NOLOCK)
 ON 添付ファイル１.[添付ファイルID] = 企業食材.[半製品添付ﾌｧｲﾙID1]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
 AS 添付ファイル２ WITH(NOLOCK)
 ON 添付ファイル２.[添付ファイルID] = 企業食材.[半製品添付ﾌｧｲﾙID2]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
 AS 添付ファイル３ WITH(NOLOCK)
 ON 添付ファイル３.[添付ファイルID] = 企業食材.[半製品添付ﾌｧｲﾙID3]
 WHERE 企業食材.[企業CD] = :kigyoCode
 AND 企業食材.[企業食材CD] = :kigyoShokuzaiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        //１行の全項目取得
        $kigyoShokuzaiData = $stmt->selectFirstRow();

        //配送部門追加配送パターンの取得処理
        $kigyoShokuzaiData['deliveryBumon_deliveryPatternAdditional'] = $this->selectKigyoShokuzaiData_DeliveryPatternAdditional($kigyoCode, $kigyoShokuzaiCode);

        return $kigyoShokuzaiData;
    }

    /**
     * 履歴データリストの取得処理（半製品用）。
     *
     * @param string $kigyoCode         企業CD
     * @param string $kigyoShokuzaiCode 企業食材CD
     * @param array  $kigyoShokuzaiData 企業食材データ（最新データ）
     * @return array                    履歴データリスト。履歴データのキーは一部を除き、履歴テーブルの列情報の'key'。
     *                                  'visible' は特殊キーで、管理者の変更を非管理者ユーザに対して表示させないために用いる。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectHanseihinHistoryDataList(string $kigyoCode, string $kigyoShokuzaiCode, array $kigyoShokuzaiData): array
    {
        //SQL構築
        $sql = <<<SQL

SELECT TOP 99
 企業食材.[企業CD] AS shokuzaiId
,企業食材.[最終更新日付] AS updateDateTime
,CASE 企業食材.[最終更新利用者区分]
 WHEN 1 THEN '管理者'
 WHEN 2 THEN '仕入先'
 WHEN 3 THEN '企業本部'
 END AS updateUserType
,CASE 企業食材.[最終更新ｽﾃｰﾀｽ]
 WHEN 1 THEN '一次承認'
 WHEN 2 THEN '承認'
 WHEN 3 THEN '差し戻し'
 WHEN 4 THEN '却下'
 WHEN 5 THEN 'チェック済み'
 WHEN 10 THEN '画面編集'
 WHEN 11 THEN 'アップロード'
 WHEN 12 THEN 'FTP'
 END AS updateMethod
,企業食材.[最終更新ﾕｰｻﾞID] AS updateUserId
,企業食材.[企業食材CD] AS kigyoShokuzaiCode
,企業食材.[企業食材名称] AS kigyoShokuzaiName
,企業食材.[企業食材ｶﾅ名称] AS kigyoShokuzaiKana
,企業食材.[半製品区分] AS hanseihinKubun
,ISNULL([M_大分類].[大分類名称], '') AS daibunrui
,ISNULL([M_中分類].[中分類名称], '') AS chubunrui
,企業食材.[仕入区分] AS shiireKubun
,企業食材.[経費区分] AS expensesKubun
,ISNULL([M_棚番].[棚番名称], '') AS tanaban
,企業食材.[商品区分] AS brandKubun
,企業食材.[自社管理項目] AS jishaKanriItem
,企業食材.[ロス管理対象区分] AS lossKanriTargetKubun
,企業食材.[半製品原価] AS hanseihin_oldTanka
,CASE WHEN 企業食材.[新半製品開始日] = '9999/99/99' THEN '' ELSE 企業食材.[新半製品開始日] END AS hanseihin_newTankaBeginDate
,CASE WHEN 企業食材.[新半製品開始日] = '9999/99/99' THEN NULL ELSE 企業食材.[新半製品原価] END AS hanseihin_newTanka
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[本部在庫単位]) AS hanseihin_tankaUnit
,CASE WHEN 企業食材.[半製品取扱開始日] = '0000/00/00' THEN '' ELSE 企業食材.[半製品取扱開始日] END AS hanseihin_useDateFrom
,CASE WHEN 企業食材.[半製品取扱終了日] = '9999/99/99' THEN '' ELSE 企業食材.[半製品取扱終了日] END AS hanseihin_useDateTo
,添付ファイル１.[表示ファイル名] AS hanseihin_file1
,添付ファイル２.[表示ファイル名] AS hanseihin_file2
,添付ファイル３.[表示ファイル名] AS hanseihin_file3
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[調理単位CD]) AS cookUnit
,企業食材.[調理倍率] AS cookRate
,企業食材.[廃棄率] AS lossRate
,企業食材.[相場品初期単価] AS soubahinInitialTanka
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[調理単位2CD]) AS cook2_cookUnit
,企業食材.[調理倍率2] AS cook2_cookRate
,企業食材.[廃棄率2] AS cook2_lossRate
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[調理単位3CD]) AS cook3_cookUnit
,企業食材.[調理倍率3] AS cook3_cookRate
,企業食材.[廃棄率3] AS cook3_lossRate
,配送部門.[店舗名称] AS deliveryBumon
,CASE WHEN 企業食材.[本部配送ﾊﾟﾀｰﾝCD] = 0
 THEN '基本配送'
 ELSE ISNULL([M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '(' + CONVERT(VARCHAR, 企業食材.[本部配送ﾊﾟﾀｰﾝCD]) + ')')
 END AS deliveryBumon_deliveryPattern
,企業食材.[追加本部配送パターン] AS deliveryBumon_deliveryPatternAdditional
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[本部発注単位]) AS deliveryBumon_hacchuUnit
,企業食材.[本部入数] AS deliveryBumon_hacchuIrisu
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 企業食材.[本部在庫単位]) AS deliveryBumon_tankaUnit
,企業食材.[振替単価] AS deliveryBumon_oldFurikaeTanka
,企業食材.[振替単価適用区分] AS deliveryBumon_oldFurikaeTankaKubun
,CASE WHEN 企業食材.[新振替単価開始日] = '9999/99/99' THEN '' ELSE 企業食材.[新振替単価開始日] END AS deliveryBumon_newFurikaeTankaBeginDate
,CASE WHEN 企業食材.[新振替単価開始日] = '9999/99/99' THEN NULL ELSE 企業食材.[新振替単価] END AS deliveryBumon_newFurikaeTanka
,CASE WHEN 企業食材.[新振替単価開始日] = '9999/99/99' THEN NULL ELSE 企業食材.[新振替単価適用区分] END AS deliveryBumon_newFurikaeTankaKubun
,1 AS visible
 FROM [M_履歴_企業食材] AS 企業食材 WITH(NOLOCK)
 LEFT JOIN [M_大分類] WITH(NOLOCK)
 ON [M_大分類].[企業CD] = 企業食材.[企業CD]
 AND [M_大分類].[大分類CD] = 企業食材.[大分類CD]
 LEFT JOIN [M_中分類] WITH(NOLOCK)
 ON [M_中分類].[企業CD] = 企業食材.[企業CD]
 AND [M_中分類].[大分類CD] = 企業食材.[大分類CD]
 AND [M_中分類].[中分類CD] = 企業食材.[中分類CD]
 LEFT JOIN [M_棚番] WITH(NOLOCK)
 ON [M_棚番].[企業CD] = 企業食材.[企業CD]
 AND [M_棚番].[棚番CD] = 企業食材.[棚番CD]
 LEFT JOIN [M_店舗]
 AS 配送部門 WITH(NOLOCK)
 ON 配送部門.[企業CD] = 企業食材.[企業CD]
 AND 配送部門.[店舗CD] = 企業食材.[配送部門CD]
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = 企業食材.[企業CD]
 AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = 企業食材.[本部配送ﾊﾟﾀｰﾝCD]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
 AS 添付ファイル１ WITH(NOLOCK)
 ON 添付ファイル１.[添付ファイルID] = 企業食材.[半製品添付ﾌｧｲﾙID1]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
 AS 添付ファイル２ WITH(NOLOCK)
 ON 添付ファイル２.[添付ファイルID] = 企業食材.[半製品添付ﾌｧｲﾙID2]
 LEFT JOIN [M_食材添付ﾌｧｲﾙ]
 AS 添付ファイル３ WITH(NOLOCK)
 ON 添付ファイル３.[添付ファイルID] = 企業食材.[半製品添付ﾌｧｲﾙID3]
 WHERE 企業食材.[企業CD] = :kigyoCode
 AND 企業食材.[企業食材CD] = :kigyoShokuzaiCode
 AND 企業食材.[最終更新日付] > ''
 ORDER BY
 企業食材.[変更日付] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        //複数項目取得
        $historyDataList = $stmt->selectArrayData();
        return array_merge([$kigyoShokuzaiData], $historyDataList);
    }
    //endregion
}
