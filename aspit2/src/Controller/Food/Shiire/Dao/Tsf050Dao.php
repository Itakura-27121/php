<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Dao\Food\MTenpoDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\DenpyoTypeKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\Food\GetsudoTrait;
use App\Controller\Food\Api\Dao\SelectboxKamokuDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Shiire\Item\Tsf050RequestData;
use PDO;


/**
 * 「仕入伝票」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.6.24  No.18_015 軽減税率対応(s-57) ロジック実装 by 川村
 * @version  Rev 20.8.12  No.156 イートアンド様ホールディングス化に伴う分社化対応（s-1067） by 松尾
 * @version  Rev 23.5.31  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 店舗毎単価対応 by 廣瀬
 * @version  Rev 24.1.11  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 中間
 * @version  Rev 24.3.8   V2A9-935 適格請求書発行事業者情報 登録仕様の変更（s-1285）by 伊藤
 * @version  Rev 25.2.4   V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） by 山下
 */
class Tsf050Dao extends BaseAspitFoodDao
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
     * 必須マスタの存在チェック処理。
     *
     * ・正常時は''（空文字）を返す。
     *
     * @param array $criteria 検索条件
     * @param bool  $isModify 伝票訂正の場合true
     * @return string 存在しないマスタ名
     * @throws AspitException DBエラー発生時
     */
    public function selectExistMasterList(array $criteria, bool $isModify): string
    {
        //店舗リストの存在チェック
        $selectboxTenpoDao = new SelectboxTenpoDao($this->info);
        if (!$selectboxTenpoDao->selectExistList($criteria)) {
            return '店舗';
        }
        if (!$isModify) {
            //仕入先リストの存在チェック
            $selectboxShiireDao = new SelectboxShiiresakiDao($this->info);
            if (!$selectboxShiireDao->selectExistList($criteria)) {
                return '仕入先';
            }
        }
        //科目リストの存在チェック
        $selectboxKamokuDao = new SelectboxKamokuDao($this->info);
        if (!$selectboxKamokuDao->selectExistList($criteria)) {
            return '科目';
        }
        //チェックOK
        return '';
    }

    //region ヘッダ・明細情報用の関数群

    /**
     * 初期表示用ヘッダデータを取得
     *
     * @param Tsf050RequestData $requestData
     * @return array ヘッダデータ
     * @throws AspitDatabaseException
     */
    public function getInitializeHeaderData(Tsf050RequestData $requestData): array
    {
        return [
            '企業CD'          => $requestData->kigyoCode(),
            '店舗CD'          => $requestData->tenpoCode(),
            '部門CD'          => $requestData->bumonCode(),
            '仕入先CD'        => $requestData->shiiresakiCode(),
            '科目CD'          => $requestData->kamokuCode(),
            '仕入日'          => $requestData->shiireDate(),
            '精算仕入日'      => $requestData->seisanShiireDate(),
            '使用日'          => $requestData->usefulDate(),
            '企業伝票番号'    => '0',
            '仕入先伝票番号'  => '0',
            '元企業伝票番号'  => '',
            '支払区分'        => $requestData->paymentKubun(),
            '旧税率ﾌﾗｸﾞ'      => $requestData->oldTaxRateFlag(),
            '店舗名称'        => $this->selectTenpoName($requestData->kigyoCode(), $requestData->tenpoCode()),
            '部門名称'        => '',
            '仕入先略称'      => '',
            '科目名称'        => '',
            '返品元年月'      => '',
            '配送ﾊﾟﾀｰﾝ名称'   => '',
            '備考'            => '',
            '仕入先備考'      => '',
            '発注日'          => '',
            '納品日'          => '',
            '売上日'          => '',
            '売上_旧税率ﾌﾗｸﾞ' => '',
            '売上_返品元年月' => '',
            '企業CD_ｻﾌﾞMF'    => '0',
        ];
    }

    /**
     * 店舗名称を取得
     *
     * ・店舗ログオン時のヘッダ店舗名のラベル表示用。
     * ・本部ログオン時は、''を返す。
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string 店舗名称
     * @throws AspitDatabaseException
     */
    private function selectTenpoName(string $kigyoCode, string $tenpoCode): string
    {
        if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
            return '';
        }

        $sql = <<<SQL
SELECT [店舗名称]
FROM [M_店舗] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [店舗CD] = :tenpoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 部門CDを取得
     *
     * ・tsf040（仕入伝票一覧）の新規登録から遷移した場合、部門名称が渡されるのでCDに変換する必要がある。
     *
     * @param Tsf050RequestData $requestData 遷移元引継値
     * @return string 部門CD
     * @throws AspitDatabaseException
     */
    public function selectBumonCodeByBumonName(Tsf050RequestData $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 [部門CD]
FROM [M_部門] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [店舗CD] = :tenpoCode
  AND [部門名称] = :bumonName
ORDER BY [部門CD]
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('tenpoCode', $requestData->tenpoCode());
        $stmt->bindStrValue('bumonName', $requestData->bumonName());
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * デフォルトの表示用データを取得（明細）
     *
     * @param int $startIdx 開始要素番号
     * @return array 生成データ
     */
    public function getDefaultMeisaiData(int $startIdx): array
    {
        $list = [];
        //6伝票まで生成
        for ($idx = $startIdx; $idx < 6; $idx++) {
            $list[$idx] = [
                '追加済行ﾌﾗｸﾞ'                    => '',
                '企業食材CD'                      => '',
                '企業食材名称'                    => '',
                '規格'                            => '',
                '仕入数量'                        => '',
                '仕入単位'                        => '',
                '仕入単価'                        => '',
                '仕入金額'                        => '',
                '店舗仕入単価'                    => '',
                '店舗仕入金額'                    => '',
                '発注数量'                        => '',
                '発注入数'                        => '',
                '発注単位'                        => '',
                '取扱終了日'                      => '9999/99/99',
                '消費税率区分名称'                => '',
                '明細備考'                        => '',
                '摘要名称'                        => '',
                '摘要文言'                        => '',
                '実施日'                          => '',
                '提供時間CD'                      => '0',
                '提供時間名称'                    => '',
                '食種名'                          => '',
                '料理名'                          => '',
                '相場品区分'                      => '',
                '諸口区分'                        => '',
                '消費税区分'                      => '',
                '消費税率区分'                    => '',
                '本部売価'                        => '',
                '店舗売価'                        => '',
                '店舗売価_本部単価連動用'         => '',
                '店舗単価適用区分_本部単価連動用' => '',
                'UP率'                            => '',
                'UP額'                            => '',
                'VM単価の使用判断'                 => '',
                '端数処理区分'                    => '',
                '端数桁数'                        => '',
                '食材削除ﾌﾗｸﾞ'                    => '',
            ];
        }
        return $list;
    }

    /**
     * ヘッダ情報の取得
     *
     * @param Tsf050RequestData $requestData 遷移元引継値
     * @return array ヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectHeaderDataByRequestMode(Tsf050RequestData $requestData): array
    {
        return $this->selectHeaderData($requestData->kigyoCode(), $requestData->denpyoNo(), $requestData->isSelectShiireDenpyo());
    }

    /**
     * ヘッダ情報の取得（訂正時）
     *
     * ・取得データ無しの場合、[]を返す。
     *
     * @param string $kigyoCode            企業CD
     * @param string $denpyoNo             伝票番号
     * @param bool   $isSelectShiireDenpyo 仕入伝票を参照する場合true
     * @return array ヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectHeaderData(string $kigyoCode, string $denpyoNo, bool $isSelectShiireDenpyo): array
    {

        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
SELECT
  [伝票HF].[企業伝票番号]
 ,[伝票HF].[元企業伝票番号]
 ,[伝票HF].[仕入先伝票番号]
 ,[伝票HF].[伝票区分]
 ,[伝票HF].[支払区分]
 ,[伝票HF].[検品区分]
 ,[伝票HF].[摘要設定]
 ,ISNULL([伝票HF].[仕入日],'') AS [仕入日]
 ,[伝票HF].[精算仕入日]
 ,ISNULL([伝票HF].[発注日],'') AS [発注日]
 ,[伝票HF].[仕入先CD]
 ,[伝票HF].[部門CD]
 ,[伝票HF].[科目CD]
 ,[伝票HF].[仕入先営業所CD]
 ,[伝票HF].[更新日付]
 ,[伝票HF].[旧税率ﾌﾗｸﾞ]
 ,ISNULL([伝票HF].[返品元年月], '') AS [返品元年月]
 ,[M_店舗].[店舗CD]
 ,[M_店舗].[店舗名称]
 ,[M_店舗].[店舗区分]
 ,[M_店舗].[業態CD]
 ,[M_店舗].[FC区分]
 ,[M_部門].[部門名称]
 ,[M_科目].[科目名称]
 ,[M_企業仕入先].[仕入先略称]
 ,[M_企業仕入先].[伝票制御区分]
 ,[M_企業仕入先].[検品制御区分]
 ,ISNULL([M_企業仕入先].[新規伝票登録制御区分], 0) AS [新規伝票登録制御区分]
 ,CASE WHEN dbo.fn_GetGetsudo([S_売上伝票HF].[売上日], [M_企業仕入先].[締日], 1) <> dbo.fn_GetGetsudo([伝票HF].[精算仕入日], [M_企業仕入先].[締日], 1)
       THEN 1
       WHEN [M_ｺﾝﾄﾛｰﾙ].[新消費税開始日] > [S_売上伝票HF].[売上日]
       THEN CASE WHEN     (ISNULL([S_売上伝票HF].[店舗伝票合計金額], 0) + ISNULL([S_売上伝票HF].[店舗伝票外税消費税金額], 0)) = ([伝票HF].[店舗伝票合計金額] + [伝票HF].[店舗伝票外税消費税金額])
                      AND (ISNULL([S_売上伝票HF].[伝票合計金額], 0)     + ISNULL([S_売上伝票HF].[伝票外税消費税金額], 0))     = ([伝票HF].[伝票合計金額]     + [伝票HF].[伝票外税消費税金額])
                 THEN 0
                 ELSE 1
            END
       ELSE CASE WHEN     (ISNULL([S_売上伝票HF].[店舗伝票合計金額], 0)       - ISNULL([S_売上伝票ｻﾌﾞHF].[店舗伝票内税消費税金額], 0)) = ([伝票HF].[店舗伝票合計金額]       - [伝票ｻﾌﾞHF].[店舗伝票内税消費税金額])
                      AND (ISNULL([S_売上伝票HF].[伝票合計金額], 0)           - ISNULL([S_売上伝票ｻﾌﾞHF].[伝票内税消費税金額], 0))     = ([伝票HF].[伝票合計金額]           - [伝票ｻﾌﾞHF].[伝票内税消費税金額])
                      AND (ISNULL([S_売上伝票HF].[店舗伝票外税消費税金額], 0) + ISNULL([S_売上伝票ｻﾌﾞHF].[店舗伝票内税消費税金額], 0)) = ([伝票HF].[店舗伝票外税消費税金額] + [伝票ｻﾌﾞHF].[店舗伝票内税消費税金額])
                      AND (ISNULL([S_売上伝票HF].[伝票外税消費税金額], 0)     + ISNULL([S_売上伝票ｻﾌﾞHF].[伝票内税消費税金額], 0))     = ([伝票HF].[伝票外税消費税金額]     + [伝票ｻﾌﾞHF].[伝票内税消費税金額])
                      AND ISNULL([S_売上伝票ｻﾌﾞHF].[伝票非課税対象金額], 0)                                                            = [伝票ｻﾌﾞHF].[伝票非課税対象金額]
                      AND ISNULL([S_売上伝票HF].[旧税率ﾌﾗｸﾞ], 0)                                                                       = [伝票HF].[旧税率ﾌﾗｸﾞ]
                 THEN 0
                 ELSE 1
            END
  END AS [違算ﾌﾗｸﾞ]
 ,[伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD]
 ,CASE WHEN [伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = 0 THEN '基本配送' ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '') END AS [配送ﾊﾟﾀｰﾝ名称]
 ,ISNULL([伝票ｻﾌﾞHF].[消費税率], 0) AS [消費税率]
 ,ISNULL([伝票ｻﾌﾞMF].[発注書兼納品書番号], 0) AS [発注書兼納品書番号]
 ,ISNULL([伝票ｻﾌﾞMF].[実施日], '') AS [使用日]
 ,ISNULL([伝票ｻﾌﾞMF].[企業CD], 0) AS [企業CD_ｻﾌﾞMF]
 ,CASE WHEN [S_売上伝票HF].[企業CD] > 0 THEN 1 ELSE 0 END AS [出荷確定ﾌﾗｸﾞ]
 ,ISNULL([S_売上伝票HF].[備考], '') AS [仕入先備考]
 ,ISNULL([S_売上伝票HF].[売上日], '') AS [売上日]
 ,ISNULL([S_売上伝票HF].[出荷日], '') AS [納品日]
 ,ISNULL([S_売上伝票HF].[旧税率ﾌﾗｸﾞ], 0) AS [売上_旧税率ﾌﾗｸﾞ]
 ,ISNULL([S_売上伝票HF].[返品元年月], '') AS [売上_返品元年月]
 ,ISNULL([M_店舗仕入先選択].[自動検品区分], 0) AS [自動検品区分]
 ,CASE WHEN [S_仕入伝票HF].[企業CD] > 0 THEN 1 ELSE 0 END AS [検品済ﾌﾗｸﾞ]
 ,'' AS [備考]
FROM [S_入出荷予定伝票HF] AS [伝票HF] WITH(NOLOCK)
INNER JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [M_企業仕入先].[仕入先CD] = [伝票HF].[仕入先CD]
  AND [M_企業仕入先].[企業CD] = [伝票HF].[企業CD]
INNER JOIN [M_店舗] WITH(NOLOCK)
  ON [伝票HF].[企業CD] = [M_店舗].[企業CD]
  AND [伝票HF].[店舗CD] = [M_店舗].[店舗CD]
LEFT JOIN [M_部門] WITH(NOLOCK)
  ON [伝票HF].[企業CD] = [M_部門].[企業CD]
  AND [伝票HF].[店舗CD] = [M_部門].[店舗CD]
  AND [伝票HF].[部門CD] = [M_部門].[部門CD]
LEFT JOIN [M_科目] WITH(NOLOCK)
  ON [伝票HF].[企業CD] = [M_科目].[企業CD]
  AND [伝票HF].[科目CD] = [M_科目].[科目CD]
LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
  ON [伝票HF].[企業CD] = [S_売上伝票HF].[企業CD]
  AND [伝票HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
LEFT JOIN [S_売上伝票ｻﾌﾞHF] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [S_売上伝票ｻﾌﾞHF].[企業CD]
  AND [S_売上伝票HF].[企業伝票番号] = [S_売上伝票ｻﾌﾞHF].[企業伝票番号]
LEFT JOIN [S_仕入伝票HF] WITH(NOLOCK)
  ON [伝票HF].[企業CD] = [S_仕入伝票HF].[企業CD]
  AND [伝票HF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
LEFT JOIN [S_入出荷予定伝票ｻﾌﾞHF] AS [伝票ｻﾌﾞHF] WITH(NOLOCK)
  ON [伝票HF].[企業CD] = [伝票ｻﾌﾞHF].[企業CD]
  AND [伝票HF].[企業伝票番号] = [伝票ｻﾌﾞHF].[企業伝票番号]
LEFT JOIN (
  SELECT
    [企業CD]
   ,[企業伝票番号]
   ,[発注書兼納品書番号]
   ,[実施日]
  FROM [S_入出荷予定伝票ｻﾌﾞMF] WITH(NOLOCK)
  WHERE [行番号] = 1
) AS [伝票ｻﾌﾞMF]
  ON [伝票HF].[企業CD] = [伝票ｻﾌﾞMF].[企業CD]
  AND [伝票HF].[企業伝票番号] = [伝票ｻﾌﾞMF].[企業伝票番号]
LEFT JOIN [M_店舗仕入先選択] WITH(NOLOCK)
  ON [伝票HF].[企業CD] = [M_店舗仕入先選択].[企業CD]
  AND [伝票HF].[店舗CD] = [M_店舗仕入先選択].[店舗CD]
  AND [伝票HF].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  ON [伝票HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [伝票HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
  ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
WHERE [伝票HF].[企業CD] = :kigyoCode_01
  AND [伝票HF].[企業伝票番号] = :denpyoNo
SQL;
        if ($isSelectShiireDenpyo) {
            //仕入伝票参照
            $sql = str_replace(['S_入出荷予定伝票HF', 'S_入出荷予定伝票ｻﾌﾞHF', 'S_入出荷予定伝票ｻﾌﾞMF'], ['S_仕入伝票HF', 'S_仕入伝票ｻﾌﾞHF', 'S_仕入伝票ｻﾌﾞMF'], $sql);
            $sql = str_replace("'' AS [備考]", "ISNULL([伝票HF].[備考], '') AS [備考]", $sql);
        }

        if ($aspitSession->workUserType() === UserType::TENPO) {
            //店舗ログオン時、店舗CDで絞り込む
            $sql .= ' AND [伝票HF].[店舗CD] = :tenpoCode ';
        }

        if ($kigyoCode !== $aspitSession->workComCode()) {
            //FCｻﾞｰなので店舗を絞り込む
            $sql .= ' AND [M_店舗].[FCｻﾞｰ企業CD] = :kigyoCode_02 ';
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_01', $kigyoCode);
        $stmt->bindIntValue('denpyoNo', $denpyoNo);
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        }
        if ($kigyoCode !== $aspitSession->workComCode()) {
            $stmt->bindIntValue('kigyoCode_02', $aspitSession->workComCode());
        }

        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //データ無し（エラー画面表示）
            return [];
        }
    }

    /**
     * 明細情報の取得
     *
     * @param Tsf050RequestData $requestData       引継情報
     * @param string            $isSoftMeritUseful ソフメリ使用ﾌﾗｸﾞ
     * @return array 明細情報
     * @throws AspitDatabaseException
     */
    public function selectMeisaiDataByRequestMode(Tsf050RequestData $requestData, string $isSoftMeritUseful): array
    {
        return $this->selectMeisaiData($requestData->kigyoCode(), $requestData->denpyoNo(), $requestData->isSelectShiireDenpyo(), $requestData->tenpoCode(), $isSoftMeritUseful);
    }

    /**
     * 明細情報の取得
     *
     * @param string $kigyoCode            企業CD
     * @param string $denpyoNo             伝票番号
     * @param bool   $isSelectShiireDenpyo 仕入伝票を参照する場合true
     * @param string $tenpoCode            店舗CD（ヘッダ情報）
     * @param string $isSoftMeritUseful    ソフメリ使用ﾌﾗｸﾞ
     * @return array 明細リスト
     * @throws AspitDatabaseException
     */
    private function selectMeisaiData(string $kigyoCode, string $denpyoNo, bool $isSelectShiireDenpyo, string $tenpoCode, string $isSoftMeritUseful): array
    {
        //作成日時（ワークテーブル参照用）
        $createDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);

        //・ワークテーブルの事前削除
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[W_一時保存_伝票データ]
WHERE [dbo].[W_一時保存_伝票データ].[作成日時] = :createDateTime
  AND [dbo].[W_一時保存_伝票データ].[SESSIONID] = :aspitId
  AND [dbo].[W_一時保存_伝票データ].[サーバー名] = :serverName
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        //SQL実行
        $stmt->executeSql();

        //・ワークテーブルの追加
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_一時保存_伝票データ]
(
 [作成日時]
,[SESSIONID]
,[サーバー名]
,[企業CD]
,[企業伝票番号]
,[店舗CD]
,[企業食材CD]
,[仕入先CD]
,[仕入日]
,[発注数量]
,[仕入数量]
,[仕入単価]
,[仕入金額]
,[行番号]
,[業者食材CD]
,[出荷数量]
,[店舗仕入単価]
,[店舗仕入金額]
,[摘要CD]
,[摘要文言]
,[売上数量]
,[売上単価]
,[売上金額]
,[店舗売上単価]
,[店舗売上金額]
,[実施日]
,[提供時間CD]
,[食種名]
,[料理名]
,[実施日_売上伝票]
,[提供時間CD_売上伝票]
,[食種名_売上伝票]
,[料理名_売上伝票]
,[小分け行番号]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [SESSIONID]
,:serverName AS [サーバー名]
,[伝票MF].[企業CD]
,[伝票MF].[企業伝票番号]
,[伝票HF].[店舗CD]
,[伝票MF].[企業食材CD]
,[伝票HF].[仕入先CD]
,[伝票HF].[仕入日]
,[伝票MF].[発注数量]
,[伝票MF].[仕入数量]
,[伝票MF].[仕入単価]
,[伝票MF].[仕入金額]
,[伝票MF].[行番号]
,[伝票MF].[業者食材CD]
,[伝票MF].[出荷数量]
,[伝票MF].[店舗仕入単価]
,[伝票MF].[店舗仕入金額]
,ISNULL([伝票MF].[摘要CD], 0)
,ISNULL([伝票MF].[摘要文言], '')
,ISNULL([S_売上伝票MF].[売上数量], 0)
,ISNULL([S_売上伝票MF].[売上単価], 0)
,ISNULL([S_売上伝票MF].[売上金額], 0)
,ISNULL([S_売上伝票MF].[店舗売上単価], 0)
,ISNULL([S_売上伝票MF].[店舗売上金額], 0)
,'' AS [実施日],0 AS [提供時間CD],'' AS [食種名],'' AS [料理名],'' AS [実施日_売上伝票],0 AS [提供時間CD_売上伝票],'' AS [食種名_売上伝票],'' AS [料理名_売上伝票]
,ISNULL([伝票ｻﾌﾞMF].[小分け行番号], 1) AS [小分け行番号]
FROM (
  SELECT *
  FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
  WHERE [企業CD] = :kigyoCode
    AND [企業伝票番号] = :denpyoNo
) AS [伝票HF]
INNER JOIN [S_入出荷予定伝票MF] AS [伝票MF] WITH(NOLOCK)
  ON [伝票HF].[企業CD] = [伝票MF].[企業CD]
  AND [伝票HF].[企業伝票番号] = [伝票MF].[企業伝票番号]
LEFT JOIN [S_入出荷予定伝票ｻﾌﾞMF] AS [伝票ｻﾌﾞMF] WITH(NOLOCK)
  ON [伝票MF].[企業CD] = [伝票ｻﾌﾞMF].[企業CD]
  AND [伝票MF].[企業伝票番号] = [伝票ｻﾌﾞMF].[企業伝票番号]
  AND [伝票MF].[行番号] = [伝票ｻﾌﾞMF].[行番号]
LEFT JOIN [S_売上伝票MF] WITH(NOLOCK)
  ON [伝票MF].[企業CD] = [S_売上伝票MF].[企業CD]
  AND [伝票MF].[企業伝票番号] = [S_売上伝票MF].[企業伝票番号]
  AND [伝票MF].[行番号] = [S_売上伝票MF].[行番号]
SQL;
        if ($isSelectShiireDenpyo) {
            //仕入伝票を参照
            $sql = str_replace(['S_入出荷予定伝票HF', 'S_入出荷予定伝票MF', 'S_入出荷予定伝票ｻﾌﾞMF'], ['S_仕入伝票HF', 'S_仕入伝票MF', 'S_仕入伝票ｻﾌﾞMF'], $sql);
        }

        if ($isSoftMeritUseful) {
            //伝票ｻﾌﾞMFから取得するように変換
            $sql = str_replace(",'' AS [実施日],0 AS [提供時間CD],'' AS [食種名],'' AS [料理名],'' AS [実施日_売上伝票],0 AS [提供時間CD_売上伝票],'' AS [食種名_売上伝票],'' AS [料理名_売上伝票]", ",ISNULL([伝票ｻﾌﾞMF].[実施日],'') AS [実施日],ISNULL([伝票ｻﾌﾞMF].[提供時間CD],0) AS [提供時間CD],ISNULL([伝票ｻﾌﾞMF].[食種名],'') AS [食種名],ISNULL([伝票ｻﾌﾞMF].[料理名],'') AS [料理名],ISNULL([S_売上伝票ｻﾌﾞMF].[実施日],'') AS [実施日_売上伝票],ISNULL([S_売上伝票ｻﾌﾞMF].[提供時間CD],0) AS [提供時間CD_売上伝票], ISNULL([S_売上伝票ｻﾌﾞMF].[食種名],'') AS [食種名_売上伝票],ISNULL([S_売上伝票ｻﾌﾞMF].[料理名],'') AS [料理名_売上伝票]", $sql);
            $sql .= <<<PARTS
LEFT JOIN [S_売上伝票ｻﾌﾞMF] WITH(NOLOCK)
  ON [伝票MF].[企業CD] = [S_売上伝票ｻﾌﾞMF].[企業CD]
  AND [伝票MF].[企業伝票番号] = [S_売上伝票ｻﾌﾞMF].[企業伝票番号]
  AND [伝票MF].[行番号] = [S_売上伝票ｻﾌﾞMF].[行番号]
PARTS;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNo', $denpyoNo);
        //SQL実行
        $stmt->executeSql();

        //・明細リストの取得
        //SQL構築
        $sql = <<<SQL
SELECT
 1 AS [追加済行ﾌﾗｸﾞ]
,[伝票データ].[企業食材CD]
,[伝票データ].[業者食材CD]
,[店舗使用食材一覧].[企業食材名称]
,[店舗使用食材一覧].[規格]
,[伝票データ].[仕入数量]
,[在庫単位].[単位名称] AS [仕入単位]
,[伝票データ].[仕入単価]
,[伝票データ].[仕入金額]
,[伝票データ].[店舗仕入単価]
,[伝票データ].[店舗仕入金額]
,ISNULL([ﾄｰﾎｰ発注単位].[発注単位数], [店舗使用食材一覧].[発注入数]) AS [発注入数]
,[伝票データ].[発注数量]
,ISNULL(RTRIM(LTRIM([ﾄｰﾎｰ発注単位].[発注単位])), [発注単位].[単位名称]) AS [発注単位]
,[伝票データ].[出荷数量]
,[伝票データ].[摘要CD]
,ISNULL([M_摘要名称].[摘要名称], '') AS [摘要名称]
,[伝票データ].[摘要文言]
,[伝票データ].[行番号]
,ISNULL([店舗使用食材一覧].[取扱終了日], '9999/99/99') AS [取扱終了日]
,ISNULL(
 CASE WHEN [店舗使用食材一覧].[新消費税区分開始日] > [伝票データ].[仕入日]
      THEN [店舗使用食材一覧].[消費税区分]
      ELSE [店舗使用食材一覧].[新消費税区分]
 END, 0) AS [消費税区分]
,ISNULL([店舗使用食材一覧].[消費税率区分], 1) AS [消費税率区分]
,[店舗使用食材一覧].[相場品区分]
,[店舗使用食材一覧].[諸口区分]
,[店舗使用食材一覧].[食材ID]
,CASE WHEN ISNULL([店舗使用食材一覧].[消費税率区分], 1) = 0 THEN '軽減' ELSE '' END AS [消費税率区分名称]
,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
 AND [店舗使用食材一覧].[適用開始日_店舗毎] <= [伝票データ].[仕入日] AND [伝票データ].[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
      THEN CASE WHEN [店舗使用食材一覧].[新単価開始日_店舗毎] <=  [伝票データ].[仕入日]
           THEN [店舗使用食材一覧].[本部新売価_店舗毎]
           ELSE [店舗使用食材一覧].[本部旧売価_店舗毎]
      END
      ELSE CASE WHEN [店舗使用食材一覧].[新単価開始日] <=  [伝票データ].[仕入日]
           THEN [店舗使用食材一覧].[本部新売価]
           ELSE [店舗使用食材一覧].[本部旧売価]
      END
 END AS [本部売価]
,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
 AND [店舗使用食材一覧].[適用開始日_店舗毎] <= [伝票データ].[仕入日] AND [伝票データ].[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
    THEN 店舗売価_店舗毎
    ELSE [店舗使用食材一覧].[店舗売価]
 END AS [店舗売価]
,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
 AND [店舗使用食材一覧].[適用開始日_店舗毎] <= [伝票データ].[仕入日] AND [伝票データ].[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
      THEN CASE WHEN [店舗使用食材一覧].[新単価開始日_店舗毎] <=  [伝票データ].[仕入日]
           THEN [店舗使用食材一覧].[店舗新売価]
           ELSE [店舗使用食材一覧].[店舗旧売価]
      END
      ELSE CASE WHEN [店舗使用食材一覧].[新単価開始日] <=  [伝票データ].[仕入日]
           THEN [店舗使用食材一覧].[元店舗旧売価]
           ELSE [店舗使用食材一覧].[元店舗新売価]
      END
 END AS [店舗売価_本部単価連動用]
,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
 AND [店舗使用食材一覧].[適用開始日_店舗毎] <= [伝票データ].[仕入日] AND [伝票データ].[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
      THEN CASE WHEN [店舗使用食材一覧].[新単価開始日_店舗毎] <=  [伝票データ].[仕入日]
           THEN [店舗使用食材一覧].[店舗新単価適用区分_店舗毎]
           ELSE [店舗使用食材一覧].[店舗旧単価適用区分_店舗毎]
      END
      ELSE CASE WHEN [店舗使用食材一覧].[新単価開始日] <=  [伝票データ].[仕入日]
           THEN [店舗使用食材一覧].[店舗新単価適用区分]
           ELSE [店舗使用食材一覧].[店舗旧単価適用区分]
      END
 END AS [店舗単価適用区分_本部単価連動用]
,ISNULL([店舗使用食材一覧].[UP率], 0) AS [UP率]
,ISNULL([店舗使用食材一覧].[UP額], 0) AS [UP額]
,ISNULL([店舗使用食材一覧].[端数処理区分], 2) AS [端数処理区分]
,ISNULL([店舗使用食材一覧].[端数桁数], 3) AS [端数桁数]
,[店舗使用食材一覧].[VM単価の使用判断]
,[店舗使用食材一覧].[伝票明細入力対象区分]
,CASE WHEN [店舗使用食材一覧].[企業食材名称] IS NOT NULL THEN 0 ELSE 1 END AS [食材削除ﾌﾗｸﾞ]
,[伝票データ].[売上数量]
,[伝票データ].[売上単価]
,[伝票データ].[売上金額]
,[伝票データ].[店舗売上単価]
,[伝票データ].[店舗売上金額]
,ISNULL([S_売上伝票MF].[消費税区分], 0) AS [売上_消費税区分]
,ISNULL([S_売上伝票MF].[消費税率区分], 0) AS [売上_消費税率区分]
,ISNULL([伝票MF].[消費税区分], 0) AS [仕入_消費税区分]
,ISNULL([伝票MF].[消費税率区分], 0) AS [仕入_消費税率区分]
,[伝票データ].[実施日]
,[伝票データ].[提供時間CD]
,ISNULL([MNT_提供時間].[提供時間名称], '') AS [提供時間名称]
,[伝票データ].[食種名]
,[伝票データ].[料理名]
,[伝票データ].[実施日_売上伝票] AS [売上_実施日]
,[伝票データ].[提供時間CD_売上伝票] AS [売上_提供時間CD]
,ISNULL([売上_MNT_提供時間].[提供時間名称], '') AS [売上_提供時間名称]
,[伝票データ].[食種名_売上伝票] AS [売上_食種名]
,[伝票データ].[料理名_売上伝票] AS [売上_料理名]
,ISNULL([伝票データ].[小分け行番号], 1) AS [小分け行番号]
,[S_伝票明細備考].[明細備考]
FROM [W_一時保存_伝票データ] AS [伝票データ] WITH(NOLOCK)
LEFT JOIN (
  SELECT 0 AS [企業CD],0 AS [店舗CD],'' AS [企業食材CD],'' AS [開始日],'' AS [終了日],0 AS [仕入先CD],'' AS [企業食材名称],'' AS [規格],'' AS [単価単位],'' AS [発注単位],0 AS [発注入数],0 AS [相場品区分],0 AS [諸口区分],0 AS [FC区分],0 AS [消費税区分],0 AS 新消費税区分,'' AS 新消費税区分開始日,0 AS [消費税率区分],'' AS [新単価開始日],0 AS [元店舗旧売価],0 AS [元店舗新売価],0 AS [本部旧売価],0 AS [本部新売価],0 AS [店舗旧単価適用区分],0 AS [店舗新単価適用区分],0 AS [VM単価の使用判断],0 AS [店舗売価],0 AS [UP率],0 AS [UP額],0 AS [端数処理区分],0 AS [端数桁数],0 AS [食材ID],0 AS [伝票明細入力対象区分],'' AS [取扱終了日]
) AS [店舗使用食材一覧]
ON [店舗使用食材一覧].[企業CD] = [伝票データ].[企業CD]
AND [店舗使用食材一覧].[店舗CD] = [伝票データ].[店舗CD]
AND [店舗使用食材一覧].[企業食材CD] = [伝票データ].[企業食材CD]
AND [店舗使用食材一覧].[開始日] <= [伝票データ].[仕入日]
AND [店舗使用食材一覧].[終了日] > [伝票データ].[仕入日]
AND [店舗使用食材一覧].[仕入先CD] = [伝票データ].[仕入先CD]
LEFT JOIN [S_入出荷予定伝票MF] AS [伝票MF] WITH(NOLOCK)
  ON [伝票MF].[企業CD] = [伝票データ].[企業CD]
  AND [伝票MF].[企業伝票番号] = [伝票データ].[企業伝票番号]
  AND [伝票MF].[行番号] = [伝票データ].[行番号]
LEFT JOIN [M_単位] AS [在庫単位] WITH(NOLOCK)
  ON [店舗使用食材一覧].[単価単位] = [在庫単位].[単位CD]
LEFT JOIN [M_単位] AS [発注単位] WITH(NOLOCK)
  ON [店舗使用食材一覧].[発注単位] = [発注単位].[単位CD]
LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報MF] AS [ﾄｰﾎｰ発注単位] WITH(NOLOCK)
  ON [ﾄｰﾎｰ発注単位].[企業CD] = [伝票MF].[企業CD]
  AND [ﾄｰﾎｰ発注単位].[企業伝票番号] = [伝票MF].[企業伝票番号]
  AND [ﾄｰﾎｰ発注単位].[行番号] = [伝票MF].[行番号]
  AND RTRIM(LTRIM([ﾄｰﾎｰ発注単位].[発注単位])) <> ''
LEFT JOIN [S_売上伝票MF] WITH(NOLOCK)
  ON [S_売上伝票MF].[企業CD] = [伝票データ].[企業CD]
  AND [S_売上伝票MF].[企業伝票番号] = [伝票データ].[企業伝票番号]
  AND [S_売上伝票MF].[行番号] = [伝票データ].[行番号]
LEFT JOIN [M_摘要名称] WITH(NOLOCK)
  ON [M_摘要名称].[企業CD] = [伝票データ].[企業CD]
  AND [M_摘要名称].[仕入先CD] = [伝票データ].[仕入先CD]
  AND [M_摘要名称].[摘要CD] = [伝票データ].[摘要CD]
LEFT JOIN [S_伝票明細備考] WITH(NOLOCK)
  ON [伝票データ].[企業CD] = [S_伝票明細備考].[企業CD]
 AND [伝票データ].[企業伝票番号] = [S_伝票明細備考].[企業伝票番号]
 AND [伝票データ].[行番号] = [S_伝票明細備考].[行番号]
LEFT JOIN [MNT_提供時間] WITH(NOLOCK)
  ON [MNT_提供時間].[企業CD] = [伝票データ].[企業CD]
  AND [MNT_提供時間].[提供時間CD] = [伝票データ].[提供時間CD]
LEFT JOIN [MNT_提供時間] AS [売上_MNT_提供時間] WITH(NOLOCK)
  ON [売上_MNT_提供時間].[企業CD] = [伝票データ].[企業CD]
  AND [売上_MNT_提供時間].[提供時間CD] = [伝票データ].[提供時間CD_売上伝票]
WHERE [伝票データ].[作成日時] = :createDateTime
  AND [伝票データ].[SESSIONID] = :aspitId
  AND [伝票データ].[サーバー名] = :serverName
ORDER BY [伝票データ].[行番号]
SQL;
        if ($isSelectShiireDenpyo) {
            //仕入伝票を参照
            $sql = str_replace('S_入出荷予定伝票MF', 'S_仕入伝票MF', $sql);
        }

        //店舗使用食材サブクエリに変換
        $tenpoUsableShokuzaiSubQuery = $this->getTenpoUsableShokuzaiSubQuery($kigyoCode, $tenpoCode, [
            'kigyo'      => true,
            'shiiresaki' => true,
            'baika'      => true,
            'perTenpo'   => true,
        ]);
        $sql = str_replace("SELECT 0 AS [企業CD],0 AS [店舗CD],'' AS [企業食材CD],'' AS [開始日],'' AS [終了日],0 AS [仕入先CD],'' AS [企業食材名称],'' AS [規格],'' AS [単価単位],'' AS [発注単位],0 AS [発注入数],0 AS [相場品区分],0 AS [諸口区分],0 AS [FC区分],0 AS [消費税区分],0 AS 新消費税区分,'' AS 新消費税区分開始日,0 AS [消費税率区分],'' AS [新単価開始日],0 AS [元店舗旧売価],0 AS [元店舗新売価],0 AS [本部旧売価],0 AS [本部新売価],0 AS [店舗旧単価適用区分],0 AS [店舗新単価適用区分],0 AS [VM単価の使用判断],0 AS [店舗売価],0 AS [UP率],0 AS [UP額],0 AS [端数処理区分],0 AS [端数桁数],0 AS [食材ID],0 AS [伝票明細入力対象区分],'' AS [取扱終了日]", $tenpoUsableShokuzaiSubQuery, $sql);
        $sql = str_replace('店舗売価_店舗毎', $this->getTenpoBaikaPerTenpoByCode($kigyoCode, $tenpoCode, '店舗使用食材一覧', '[伝票データ].[仕入日]'), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        //SQL実行
        $result = $stmt->selectArrayData();
        //6伝票分まで初期値で埋める
        return $result + $this->getDefaultMeisaiData(count($result));
    }

//endregion

//region ヘッダ・明細情報の表示制御用関数群

    /**
     * 固定値設定リストの取得
     *
     * ・参照データ固定。
     *
     * @param string $kigyoCode 企業CD
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFixedSettingList(string $kigyoCode): array
    {
        $this->logger->debug('Tsf050Dao->selectFixedSettingList：固定値設定リストの取得');
        $settingList = [];

        //消費税率・新消費税開始日取得
        $dao = new MControlDao($this->info);
        $result = $dao->selectData();
        $settingList['oldTaxRate'] = $result['旧消費税率'];
        $settingList['newTaxRate'] = $result['新消費税率'];
        $settingList['newTaxStartDate'] = $result['新消費税開始日'];
        $settingList['oldReducedTaxRate'] = $result['旧軽減税率'];
        $settingList['newReducedTaxRate'] = $result['新軽減税率'];
        $settingList['reducedTaxRateStartDate'] = $result['軽減税率開始日'];

        //M_発注ｺﾝﾛﾄｰﾙの取得
        $result = $this->selectHacchuControlData($kigyoCode);
        $settingList['isSoftMeritUseful'] = $result['ｿﾌﾒﾘ使用ﾌﾗｸﾞ'];
        $settingList['usefulDateUseKubun'] = !$result['ｿﾌﾒﾘ使用ﾌﾗｸﾞ'] ? $result['使用日利用区分'] : '0';
        $settingList['default_usefulDay'] = $result['使用日初期値'];
        $settingList['kowakeInputUseKubun'] = $result['小分け入力利用区分'];

        //M_在庫ｺﾝﾄﾛｰﾙの取得（決算日、月度ﾌﾗｸﾞも一緒に取得）
        $settingList['zaikoShime'] = $this->selectMZaikoControl($kigyoCode);

        //備考リスト取得
        $settingList['remarksList'] = $this->selectRemarksList($kigyoCode);

        //提供時間リストの取得
        $settingList['provideTimeList'] = [];
        if ($settingList['isSoftMeritUseful']) {
            $settingList['provideTimeList'] = $this->selectProvideTimeList($kigyoCode);
        }

        return $settingList;
    }

    /**
     * M_発注ｺﾝﾄﾛｰﾙ取得
     *
     * @param string $kigyoCode 企業CD
     * @return array 取得データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectHacchuControlData(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [ｿﾌﾒﾘ使用ﾌﾗｸﾞ]
 ,[使用日利用区分]
 ,ISNULL(CONVERT(VARCHAR,[使用日初期値]), '') AS [使用日初期値]
 ,[小分け入力利用区分]
FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //デフォルト値を返す
            return [
                'ｿﾌﾒﾘ使用ﾌﾗｸﾞ'      => '0',
                '使用日利用区分'    => '0',
                '使用日初期値'      => '',
                '小分け入力利用区分' => '0',
            ];
        }
    }

    /**
     * M_在庫ｺﾝﾄﾛｰﾙの取得
     *
     * ・M_在庫ｺﾝﾄﾛｰﾙの締年月度+1ヶ月開始日を取得
     * ・M_在庫ｺﾝﾄﾛｰﾙの締年月度+2ヶ月終了日を取得
     * ・在庫締済、買掛締済チェック用に決算日、月度ﾌﾗｸﾞも取得する。
     * ・締年月が設定なしの場合、[]を返す。
     *
     * @param string $kigyoCode 企業CD
     * @return array [締年月, 在庫締開始日, 在庫締終了日, 決算日, 月度ﾌﾗｸﾞ]
     * @throws AspitDatabaseException
     */
    private function selectMZaikoControl(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  ISNULL([M_在庫ｺﾝﾄﾛｰﾙ].[締年月], '') AS [getsudo]
 ,CASE WHEN [M_在庫ｺﾝﾄﾛｰﾙ].[締年月] > ''
       THEN LEFT(dbo.fn_GetGetsudoHanni2(
                   LEFT(CONVERT(VARCHAR, DATEADD(M, 1, [M_在庫ｺﾝﾄﾛｰﾙ].[締年月] + '/01'), 111), 7)
                 , [M_企業].[決算日]
                 , [M_企業].[月度ﾌﾗｸﾞ]
            ), 10)
       ELSE ''
  END AS [dateFrom]
 ,CASE WHEN [M_在庫ｺﾝﾄﾛｰﾙ].[締年月] > ''
     THEN RIGHT(dbo.fn_GetGetsudoHanni2(
                   LEFT(CONVERT(VARCHAR, DATEADD(M, 2, [M_在庫ｺﾝﾄﾛｰﾙ].[締年月] + '/01'), 111), 7)
                 , [M_企業].[決算日]
                 , [M_企業].[月度ﾌﾗｸﾞ]
            ), 10)
       ELSE ''
  END AS [dateTo]
 ,[M_企業].[決算日] AS [kessanDay]
 ,[M_企業].[月度ﾌﾗｸﾞ] AS [getsudoFlag]
FROM [M_在庫ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
INNER JOIN [M_企業] WITH(NOLOCK)
  ON [M_企業].[企業CD] = [M_在庫ｺﾝﾄﾛｰﾙ].[企業CD]
WHERE [M_在庫ｺﾝﾄﾛｰﾙ].[企業CD] = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        try {
            $result = $stmt->selectFirstRow();
            if ($result['getsudo'] === '') {
                //設定なし：エラー画面を表示
                return [];
            }
            return $result;

        } catch (AspitNoRecordException $e) {
            //(js)範囲チェックを行わない（空文字の場合、チェック処理を飛ばす）
            return [
                'getsudo'     => '',
                'dateFrom'    => '',
                'dateTo'      => '',
                'kessanDay'   => '',
                'getsudoFlag' => '',
            ];
        }
    }

    /**
     * 備考リストの取得
     *
     * ・空文字の場合、' '（スペース）にしないと正しくセレクトに表示されない。
     *
     * @param string $kigyoCode
     * @return array 備考リスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectRemarksList(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  CASE WHEN [備考文言] > '' THEN [備考文言] ELSE ' ' END AS [備考文言]
 ,[備考名称]
FROM [M_備考名称] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectKeyValueData();
    }

    /**
     * 提供時間リストを取得
     *
     * @param string $kigyoCode 企業CD
     * @return array 提供時間リスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectProvideTimeList(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [提供時間CD]
 ,[提供時間名称]
FROM [MNT_提供時間] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return ['0' => '無し'] + $stmt->selectKeyValueData();
    }

    /**
     * 変動値設定リストの取得
     *
     * @param Tsf050RequestData $requestData 引継値
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectVariableSettingListByRequestData(Tsf050RequestData $requestData): array
    {
        return $this->selectVariableSettingList($requestData->kigyoCode(), $requestData->tenpoCode(), $requestData->shiiresakiCode(), $requestData->isModify());
    }

    /**
     * 変動値設定リストの取得
     *
     * ・検索条件のセレクトボックスの値によって取得値が変わる。
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $shiiresakiCode 仕入先CD
     * @param bool   $isModify       伝票訂正遷移の場合true
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectVariableSettingList(string $kigyoCode, string $tenpoCode, string $shiiresakiCode, bool $isModify): array
    {
        $this->logger->debug('Tsf050Dao->selectVariableSettingList：変動値設定リストの取得');
        $settingList = [];

        //FC区分の取得
        $settingList['fcKubun'] = $this->selectFCKubun($kigyoCode, $tenpoCode);

        //M_企業仕入先の取得
        $result = $this->selectKigyoShiiresakiForCalculate($kigyoCode, $shiiresakiCode);
        $settingList['shimeDay'] = $result['締日'];
        $settingList['sumHasuShori'] = $result['合計端数処理区分'];
        $settingList['sumHasuDigit'] = $result['合計端数桁数'];
        $settingList['taxHasuShori'] = $result['消費税端数処理区分'];
        $settingList['taxHasuDigit'] = $result['消費税端数桁数'];
        $settingList['taxCalculateMethod'] = $result['消費税計算方法区分'];
        $settingList['taxCalculateSwitchGetsudo'] = $result['消費税計算方法切替月度'];

        //買掛締年月日の取得
        $settingList['kaikakeShimeDate'] = $this->selectKaikakeShimeDate($kigyoCode, $shiiresakiCode);

        //M_摘要管理の取得
        $result = $this->selectRemarksAndSummaryUseKubun($kigyoCode, $shiiresakiCode);
        $settingList['summaryUseKubun'] = $isModify ? $result['摘要区分'] : '0';
        $settingList['remarksUseKubun'] = $result['備考区分'];

        return $settingList;
    }

    /**
     * FC区分取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string FC区分
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectFCKubun(string $kigyoCode, string $tenpoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [FC区分]
FROM [M_店舗] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [店舗CD] = :tenpoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //デフォルト値
            return '0';
        }
    }

    /**
     * M_企業仕入先取得
     *
     * ・合計端数処理区分～消費税計算方法区分・・・金額計算で利用する。
     *
     * @param string $kigyoCode      企業CD
     * @param string $shiiresakiCode 仕入先CD
     * @return array 取得データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectKigyoShiiresakiForCalculate(string $kigyoCode, $shiiresakiCode): array
    {
        if (empty($shiiresakiCode)) {
            //選択無しの場合、デフォルト値を返す
            return [
                '締日'                   => '99',
                '合計端数処理区分'       => '0',
                '合計端数桁数'           => '1',
                '消費税端数処理区分'     => '0',
                '消費税端数桁数'         => '1',
                '消費税計算方法区分'     => '1',
                '消費税計算方法切替月度' => '2019/10',
            ];
        }

        //SQL構築
        $sql = <<<SQL
SELECT
  [締日]
 ,[合計端数処理区分]
 ,[合計端数桁数]
 ,[消費税端数処理区分]
 ,[消費税端数桁数]
 ,[消費税計算方法区分]
 ,[消費税計算方法切替月度]
FROM [M_企業仕入先] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [仕入先CD] = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 買掛締年月日の最大値の取得処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $shiiresakiCode 仕入先CD
     * @return string 買掛締年月日の最大値（決算日・月度ﾌﾗｸﾞ考慮済）
     * @throws AspitDatabaseException
     */
    private function selectKaikakeShimeDate(string $kigyoCode, string $shiiresakiCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
 CASE WHEN RIGHT([VK_買掛制御日].[買掛締年月日], 2) = '99'
      THEN RIGHT(dbo.fn_GetGetsudoHanni2(
                  LEFT([VK_買掛制御日].[買掛締年月日], 7)
                , [M_企業仕入先].[締日]
                , 1
           ), 10)
      ELSE [VK_買掛制御日].[買掛締年月日]
 END AS [買掛締年月日]
FROM [VK_買掛制御日] WITH(NOLOCK)
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [M_企業仕入先].[企業CD] = [VK_買掛制御日].[企業CD]
  AND [M_企業仕入先].[仕入先CD] = [VK_買掛制御日].[仕入先CD]
WHERE [VK_買掛制御日].[企業CD] = :kigyoCode
  AND [VK_買掛制御日].[仕入先CD] = :shiiresakiCode
ORDER BY
  [買掛締年月日] DESC
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //設定なし
            return '';
        }
    }

    /**
     * 備考・摘要区分の取得
     *
     * @param string $kigyoCode      企業CD
     * @param string $shiiresakiCode 仕入先CD
     * @return array
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectRemarksAndSummaryUseKubun(string $kigyoCode, string $shiiresakiCode): array
    {
        //デフォルト値
        $list = [
            '摘要区分' => '0',
            '備考区分' => '0',
        ];
        if (empty($shiiresakiCode)) {
            //選択無しの場合、デフォルト値を返す
            return $list;
        }

        //SQL構築
        $sql = <<<SQL
SELECT
  [摘要区分]
 ,[備考区分]
FROM [M_摘要管理] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [仕入先CD] = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        try {
            $result = $stmt->selectFirstRow();
            $list['摘要区分'] = $result['摘要区分'];
            $list['備考区分'] = $result['備考区分'];
        } catch (AspitNoRecordException $e) {
            //デフォルト値を採用
        }
        return $list;
    }

    //endregion

    //region 確定処理用関数群
    /**
     * 仕入伝票の存在チェック
     *
     * @param Tsf050RequestData $requestData
     * @return bool 仕入伝票が存在する場合True
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsShiireDenpyo(Tsf050RequestData $requestData): bool
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [S_仕入伝票HF] WITH(NOLOCK)
 WHERE [企業CD]       = :kigyoCode
   AND [企業伝票番号] = :denpyoNo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('denpyoNo', $requestData->denpyoNo());
        //１次元配列取得用
        return $stmt->selectExistData();
    }

    /**
     * マスタデータ存在チェック
     *
     * resultTypeについて
     * 'success'：処理続行可能。
     * 'back'   ：処理を中断。画面表示はそのままエラーメッセージを表示し、続けての操作が可能。
     * 'error'  ：処理を中断。画面操作ではエラーを解決できないため、明細やコマンドを非表示化して続けての操作も不可能。
     *
     * @param Tsf050RequestData $requestData 画面引継値
     * @return array                         [
     *                                       'resultType'    => 'success' or 'back' or 'error',
     *                                       'resultMessage' => メッセージ,
     *                                       ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsMasterData(Tsf050RequestData $requestData): array
    {
        $resultType = 'success';
        $resultMessage = '';
        try {
            //M_企業
            $masterName = '企業';
            $dao = new MKigyoDao($this->info);
            if (!$dao->selectExistData($requestData->kigyoCode())) {
                throw new AspitNoRecordException();
            }

            //M_店舗
            $masterName = '店舗';
            $dao = new MTenpoDao($this->info);
            if (!$dao->selectExistData($requestData->kigyoCode(), $requestData->tenpoCode())) {
                throw new AspitNoRecordException();
            }

            //M_部門（部門指定なしの場合はチェック不要）
            if ($requestData->bumonCode() !== '0') {
                $masterName = '部門';
                if (!$this->selectExistsBumon($requestData->kigyoCode(), $requestData->tenpoCode(), $requestData->bumonCode())) {
                    throw new AspitNoRecordException();
                }
            }

            //M_仕入先
            $masterName = '仕入先';
            if (!$this->selectExistsShiiresaki($requestData->shiiresakiCode())) {
                throw new AspitNoRecordException();
            }

            //M_科目（科目指定なしの場合はチェック不要）
            if ($requestData->kamokuCode() !== '0') {
                $masterName = '科目';
                if (!$this->selectExistsKamoku($requestData->kigyoCode(), $requestData->kamokuCode())) {
                    throw new AspitNoRecordException();
                }
            }
        } catch (AspitNoRecordException $e) {
            $resultType = 'error';
            $resultMessage = "{$masterName}マスタに必要なデータが存在しませんでした";
        }
        return compact('resultType', 'resultMessage');
    }

    /**
     * 部門マスタ存在チェック
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param string $bumonCode 部門CD
     * @return bool 部門が存在すればTrue
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectExistsBumon(string $kigyoCode, string $tenpoCode, string $bumonCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [M_部門] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [部門CD] = :bumonCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('bumonCode', $bumonCode);
        return $stmt->selectExistData();
    }

    /**
     * 仕入先マスタ存在チェック
     *
     * @param string $shiiresakiCode 仕入先CD
     * @return bool 仕入先が存在すればTrue
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectExistsShiiresaki(string $shiiresakiCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [M_仕入先] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        return $stmt->selectExistData();
    }

    /**
     * 科目マスタ存在チェック
     *
     * @param string $kigyoCode  企業CD
     * @param string $kamokuCode 科目CD
     * @return bool 科目が存在すればTrue
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectExistsKamoku(string $kigyoCode, string $kamokuCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [M_科目] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [科目CD] = :kamokuCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('kamokuCode', $kamokuCode);
        return $stmt->selectExistData();
    }

    /**
     * 新規伝票登録時、一旦 0 で登録した企業伝票番号を実際に登録する値に更新する
     *
     * @param Tsf050RequestData $requestData 画面引継値
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateDenpyoNumberForCalculateTax(Tsf050RequestData $requestData): int
    {
        $return = 0;
        $aspitSession = $this->getAspitSession();
        //SQL構築(HF)
        $sql = <<<SQL
UPDATE [W_消費税計算_伝票単位HF]
   SET [IN_企業伝票番号] = :denpyoNo
 WHERE [作成日時]        = :createDateTime
   AND [AspitID]         = :aspitId
   AND [IN_企業CD]       = :kigyoCode
   AND [IN_企業伝票番号] = 0
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('denpyoNo', $requestData->denpyoNo());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $return += $stmt->executeSql();

        //SQL構築(MF)
        $sql = <<<SQL
UPDATE [W_消費税計算_伝票単位MF]
   SET [IN_企業伝票番号] = :denpyoNo
 WHERE [作成日時]        = :createDateTime
   AND [AspitID]         = :aspitId
   AND [IN_企業CD]       = :kigyoCode
   AND [IN_企業伝票番号] = 0
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('denpyoNo', $requestData->denpyoNo());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $return += $stmt->executeSql();

        return $return;
    }

    /**
     * 食材データチェック
     *
     * @param Tsf050RequestData $requestData 画面引継値
     * @return array                         [
     *                                       'resultType'    => 'success' or 'back' or 'error',
     *                                       'resultMessage' => メッセージ,
     *                                       ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectErrorShokuzaiList(Tsf050RequestData $requestData): array
    {
        $resultType = 'success';
        $resultMessage = '';
        $updatedInfoMessage = '';
        $errorMessageList = [];
        $infoMessageList = [];

        //明細データに対応する食材データリストの取得
        $shokuzaiDataList = $this->selectShokuzaiDataList($requestData);
        //引継値に含まれない情報を抽出した食材データから明細データにセット
        $requestData->setMeisaiDataList($shokuzaiDataList);

        //使用可否チェック
        $checkPhase = 'usable';
        foreach ($requestData->meisaiDataList() as $rowNumber => $meisaiData) {
            $isOK = false;
            //明細データの食材と取得した食材を比較
            foreach ($shokuzaiDataList as $data) {
                if ($meisaiData['kigyoShokuzaiCode'] === $data['企業食材CD']) {
                    //一致する食材があるので、その明細行はチェックＯＫ
                    $isOK = true;
                    break;
                }
            }
            if (!$isOK) {
                //一致する食材が無いのでエラー
                $resultType = 'error';
                $errorMessageList[] = "食材CD：{$meisaiData['kigyoShokuzaiCode']}    食材名称：{$meisaiData['kigyoShokuzaiName']}";
            }
        }

        //[M_企業仕入先] 設定データの取得
        $kigyoShiiresakiData = $this->selectKigyoShiiresakiData($requestData);

        if (!$errorMessageList) {
            //単価チェック
            $checkPhase = 'tanka';
            if ($requestData->isModify()) {
                //伝票訂正、または差分・返品伝票登録の場合
                foreach ($requestData->meisaiDataList() as $rowNumber => $meisaiData) {
                    if ($meisaiData['shokuchiKubun'] !== '1' && $meisaiData['soubahinKubun'] !== '2') {
                        //相場品でなければチェックが必要
                        if ($kigyoShiiresakiData['伝票単価制御区分'] === '0') {
                            //承認済み単価のみ許可の場合、仕入伝票（未検品時は入出荷予定伝票）に登録済みの単価もチェックＯＫ
                            $honbuTankaList = [
                                $shokuzaiDataList[$rowNumber - 1]['本部売価'],
                                $shokuzaiDataList[$rowNumber - 1]['仕入単価'],
                            ];
                            $tenpoTankaList = [
                                $shokuzaiDataList[$rowNumber - 1]['店舗売価'],
                                $shokuzaiDataList[$rowNumber - 1]['店舗仕入単価'],
                            ];
                            if (!in_array($meisaiData['honbuTanka'], $honbuTankaList) || !in_array($meisaiData['tenpoTanka'], $tenpoTankaList)) {
                                $resultType = 'back';
                                $errorMessageList[] = "{$rowNumber}行目    食材CD：{$meisaiData['kigyoShokuzaiCode']}    食材名称：{$meisaiData['kigyoShokuzaiName']}";
                            }
                        }
                        //マスタ単価と入力値が異なっていれば、完了画面で警告表示（上述の処理で既にエラーの場合、そちらが優先される）
                        if ($meisaiData['honbuTanka'] != $shokuzaiDataList[$rowNumber - 1]['本部売価'] || $meisaiData['tenpoTanka'] != $shokuzaiDataList[$rowNumber - 1]['店舗売価']) {
                            $infoMessageList[] = "{$rowNumber}行目    食材CD：{$meisaiData['kigyoShokuzaiCode']}    食材名称：{$meisaiData['kigyoShokuzaiName']}";
                        }
                    }
                }
            } else {
                //新規伝票登録の場合
                foreach ($requestData->meisaiDataList() as $rowNumber => $meisaiData) {
                    if ($meisaiData['shokuchiKubun'] !== '1' && $meisaiData['soubahinKubun'] !== '2') {
                        //相場品でなければチェックが必要
                        foreach ($shokuzaiDataList as $shokuzaiData) {
                            if ($meisaiData['kigyoShokuzaiCode'] === $shokuzaiData['企業食材CD']) {
                                if ($meisaiData['honbuTanka'] != $shokuzaiData['本部売価'] || $meisaiData['tenpoTanka'] != $shokuzaiData['店舗売価']) {
                                    if ($kigyoShiiresakiData['伝票単価制御区分'] === '0') {
                                        //承認済み単価のみ許可
                                        $resultType = 'back';
                                        $errorMessageList[] = "{$rowNumber}行目    食材CD：{$meisaiData['kigyoShokuzaiCode']}    食材名称：{$meisaiData['kigyoShokuzaiName']}";
                                    } else {
                                        //未承認単価も許可
                                        $infoMessageList[] = "{$rowNumber}行目    食材CD：{$meisaiData['kigyoShokuzaiCode']}    食材名称：{$meisaiData['kigyoShokuzaiName']}";
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }


        if (!$errorMessageList) {
            //出荷確定、違算チェック
            $checkPhase = 'fixed';

            //消費税計算処理のための情報登録（新規伝票登録時、伝票番号は一旦 0 として登録される）
            $this->insertWTaxCalculate($requestData, DenpyoTypeKubun::NYUSHUKKA);
            $this->insertWTaxCalculate($requestData, DenpyoTypeKubun::SHIIRE);
            //消費税計算（ストアド）
            $this->executePWTaxCalculate($requestData->nowDateTime());
            //OUT_店舗伝票合計金額のNULLチェック
            if ($this->selectExistsIsNullOutTenpoDenpyoSummaryKingaku($requestData->nowDateTime())) {
                throw new AspitDatabaseException('店舗伝票合計金額が正しくないため登録できません', CODE_COMMAND_ERROR);
            }

            if ($requestData->isModify() || $kigyoShiiresakiData['伝票制御区分'] !== '0' || $kigyoShiiresakiData['伝票検品制御区分'] !== '0') {
                //新規伝票登録でない または 伝票制御区分、伝票検品制御区分のいずれかが制御無し以外である 場合、チェック実施
                $denpyoIsanData = $this->selectDenpyoIsanData($requestData);
                if (!$denpyoIsanData) {
                    if ($kigyoShiiresakiData['検品制御区分'] === '1') {
                        //売上伝票が存在しない かつ 検品制御区分 = 1（未出荷時は検品不可）の場合
                        $resultType = 'back';
                        $errorMessageList[] = "この伝票は仕入先が出荷確定していない為検品できません。";
                    }
                } else {
                    //売上伝票が存在する場合、決算日と月度フラグの取得
                    $MKigyoDao = new MKigyoDao($this->info);
                    try {
                        $kigyoData = $MKigyoDao->selectByKigyoCode($requestData->kigyoCode());
                    } catch (AspitNoRecordException $e) {
                        throw new AspitDatabaseUnexpectedException();
                    }
                    //画面引継値の精算仕入日と、取得した売上日からそれぞれ月度開始日を求める
                    $seisanGetsudo = $this->getGetsudo($requestData->seisanShiireDate(), $kigyoData['決算日'], $kigyoData['月度ﾌﾗｸﾞ']);
                    $uriageGetsudo = $this->getGetsudo($denpyoIsanData['売上日'], $kigyoData['決算日'], $kigyoData['月度ﾌﾗｸﾞ']);
                    if ($kigyoShiiresakiData['伝票制御区分'] === '2' || $kigyoShiiresakiData['伝票制御区分'] === '3') {
                        //伝票制御区分が双方伝票確定時の場合
                        if ($denpyoIsanData['違算フラグ'] === '1') {
                            $resultType = 'back';
                            $errorMessageList[] = "この伝票は違算が発生する為確定することができません。";
                            $errorMessageList[] = "金額を確認してください。";
                        } elseif ($seisanGetsudo !== $uriageGetsudo) {
                            $resultType = 'back';
                            $errorMessageList[] = "この伝票は違算が発生する為確定できません。";
                            $errorMessageList[] = "精算仕入日を確認してください。";
                        }
                    }
                }
            }
        }

        //エラーメッセージ生成
        if ($errorMessageList) {
            switch ($checkPhase) {
                case 'usable':  //使用可否チェック
                    $updatedInfoMessage = implode("\n", $errorMessageList);
                    $updatedInfoMessage .= "\nは、指定の店舗、仕入先では使用できません。";
                    break;
                case 'tanka':   //単価チェック
                    $resultMessage = "承認済み単価のみ登録および修正可能です。\n";
                    $resultMessage .= "※以下、承認済み単価でない食材\n";
                    $resultMessage .= implode("\n", $errorMessageList);
                    break;
                case 'fixed':   //出荷確定、違算チェック
                    $resultMessage = implode("\n", $errorMessageList);
            }
        } else if ($infoMessageList) {
            //infoMessageは単価チェック以外ありえない
            $resultMessage = "\n※入力された食材単価はマスタ単価と異なっています。\n";
            $resultMessage .= "必要に応じて修正を行ってください。\n";
            $updatedInfoMessage = implode("\n", $infoMessageList);
        }

        return compact('resultType', 'resultMessage', 'updatedInfoMessage');
    }

    /**
     * Rev.20.8.12 イートアンド企業移行対応
     * 旧企業終了後、旧企業店舗から or 新企業開始前、新企業店舗から伝票登録ができないようにする。
     * 移行完了後、[MNT_イートアンド移行店舗情報] テーブル削除時に合わせてこのロジックも削除すること。
     *
     * resultTypeについて
     * 'success'：処理続行可能。
     * 'back'   ：処理を中断。画面表示はそのままエラーメッセージを表示し、続けての操作が可能。
     * 'error'  ：処理を中断。画面操作ではエラーを解決できないため、明細やコマンドを非表示化して続けての操作も不可能。
     *
     * @param Tsf050RequestData $requestData 画面引継値
     * @return array                         [
     *                                       'resultType'    => 'success' or 'back' or 'error',
     *                                       'resultMessage' => メッセージ,
     *                                       ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsCheckForEatAnd(Tsf050RequestData $requestData): array
    {
        $resultType = 'success';
        $resultMessage = '';

        //SQL構築
        $sql = <<<SQL
SELECT 1 AS 結果コード
      ,[MNT_イートアンド移行店舗情報].[旧企業終了日] AS 結果日付
  FROM [MNT_イートアンド移行店舗情報] WITH(NOLOCK)
 WHERE [旧企業CD]     = :kigyoCode_1
   AND [旧店舗CD]     = :tenpoCode_1
   AND [旧企業終了日] < :seisanShiireDate_1
 UNION ALL
SELECT 2 AS 結果コード
      ,[MNT_イートアンド移行店舗情報].[新企業開始日] AS 結果日付
  FROM [MNT_イートアンド移行店舗情報] WITH(NOLOCK)
 WHERE [新企業CD]     = :kigyoCode_2
   AND [新店舗CD]     = :tenpoCode_2
   AND [新企業開始日] > :seisanShiireDate_2
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $requestData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_2', $requestData->kigyoCode());
        $stmt->bindIntValue('tenpoCode_1', $requestData->tenpoCode());
        $stmt->bindIntValue('tenpoCode_2', $requestData->tenpoCode());
        $stmt->bindStrValue('seisanShiireDate_1', $requestData->seisanShiireDate());
        $stmt->bindStrValue('seisanShiireDate_2', $requestData->seisanShiireDate());
        try {
            $result = $stmt->selectFirstRow();
            $resultType = 'back';
            $tempDate = date_create_immutable($result['結果日付'])->format(DateTimeUtility::DATE_JP);
            switch ($result['結果コード']) {
                case '1':
                    //旧企業終了日より後に、旧企業店舗からの伝票登録
                    $resultMessage = "移行元企業店舗の場合、精算仕入日が $tempDate より後の伝票は登録できません。";
                    break;
                default:
                    //新企業開始日より前に、新企業店舗からの伝票登録
                    $resultMessage = "移行先企業店舗の場合、精算仕入日が $tempDate より前の伝票は登録できません。";
            }
        } catch (AspitNoRecordException $e) {
            //レコード無しはチェックＯＫ
        }
        return compact('resultType', 'resultMessage');
    }

    /**
     * 店舗使用食材データ の取得
     *
     * @param Tsf050RequestData $requestData 画面引継値
     * @return array 食材データリスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectShokuzaiDataList(Tsf050RequestData $requestData): array
    {
        //参照するテーブル名の決定
        if ($requestData->isSelectShiireDenpyo()) {
            $tableName = '[S_仕入伝票MF]';
            $tenpoTankaColName = '[店舗仕入単価]';
            $tankaColName = '[仕入単価]';
        } else {
            $tableName = '[S_入出荷予定伝票MF]';
            $tenpoTankaColName = '[店舗仕入単価]';
            $tankaColName = '[仕入単価]';
        }
        $parameterInfoList = new ParameterInfoList();
        $sql = <<<PARTS
SELECT
       店舗使用食材.[企業食材CD]
      ,店舗使用食材.[企業食材名称]
      ,店舗使用食材.[業者食材CD]
      ,店舗使用食材.[諸口区分]
      ,店舗使用食材.[相場品区分]
      ,CASE WHEN 店舗使用食材.[新消費税区分開始日] > :shiireDate_01
            THEN 店舗使用食材.[消費税区分] ELSE 店舗使用食材.[新消費税区分]
       END AS 消費税区分
      ,店舗使用食材.[消費税率区分]
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= 基準日.[基準日] AND 基準日.[基準日] <= 店舗使用食材.[適用終了日_店舗毎]
            THEN CASE WHEN 店舗使用食材.[新単価開始日_店舗毎] <= :shiireDate_05
                 THEN 店舗使用食材.[本部新売価_店舗毎]
                 ELSE 店舗使用食材.[本部旧売価_店舗毎]
            END
            ELSE CASE WHEN 店舗使用食材.[新単価開始日] <= :shiireDate_02
                 THEN 店舗使用食材.[本部新売価]
                 ELSE 店舗使用食材.[本部旧売価]
            END
       END AS 本部売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= 基準日.[基準日] AND 基準日.[基準日] <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗売価_店舗毎
            ELSE 店舗使用食材.[店舗売価]
       END AS 店舗売価
PARTS;
        $sql = str_replace('店舗売価_店舗毎', $this->getTenpoBaikaPerTenpoByCode($requestData->kigyoCode(), $requestData->tenpoCode()), $sql);

        $parameterInfoList->addStrValue('shiireDate_01', $requestData->shiireDate());
        $parameterInfoList->addStrValue('shiireDate_02', $requestData->shiireDate());
        $parameterInfoList->addStrValue('shiireDate_05', $requestData->shiireDate());

        if ($requestData->isModify()) {
            $sql .= <<<PARTS
      ,[伝票MF].{$tenpoTankaColName} AS 店舗仕入単価
      ,[伝票MF].{$tankaColName} AS 仕入単価
PARTS;
        } else {
            $sql .= <<<PARTS
      ,0 AS 店舗仕入単価
      ,0 AS 仕入単価
PARTS;
        }

        //店舗使用食材サブクエリ
        $tenpoShokuzaiUsableSubQuery = $this->getTenpoUsableShokuzaiSubQuery($requestData->kigyoCode(), $requestData->tenpoCode(), [
            'kigyo'      => true,
            'shiiresaki' => true,
            'baika'      => true,
            'perTenpo'   => true,
        ]);
        $sql .= <<<PARTS
  FROM ({$tenpoShokuzaiUsableSubQuery}) AS 店舗使用食材
PARTS;
        if ($requestData->isModify()) {
            $sql .= <<<PARTS
  LEFT JOIN {$tableName} AS [伝票MF] WITH(NOLOCK)
    ON [伝票MF].[企業CD]     = 店舗使用食材.[企業CD]
   AND [伝票MF].[業者食材CD] = 店舗使用食材.[業者食材CD]
PARTS;
        }

        // 店舗売価取得用の基準日項目
        $sql .= <<<PARTS
  CROSS JOIN (SELECT :shiireDate_06 AS 基準日) AS 基準日
PARTS;
        $parameterInfoList->addStrValue('shiireDate_06', $requestData->shiireDate());

        $sql .= <<<PARTS
 WHERE 店舗使用食材.[企業CD]   = :kigyoCode
   AND 店舗使用食材.[店舗CD]   = :tenpoCode
   AND 店舗使用食材.[仕入先CD] = :shiiresakiCode
   AND 店舗使用食材.[開始日]  <= :shiireDate_03
   AND 店舗使用食材.[終了日]   > :shiireDate_04
PARTS;
        $parameterInfoList->addIntValue('kigyoCode', $requestData->kigyoCode());
        $parameterInfoList->addIntValue('tenpoCode', $requestData->tenpoCode());
        $parameterInfoList->addIntValue('shiiresakiCode', $requestData->shiiresakiCode());
        $parameterInfoList->addStrValue('shiireDate_03', $requestData->shiireDate());
        $parameterInfoList->addStrValue('shiireDate_04', $requestData->shiireDate());

        if ($requestData->isModify()) {
            $sql .= <<<PARTS
   AND [伝票MF].[企業伝票番号] = :denpyoNo
PARTS;
            if ($requestData->isHenpinOrDiffer()) {
                //差分伝票作成、または返品伝票作成の場合、返品元伝票番号
                $parameterInfoList->addIntValue('denpyoNo', $requestData->motoDenpyoNo());
            } else {
                //上記以外の場合、企業伝票番号
                $parameterInfoList->addIntValue('denpyoNo', $requestData->denpyoNo());
            }
        }

        $temp = [];
        foreach ($requestData->meisaiDataList() as $rowNumber => $meisaiData) {
            if ($meisaiData['kigyoShokuzaiCode'] !== '') {
                $temp[] = ":kigyoShokuzaiCode_{$rowNumber}";
                $parameterInfoList->addStrValue("kigyoShokuzaiCode_{$rowNumber}", $meisaiData['kigyoShokuzaiCode']);
            }
        }
        if ($temp) {
            $temp = implode(',', $temp);
            $sql .= <<<PARTS
   AND 店舗使用食材.[企業食材CD] IN ({$temp})
PARTS;
        }

        if ($requestData->isModify()) {
            $sql .= <<<PARTS
 ORDER BY [伝票MF].[行番号]
PARTS;
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->selectArrayData();
    }

    /**
     * 伝票制御区分、伝票単価制御区分 の取得
     *
     * @param Tsf050RequestData $requestData 画面引継値
     * @return array マスタ設定データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectKigyoShiiresakiData(Tsf050RequestData $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [伝票制御区分]
      ,[検品制御区分]
      ,[伝票単価制御区分]
      ,[締日]
  FROM [M_企業仕入先] WITH(NOLOCK)
 WHERE [企業CD]   = :kigyoCode
   AND [仕入先CD] = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('shiiresakiCode', $requestData->shiiresakiCode());
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * W_消費税計算_伝票単位の登録処理
     *
     * @param Tsf050RequestData $requestData     画面引継値
     * @param string            $denpyoTypeKubun 伝票種類区分
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function insertWTaxCalculate(Tsf050RequestData $requestData, string $denpyoTypeKubun): int
    {
        $aspitSession = $this->info->getAspitSession();
        //新規伝票登録時、新しい伝票番号が未取得なので一旦 0 として登録する
        $denpyoNo = $requestData->isDenpyoRegister() ? '0' : $requestData->denpyoNo();

        //SQL構築（HF）
        $sql = <<<SQL
INSERT INTO [W_消費税計算_伝票単位HF]
       (
        [作成日時]
       ,[AspitID]
       ,[IN_伝票種類区分]
       ,[IN_企業CD]
       ,[IN_企業伝票番号]
       ,[IN_店舗CD]
       ,[IN_部門CD]
       ,[IN_仕入先CD]
       ,[IN_仕入先営業所CD]
       ,[IN_科目CD]
       ,[IN_基準日]
       ,[IN_伝票区分]
       ,[IN_返品元年月]
       ,[IN_旧税率フラグ]
       ,[IN_M企業仕入先_締日]
       ,[IN_M企業仕入先_消費税端数桁数]
       ,[IN_M企業仕入先_消費税端数処理区分]
       ,[IN_M企業仕入先_合計端数桁数]
       ,[IN_M企業仕入先_合計端数処理区分]
       ,[IN_M企業仕入先_消費税計算方法切替月度]
       ,[IN_M企業仕入先_消費税計算方法区分]
       )
SELECT :createDateTime
      ,:aspitID
      ,:denpyoTypeKubun
      ,[M_企業仕入先].[企業CD]
      ,:denpyoNo
      ,:tenpoCode_001
      ,:bumonCode
      ,[M_企業仕入先].[仕入先CD]
      ,ISNULL([M_仕入先営業所設定].[営業所CD], 0)
      ,:kamokuCode
      ,:uriageDate
      ,:denpyoKubun
      ,:henpinMotoNengetsu
      ,:oldTaxRateFlag
      ,[M_企業仕入先].[締日]
      ,[M_企業仕入先].[消費税端数桁数]
      ,[M_企業仕入先].[消費税端数処理区分]
      ,[M_企業仕入先].[合計端数桁数]
      ,[M_企業仕入先].[合計端数処理区分]
      ,[M_企業仕入先].[消費税計算方法切替月度]
      ,[M_企業仕入先].[消費税計算方法区分]
  FROM [M_企業仕入先] WITH(NOLOCK)
  LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)
    ON [M_仕入先営業所設定].[企業CD]   = [M_企業仕入先].[企業CD]
   AND [M_仕入先営業所設定].[仕入先CD] = [M_企業仕入先].[仕入先CD]
   AND [M_仕入先営業所設定].[店舗CD]   = :tenpoCode_002
 WHERE [M_企業仕入先].[企業CD]   = :kigyoCode
   AND [M_企業仕入先].[仕入先CD] = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $aspitSession->aspitId());
        $stmt->bindIntValue('denpyoTypeKubun', $denpyoTypeKubun);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNo', $denpyoNo);
        $stmt->bindIntValue('bumonCode', $requestData->bumonCode());
        $stmt->bindIntValue('kamokuCode', $requestData->kamokuCode());
        $stmt->bindIntValue('shiiresakiCode', $requestData->shiiresakiCode());
        $stmt->bindIntValue('tenpoCode_001', $requestData->tenpoCode());
        $stmt->bindIntValue('tenpoCode_002', $requestData->tenpoCode());
        $stmt->bindStrValue('uriageDate', $requestData->seisanShiireDate());
        $stmt->bindIntValue('denpyoKubun', $requestData->denpyoKubun());
        $stmt->bindStrValue('henpinMotoNengetsu', $requestData->henpinMotoNengetsu());
        $stmt->bindIntValue('oldTaxRateFlag', $requestData->oldTaxRateFlag());
        $return = $stmt->executeSql();

        foreach ($requestData->meisaiDataList() as $rowNumber => $meisaiData) {
            //SQL構築（MF）
            $sql = <<<SQL
INSERT INTO [W_消費税計算_伝票単位MF]
       ([作成日時]
       ,[AspitID]
       ,[IN_伝票種類区分]
       ,[IN_企業CD]
       ,[IN_企業伝票番号]
       ,[IN_行番号]
       ,[IN_企業食材CD]
       ,[IN_業者食材CD]
       ,[IN_仕入数量]
       ,[IN_店舗単価]
       ,[IN_単価]
       ,[IN_消費税区分]
       ,[IN_消費税率区分]
       )
VALUES (:createDateTime
       ,:aspitID
       ,:denpyoTypeKubun
       ,:kigyoCode
       ,:denpyoNo
       ,:rowNumber
       ,:kigyoShokuzaiCode
       ,:gyoshaShokuzaiCode
       ,:shiireAmount
       ,:tenpoTanka
       ,:honbuTanka
       ,:taxKubun
       ,:taxRateKubun
       )
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
            $stmt->bindStrValue('aspitID', $aspitSession->aspitId());
            $stmt->bindIntValue('denpyoTypeKubun', $denpyoTypeKubun);
            $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
            $stmt->bindIntValue('denpyoNo', $denpyoNo);
            $stmt->bindIntValue('rowNumber', $rowNumber);
            $stmt->bindStrValue('kigyoShokuzaiCode', $meisaiData['kigyoShokuzaiCode']);
            $stmt->bindStrValue('gyoshaShokuzaiCode', $meisaiData['gyoshaShokuzaiCode']);
            $stmt->bindDecValue('shiireAmount', $meisaiData['shiireAmount']);
            $stmt->bindDecValue('tenpoTanka', $meisaiData['tenpoTanka']);
            $stmt->bindDecValue('honbuTanka', $meisaiData['honbuTanka']);
            $stmt->bindIntValue('taxKubun', $meisaiData['taxKubun']);
            $stmt->bindIntValue('taxRateKubun', $meisaiData['taxRateKubun']);
            $return += $stmt->executeSql();
        }
        return $return;
    }

    /**
     * ストアド [PW_消費税計算_伝票単位] の実行処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePWTaxCalculate(string $createDateTime)
    {
        //[PW_消費税計算_伝票単位] 作成日時, AspitID
        $sql = 'EXECUTE [dbo].[PW_消費税計算_伝票単位] :varCreateDateTime, :varAspitId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('varCreateDateTime', $createDateTime);
        $stmt->bindStrValue('varAspitId', $this->getAspitID());
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PW_消費税計算_伝票単位');
    }

    /**
     * OUT_店舗伝票合計金額がNULLかどうかのチェック処理
     *
     * @param string $createDateTime 計算用ワーク登録日時
     * @return bool NULLデータが存在する場合True
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistsIsNullOutTenpoDenpyoSummaryKingaku($createDateTime): bool
    {
        $sql = <<<SQL
SELECT *
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [OUT_店舗伝票合計金額] IS NULL
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        return $stmt->selectExistData();
    }

    /**
     * 違算フラグ、売上日の取得
     *
     * @param Tsf050RequestData $requestData 画面引継値
     * @return array マスタ設定データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectDenpyoIsanData(Tsf050RequestData $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
       CASE WHEN [M_ｺﾝﾄﾛｰﾙ].[新消費税開始日] > :seisanShiireDate
            THEN CASE WHEN     ([S_売上伝票HF].[伝票合計金額]     + [S_売上伝票HF].[伝票外税消費税金額])     = ([W_消費税計算_伝票単位HF].[OUT_伝票合計金額]     + [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額])
                           AND ([S_売上伝票HF].[店舗伝票合計金額] + [S_売上伝票HF].[店舗伝票外税消費税金額]) = ([W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額] + [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額])
                      THEN 0
                      ELSE 1
                 END
            ELSE CASE WHEN     ([S_売上伝票HF].[伝票合計金額]           - [S_売上伝票ｻﾌﾞHF].[伝票内税消費税金額])     = ([W_消費税計算_伝票単位HF].[OUT_伝票合計金額]           - [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額])
                           AND ([S_売上伝票HF].[店舗伝票合計金額]       - [S_売上伝票ｻﾌﾞHF].[店舗伝票内税消費税金額]) = ([W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額]       - [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額])
                           AND ([S_売上伝票HF].[伝票外税消費税金額]     + [S_売上伝票ｻﾌﾞHF].[伝票内税消費税金額])     = ([W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額]     + [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額])
                           AND ([S_売上伝票HF].[店舗伝票外税消費税金額] + [S_売上伝票ｻﾌﾞHF].[店舗伝票内税消費税金額]) = ([W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額] + [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額])
                           AND [S_売上伝票ｻﾌﾞHF].[伝票非課税対象金額]                                                 = [W_消費税計算_伝票単位HF].[OUT_伝票非課税対象金額]
                           AND [S_売上伝票HF].[旧税率ﾌﾗｸﾞ]                                                            = [W_消費税計算_伝票単位HF].[OUT_旧税率フラグ]
                      THEN 0
                      ELSE 1
                 END
       END AS [違算フラグ]
      ,[S_売上伝票HF].[売上日]
  FROM [S_売上伝票HF]
 INNER JOIN [S_売上伝票ｻﾌﾞHF]
    ON [S_売上伝票ｻﾌﾞHF].[企業CD]       = [S_売上伝票HF].[企業CD]
   AND [S_売上伝票ｻﾌﾞHF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
 INNER JOIN [W_消費税計算_伝票単位HF] WITH(NOLOCK)
    ON [W_消費税計算_伝票単位HF].[IN_企業CD]       = [S_売上伝票HF].[企業CD]
   AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
 INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
    ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 WHERE [W_消費税計算_伝票単位HF].[作成日時] = :createDateTime
   AND [W_消費税計算_伝票単位HF].[AspitID]  = :aspitID
   AND [S_売上伝票HF].[企業CD]              = :kigyoCode
   AND [S_売上伝票HF].[企業伝票番号]        = :denpyoNo
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('seisanShiireDate', $requestData->seisanShiireDate());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNo', $requestData->denpyoNo());
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //違算なしとして扱う
            return [];
        }
    }

    /**
     * [W_仕入伝票更新2019HF(MF)] の登録処理。
     *
     * @param Tsf050RequestData $tsf050RequestData 画面引継値
     * @param array             $fixedSettingList  固定値設定リスト
     * @param string            $remarksKubun      備考区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkForUpdateShiireDenpyo(Tsf050RequestData $tsf050RequestData, array $fixedSettingList, string $remarksKubun)
    {
        $aspitSession = $this->getAspitSession();
        if ($tsf050RequestData->isSelectShiireDenpyo()) {
            $tableName = "S_仕入伝票";
        } else {
            $tableName = "S_入出荷予定伝票";
        }
        //SQL構築（HF）
        $sql = <<<SQL
INSERT INTO [W_仕入伝票更新2019HF] (
       [作成日時]
      ,[AspitID]
      ,[企業CD]
      ,[企業伝票番号]
      ,[元企業伝票番号]
      ,[仕入先伝票番号]
      ,[店舗CD]
      ,[部門CD]
      ,[仕入先CD]
      ,[仕入先営業所CD]
      ,[科目CD]
      ,[発注日]
      ,[仕入日]
      ,[精算仕入日]
      ,[検品区分]
      ,[伝票区分]
      ,[支払区分]
      ,[店舗伝票合計金額]
      ,[店舗伝票外税対象金額]
      ,[店舗伝票外税消費税金額]
      ,[伝票合計金額]
      ,[伝票外税対象金額]
      ,[伝票外税消費税金額]
      ,[更新ﾌﾗｸﾞ]
      ,[備考]
      ,[備考区分]
      ,[摘要設定]
      ,[ﾕｰｻﾞID]
      ,[返品元年月]
      ,[旧税率ﾌﾗｸﾞ]
      ,[店舗伝票外税対象金額_標準税率対象]
      ,[店舗伝票外税対象金額_軽減税率対象]
      ,[店舗伝票外税消費税金額_標準税率対象]
      ,[店舗伝票外税消費税金額_軽減税率対象]
      ,[伝票外税対象金額_標準税率対象]
      ,[伝票外税対象金額_軽減税率対象]
      ,[伝票外税消費税金額_標準税率対象]
      ,[伝票外税消費税金額_軽減税率対象]
      ,[配送ﾊﾟﾀｰﾝCD]
      ,[消費税率]
      ,[伝票内税消費税金額]
      ,[店舗伝票内税消費税金額]
      ,[消費税率_軽減]
      ,[店舗伝票内税対象金額]
      ,[店舗伝票内税対象金額_標準税率対象]
      ,[店舗伝票内税対象金額_軽減税率対象]
      ,[店舗伝票内税消費税金額_標準税率対象]
      ,[店舗伝票内税消費税金額_軽減税率対象]
      ,[伝票内税対象金額]
      ,[伝票内税対象金額_標準税率対象]
      ,[伝票内税対象金額_軽減税率対象]
      ,[伝票内税消費税金額_標準税率対象]
      ,[伝票内税消費税金額_軽減税率対象]
      ,[伝票非課税対象金額]
      ,[店舗伝票非課税対象金額]
      )
SELECT [W_消費税計算_伝票単位HF].[作成日時]
      ,[W_消費税計算_伝票単位HF].[AspitID]
      ,[W_消費税計算_伝票単位HF].[IN_企業CD]
      ,[W_消費税計算_伝票単位HF].[IN_企業伝票番号]
      ,ISNULL(伝票HF.[元企業伝票番号], :motoDenpyoNo) AS [元企業伝票番号]
      ,ISNULL(伝票HF.[仕入先伝票番号], 0) AS [仕入先伝票番号]
      ,[W_消費税計算_伝票単位HF].[IN_店舗CD]
      ,[W_消費税計算_伝票単位HF].[IN_部門CD]
      ,[W_消費税計算_伝票単位HF].[IN_仕入先CD]
      ,[W_消費税計算_伝票単位HF].[IN_仕入先営業所CD]
      ,[W_消費税計算_伝票単位HF].[IN_科目CD]
      ,ISNULL(伝票HF.[発注日], '') AS [発注日]
      ,ISNULL(伝票HF.[仕入日], :shiireDate) AS [仕入日]
      ,[W_消費税計算_伝票単位HF].[IN_基準日] AS [精算仕入日]
      ,ISNULL(伝票HF.[検品区分], 0) AS [検品区分]
      ,[W_消費税計算_伝票単位HF].[IN_伝票区分]
      ,ISNULL(伝票HF.[支払区分], :paymentKubun) AS [支払区分]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票合計金額]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額]
      ,:updateFlag AS [更新ﾌﾗｸﾞ]
      ,:headerRemarks AS [備考]
      ,:remarksKubun AS [備考区分]
      ,ISNULL(伝票HF.[摘要設定], 0) AS [摘要設定]
      ,:userId AS [ﾕｰｻﾞID]
      ,[W_消費税計算_伝票単位HF].[IN_返品元年月]
      ,[W_消費税計算_伝票単位HF].[OUT_旧税率フラグ]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_標準税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_軽減税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_標準税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_軽減税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_標準税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_軽減税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_標準税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_軽減税率対象]
      ,ISNULL(伝票ｻﾌﾞHF.[配送ﾊﾟﾀｰﾝCD], 0) AS [配送ﾊﾟﾀｰﾝCD]
      ,[W_消費税計算_伝票単位HF].[OUT_消費税率]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額]
      ,[W_消費税計算_伝票単位HF].[OUT_消費税率_軽減]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_標準税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_軽減税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_標準税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_軽減税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_標準税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_軽減税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_標準税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_軽減税率対象]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票非課税対象金額]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票非課税対象金額]
  FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
 CROSS JOIN (SELECT 0 AS 元企業伝票番号, 0 AS 仕入先伝票番号, '' AS 発注日, '' AS 仕入日, 0 AS 検品区分, 0 AS 支払区分, '' AS 備考, 0 AS 摘要設定) AS 伝票HF
 CROSS JOIN (SELECT 0 AS 配送ﾊﾟﾀｰﾝCD) AS 伝票ｻﾌﾞHF
 WHERE [W_消費税計算_伝票単位HF].[作成日時]        = :createDateTime
   AND [W_消費税計算_伝票単位HF].[AspitID]         = :aspitId
   AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = 1
SQL;

        //差分、返品のとき、仕入先伝票番号、発注日は規定値
        if ($tsf050RequestData->isHenpinOrDiffer()) {
            $sql = str_replace("ISNULL(伝票HF.[仕入先伝票番号], 0)", "0", $sql);
            $sql = str_replace("ISNULL(伝票HF.[発注日], '')", "''", $sql);
        }
        //JOIN句の置き換え（HF）
        $search = "CROSS JOIN (SELECT 0 AS 元企業伝票番号, 0 AS 仕入先伝票番号, '' AS 発注日, '' AS 仕入日, 0 AS 検品区分, 0 AS 支払区分, '' AS 備考, 0 AS 摘要設定) AS 伝票HF";
        $replace = <<<PARTS
  LEFT JOIN [{$tableName}HF] AS 伝票HF
    ON 伝票HF.[企業CD]       = [W_消費税計算_伝票単位HF].[IN_企業CD]
   AND 伝票HF.[企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
PARTS;
        $sql = str_replace($search, $replace, $sql);
        //JOIN句の置き換え（ｻﾌﾞHF）
        $search = "CROSS JOIN (SELECT 0 AS 配送ﾊﾟﾀｰﾝCD) AS 伝票ｻﾌﾞHF";
        $replace = <<<PARTS
  LEFT JOIN [{$tableName}ｻﾌﾞHF] AS 伝票ｻﾌﾞHF
    ON 伝票ｻﾌﾞHF.[企業CD]       = [W_消費税計算_伝票単位HF].[IN_企業CD]
   AND 伝票ｻﾌﾞHF.[企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
PARTS;
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('motoDenpyoNo', $tsf050RequestData->motoDenpyoNo());
        $stmt->bindStrValue('shiireDate', $tsf050RequestData->shiireDate());
        $stmt->bindIntValue('paymentKubun', $tsf050RequestData->paymentKubun());
        $stmt->bindIntValue('updateFlag', $tsf050RequestData->isModify() && !$tsf050RequestData->isHenpinOrDiffer() ? '0' : '9');
        $stmt->bindStrValue('headerRemarks', $tsf050RequestData->headerRemarks());
        $stmt->bindStrValue('remarksKubun', $remarksKubun);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime', $tsf050RequestData->nowDateTime());
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        //SQL構築（MF）
        $sql = <<<SQL
INSERT INTO [W_仕入伝票更新2019MF] (
       [作成日時]
      ,[AspitID]
      ,[企業CD]
      ,[企業伝票番号]
      ,[行番号]
      ,[企業食材CD]
      ,[業者食材CD]
      ,[発注数量]
      ,[出荷数量]
      ,[仕入数量]
      ,[店舗仕入単価]
      ,[店舗仕入金額]
      ,[仕入単価]
      ,[仕入金額]
      ,[摘要CD]
      ,[摘要文言]
      ,[消費税区分]
      ,[消費税率区分]
      ,[税抜単価]
      ,[店舗税抜単価]
      ,[単価消費税]
      ,[店舗単価消費税]
      ,[実施日]
      ,[食種名]
      ,[提供時間CD]
      ,[料理名]
      ,[小分け行番号]
      ,[ﾕｰｻﾞID]
      )
SELECT [W_消費税計算_伝票単位MF].[作成日時]
      ,[W_消費税計算_伝票単位MF].[AspitID]
      ,[W_消費税計算_伝票単位MF].[IN_企業CD]
      ,[W_消費税計算_伝票単位MF].[IN_企業伝票番号]
      ,[W_消費税計算_伝票単位MF].[IN_行番号]
      ,[W_消費税計算_伝票単位MF].[IN_企業食材CD]
      ,[W_消費税計算_伝票単位MF].[IN_業者食材CD]
      ,ISNULL(伝票MF.[発注数量], 0) AS [発注数量]
      ,ISNULL(伝票MF.[出荷数量], 0) AS [出荷数量]
      ,CASE [W_消費税計算_伝票単位MF].[IN_行番号]
            WHEN 1 THEN :shiireAmount_1
            WHEN 2 THEN :shiireAmount_2
            WHEN 3 THEN :shiireAmount_3
            WHEN 4 THEN :shiireAmount_4
            WHEN 5 THEN :shiireAmount_5
            ELSE        :shiireAmount_6
       END AS [仕入数量]
      ,[W_消費税計算_伝票単位MF].[IN_店舗単価] AS [店舗仕入単価]
      ,[W_消費税計算_伝票単位MF].[OUT_店舗仕入金額]
      ,[W_消費税計算_伝票単位MF].[IN_単価] AS [仕入単価]
      ,[W_消費税計算_伝票単位MF].[OUT_仕入金額]
      ,ISNULL(伝票MF.[摘要CD], 0) AS [摘要CD]
      ,ISNULL(伝票MF.[摘要文言], '') AS [摘要文言]
      ,[W_消費税計算_伝票単位MF].[IN_消費税区分]
      ,[W_消費税計算_伝票単位MF].[IN_消費税率区分]
      ,[W_消費税計算_伝票単位MF].[OUT_税抜単価]
      ,[W_消費税計算_伝票単位MF].[OUT_店舗税抜単価]
      ,[W_消費税計算_伝票単位MF].[OUT_単価消費税]
      ,[W_消費税計算_伝票単位MF].[OUT_店舗単価消費税]
      ,CASE [W_消費税計算_伝票単位MF].[IN_行番号]
            WHEN 1 THEN :conductDate_1
            WHEN 2 THEN :conductDate_2
            WHEN 3 THEN :conductDate_3
            WHEN 4 THEN :conductDate_4
            WHEN 5 THEN :conductDate_5
            ELSE        :conductDate_6
       END AS [実施日]
      ,CASE [W_消費税計算_伝票単位MF].[IN_行番号]
            WHEN 1 THEN :foodTypeName_1
            WHEN 2 THEN :foodTypeName_2
            WHEN 3 THEN :foodTypeName_3
            WHEN 4 THEN :foodTypeName_4
            WHEN 5 THEN :foodTypeName_5
            ELSE        :foodTypeName_6
       END AS [食種名]
      ,CASE [W_消費税計算_伝票単位MF].[IN_行番号]
            WHEN 1 THEN :provideTime_1
            WHEN 2 THEN :provideTime_2
            WHEN 3 THEN :provideTime_3
            WHEN 4 THEN :provideTime_4
            WHEN 5 THEN :provideTime_5
            ELSE        :provideTime_6
       END AS [提供時間CD]
      ,CASE [W_消費税計算_伝票単位MF].[IN_行番号]
            WHEN 1 THEN :cookingName_1
            WHEN 2 THEN :cookingName_2
            WHEN 3 THEN :cookingName_3
            WHEN 4 THEN :cookingName_4
            WHEN 5 THEN :cookingName_5
            ELSE        :cookingName_6
       END AS [料理名]
      ,ISNULL(伝票ｻﾌﾞMF.[小分け行番号], 1) AS [小分け行番号]
      ,:userId AS [ﾕｰｻﾞID]
  FROM [W_消費税計算_伝票単位MF] WITH(NOLOCK)
 CROSS JOIN (SELECT 0 AS 発注数量, 0 AS 出荷数量, 0 AS 摘要CD, '' AS 摘要文言) AS 伝票MF
 CROSS JOIN (SELECT '' AS 実施日, '' AS 食種名, 0 AS 提供時間CD, '' AS 料理名, 0 AS 小分け行番号) AS 伝票ｻﾌﾞMF
 WHERE [W_消費税計算_伝票単位MF].[作成日時]        = :createDateTime
   AND [W_消費税計算_伝票単位MF].[AspitID]         = :aspitId
   AND [W_消費税計算_伝票単位MF].[IN_伝票種類区分] = 1
SQL;
        //JOIN句の置き換え（MF）
        $search = "CROSS JOIN (SELECT 0 AS 発注数量, 0 AS 出荷数量, 0 AS 摘要CD, '' AS 摘要文言) AS 伝票MF";
        $replace = <<<PARTS
  LEFT JOIN [{$tableName}MF] AS 伝票MF
    ON 伝票MF.[企業CD]       = [W_消費税計算_伝票単位MF].[IN_企業CD]
   AND 伝票MF.[企業伝票番号] = [W_消費税計算_伝票単位MF].[IN_企業伝票番号]
   AND 伝票MF.[行番号]       = [W_消費税計算_伝票単位MF].[IN_行番号]
PARTS;
        $sql = str_replace($search, $replace, $sql);
        //JOIN句の置き換え（ｻﾌﾞMF）
        $search = "CROSS JOIN (SELECT '' AS 実施日, '' AS 食種名, 0 AS 提供時間CD, '' AS 料理名, 0 AS 小分け行番号) AS 伝票ｻﾌﾞMF";
        $replace = <<<PARTS
  LEFT JOIN [{$tableName}ｻﾌﾞMF] AS 伝票ｻﾌﾞMF
    ON 伝票ｻﾌﾞMF.[企業CD]       = [W_消費税計算_伝票単位MF].[IN_企業CD]
   AND 伝票ｻﾌﾞMF.[企業伝票番号] = [W_消費税計算_伝票単位MF].[IN_企業伝票番号]
   AND 伝票ｻﾌﾞMF.[行番号]       = [W_消費税計算_伝票単位MF].[IN_行番号]
PARTS;
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //明細行ごとの画面入力値
        for ($rowNo = 1; $rowNo <= 6; $rowNo++) {
            if (key_exists($rowNo, $tsf050RequestData->meisaiDataList())) {
                $stmt->bindDecValue("shiireAmount_{$rowNo}", $tsf050RequestData->meisaiDataList()[$rowNo]['shiireAmount']);
                if ($fixedSettingList['isSoftMeritUseful'] !== '1') {
                    //ｿﾌﾒﾘを使用しない場合、実施日、食種名、提供時間CD、料理名は規定値
                    if ($fixedSettingList['usefulDateUseKubun'] !== '0') {
                        //使用日を利用する場合、実施日はヘッダの値とする
                        $stmt->bindStrValue("conductDate_{$rowNo}", $tsf050RequestData->usefulDate());
                    } else {
                        $stmt->bindStrValue("conductDate_{$rowNo}", '');
                    }
                    $stmt->bindStrValue("foodTypeName_{$rowNo}", '');
                    $stmt->bindIntValue("provideTime_{$rowNo}", 0);
                    $stmt->bindStrValue("cookingName_{$rowNo}", '');
                } else {
                    //ｿﾌﾒﾘを使用する場合、画面入力値
                    $stmt->bindStrValue("conductDate_{$rowNo}", $tsf050RequestData->meisaiDataList()[$rowNo]['conductDate']);
                    $stmt->bindStrValue("foodTypeName_{$rowNo}", $tsf050RequestData->meisaiDataList()[$rowNo]['foodTypeName']);
                    $stmt->bindIntValue("provideTime_{$rowNo}", $tsf050RequestData->meisaiDataList()[$rowNo]['provideTime']);
                    $stmt->bindStrValue("cookingName_{$rowNo}", $tsf050RequestData->meisaiDataList()[$rowNo]['cookingName']);
                }
            } else {
                //入力伝票データなし
                $stmt->bindDecValue("shiireAmount_{$rowNo}", '0');
                $stmt->bindStrValue("conductDate_{$rowNo}", '');
                $stmt->bindStrValue("foodTypeName_{$rowNo}", '');
                $stmt->bindIntValue("provideTime_{$rowNo}", 0);
                $stmt->bindStrValue("cookingName_{$rowNo}", '');
            }
        }
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime', $tsf050RequestData->nowDateTime());
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * W_違算チェック_対象伝票の登録処理
     *
     * @param Tsf050RequestData $requestData 画面引継値
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertIsanCheckTargetDenpyo(Tsf050RequestData $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_違算チェック_対象伝票]
(
 [作成日時]
,[AspitID]
,[企業CD]
,[企業伝票番号]
)
VALUES
(
 :createDateTime
,:aspitId
,:kigyoCode
,:denpyoNo
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNo', $requestData->denpyoNo());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * 仕入最終伝票番号の更新と、更新後の値の取得処理
     *
     * @param Tsf050RequestData $requestData 画面引継値
     * @return string 新企業伝票番号
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateAndSelectDenpyoNumber(Tsf050RequestData $requestData): string
    {
        //SQL構築（UPDATE）
        $sql = <<<SQL
UPDATE [M_企業]
   SET [仕入最終伝票番号] = CASE WHEN [仕入最終伝票番号] < [仕入終了伝票番号]
                                 THEN [仕入最終伝票番号] + 1
                                 ELSE [仕入開始伝票番号]
                            END
 WHERE [企業CD] = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->executeSql();

        //SQL構築（SELECT）
        $sql = <<<SQL
SELECT [仕入最終伝票番号]
  FROM [M_企業] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * ストアド [PS_仕入伝票更新2019] の実行処理。
     *
     * @param Tsf050RequestData $requestData 画面引継値
     * @return int エラーコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function executeUpdateShiireDenpyoProcedure(Tsf050RequestData $requestData): int
    {
        //[PS_仕入伝票更新2019] 作成日時, AspitID, 訂正可否
        $sql = 'EXECUTE :intError = [dbo].[PS_仕入伝票更新2019] :createDateTime, :aspitId, :isModify';
        //プリペアドステートメント（本番環境でタイムアウトが発生したため、タイムアウト秒数を 120秒 に設定）
        $stmt = $this->prepare($sql, 120);
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('isModify', $requestData->isModify() && !$requestData->isHenpinOrDiffer() ? '1' : '0');
        $stmt->getPDOStatement()->bindParam('intError', $intError, PDO::PARAM_INT | PDO::PARAM_INPUT_OUTPUT, 10);
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PS_仕入伝票更新2019');
        return $intError;
    }

    /**
     * ストアド [PW_違算チェック_複数伝票] の実行処理
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function executePWIsanCheckMultipleDenpyo(string $createDateTime)
    {
        //[PW_違算チェック_複数伝票] AspitID, 作成日時
        $sql = 'EXECUTE [dbo].[PW_違算チェック_複数伝票] :varAspitId, :varCreateDateTime';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('varAspitId', $this->getAspitID());
        $stmt->bindStrValue('varCreateDateTime', $createDateTime);
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PW_違算チェック_複数伝票');
    }

    /**
     * 更新（登録）した伝票の旧税率ﾌﾗｸﾞが 1 かつ 精算仕入日が軽減税率開始日以降であるかどうか
     *
     * @param Tsf050RequestData $requestData 画面引継値
     * @return bool 旧税率ﾌﾗｸﾞ = 1 かつ 売上日 >= 軽減税率開始日 のとき true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectOldTaxRateDenpyo(Tsf050RequestData $requestData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [S_仕入伝票HF] WITH(NOLOCK)
 INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
    ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 WHERE [S_仕入伝票HF].[企業CD]       = :kigyoCode
   AND [S_仕入伝票HF].[企業伝票番号] = :denpyoNo
   AND [S_仕入伝票HF].[旧税率ﾌﾗｸﾞ]   = 1
   AND [S_仕入伝票HF].[精算仕入日]  >= [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
SQL;
        //SQL実行
        $prepare = $this->prepare($sql);
        $prepare->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $prepare->bindIntValue('denpyoNo', $requestData->denpyoNo());
        return $prepare->selectExistData();
    }
    //endregion

//region 納品明細書出力処理用関数群

    /**
     * 電子帳簿利用ユーザ判定。
     *
     * @return string         1:電子帳簿利用ユーザ、0:電子帳簿利用しないユーザ
     * @throws AspitException DBエラー発生時
     */
    public function selectDenshiChobo(): string
    {
        //SQL構築
        $sql = <<<SQL
 SELECT [電子帳簿利用区分_納品明細書]
 FROM [M_企業修正]
 WHERE [企業CD] = :kigyoCode

SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        return $stmt->selectFirstData();

    }

    /**
     * 電子帳簿データ存在チェック。
     *
     * @param array $requestData 画面引継値
     * @return bool           True:電子帳簿データが存在する、False:電子帳簿データが存在しない
     * @throws AspitException DBエラー発生時
     */
    public function selectExistDenshiChobo(array $requestData): bool
    {
        //SQL構築
        $sql = <<<SQL
 SELECT *
 FROM [S_電子帳簿データHF_納品明細書_企業]
 WHERE [企業CD] = :kigyoCode
   AND [企業伝票番号] = :denpyoNo

SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
        return $stmt->selectExistData();
    }

    /**
     * [SVS_納品明細書]（[SVS_納品明細書k]） の登録処理
     * S_仕入伝票から取得（[SVS_納品明細書]）
     * J_電子帳簿データ_納品明細書_仕入先から取得（[SVS_納品明細書k]）
     *
     * @param string $createDateTime          作成日時
     * @param array  $requestData             画面引継値
     * @param bool   $reducedTaxRateStartFlag 軽減税率開始フラグ（精算仕入日 >= 軽減税率開始日のときTrue）
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertWorkForPdfFromDenshiChobo(string $createDateTime, array $requestData, bool $reducedTaxRateStartFlag): int
    {
        if ($reducedTaxRateStartFlag) {
            return $this->insertWorkForPdfAfterReducedTaxRateStartFromDenshiChobo($createDateTime, $requestData);
        } else {
            return $this->insertWorkForPdfBeforeReducedTaxRateStart($createDateTime, $requestData);
        }
    }

    /**
     * [SVS_納品明細書k] の登録処理（軽減税率開始日以降）
     * 電子帳簿データから取得
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面引継値
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function insertWorkForPdfAfterReducedTaxRateStartFromDenshiChobo(string $createDateTime, array $requestData): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築（事前DELETE）
        $sql = <<<SQL
DELETE FROM dbo.[SVS_納品明細書k]
 WHERE dbo.[SVS_納品明細書k].[作成日時]   = :createDateTime
   AND dbo.[SVS_納品明細書k].[SESSIONID]  = :aspitId
   AND dbo.[SVS_納品明細書k].[サーバー名] = :serverName
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->executeSql();

        //SQL構築（INSERT）
        $sql = <<<SQL
INSERT INTO [SVS_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[精算仕入日]
,[発注日]
,[仕入日]
,[行番号]
,[企業食材CD]
,[企業食材名]
,[業者食材CD]
,[業者食材名]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[出荷数]
,[店舗単価]
,[店舗金額]
,[税出力区分]
,[外税対象金額]
,[伝票消費税]
,[店舗伝票合計金額]
,[伝票合計金額]
,[選択ﾌﾗｸﾞ]
,[伝票発行区分]
,[税率]
,[出荷明細備考]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[返品元年月]
,[適格請求書_確認メッセージ]
,[旧税率ﾌﾗｸﾞ]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[消費税計算方法区分]
,[消費税計算方法切替日]
)
SELECT
 :aspitId
,:createDateTime
,:serverName
,[V_電子データHF].[企業CD]
,[V_電子データHF].[MST_企業名] AS [企業名称]
,[V_電子データHF].[店舗CD]
,[V_電子データHF].[MST_店舗名] AS [店舗名称]
,[V_電子データHF].[部門CD]
,ISNULL([V_電子データHF].[MST_部門名], '') AS 部門名称
,[V_電子データHF].[企業伝票番号] AS 伝票番号
,[V_電子データHF].[伝票区分]
,[V_電子データHF].[仕入先CD]
,[V_電子データHF].[MST_仕入先略称] AS [仕入先略称]
,[V_電子データHF].[営業所CD] AS 営業所CD
,ISNULL([V_電子データHF].[MST_営業所名], '') AS 営業所名
,[V_電子データHF].[精算仕入日]
,[V_電子データHF].[発注日]
,[V_電子データHF].[仕入日]
,[電子帳簿データMF].[行番号]
,ISNULL([電子帳簿データMF].[企業食材CD], '') AS 企業食材CD
,ISNULL([電子帳簿データMF].[MST_企業食材名称], '') AS 企業食材名称
,[電子帳簿データMF].[業者食材CD]
,[電子帳簿データMF].[MST_業者食材名称]
,[電子帳簿データMF].[MST_規格]
,[電子帳簿データMF].[MST_入数] AS 入数
,ISNULL([電子帳簿データMF].[発注数量], 0) AS 発注数量
,ISNULL(M_発注単位.単位名称, '') AS 発注単位
,ISNULL(M_単価単位.単位名称, '') AS 単位
,CASE WHEN [V_電子データHF].[伝票区分] = 1
      THEN [電子帳簿データMF].[仕入数量] * (-1)
      ELSE [電子帳簿データMF].[仕入数量]
 END AS 出荷数
,CASE WHEN dbo.fn_GetGetsudo([V_電子データHF].[精算仕入日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [電子帳簿データMF].[店舗仕入単価]
      ELSE CASE WHEN [V_電子データHF].[MST_消費税計算方法区分] = 1 THEN [電子帳簿データMF].[店舗税抜単価]
                WHEN [V_電子データHF].[MST_消費税計算方法区分] = 2 THEN [電子帳簿データMF].[店舗税抜単価] + [電子帳簿データMF].[店舗単価消費税]
                ELSE 0
           END
 END AS 店舗単価
,CASE WHEN [V_電子データHF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE WHEN dbo.fn_GetGetsudo([V_電子データHF].[精算仕入日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
           THEN [電子帳簿データMF].[店舗仕入金額]
      WHEN [V_電子データHF].[MST_消費税計算方法区分] = 1 AND [電子帳簿データMF].[消費税区分] = 1
           THEN dbo.fn_金額計算_整数端数処理([電子帳簿データMF].[店舗税抜単価] * [電子帳簿データMF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
      WHEN [V_電子データHF].[MST_消費税計算方法区分] = 2 AND [電子帳簿データMF].[消費税区分] = 0
           THEN dbo.fn_金額計算_整数端数処理(([電子帳簿データMF].[店舗税抜単価] + [電子帳簿データMF].[店舗単価消費税]) * [電子帳簿データMF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
      ELSE [電子帳簿データMF].[店舗仕入金額]
 END AS 店舗金額
,[V_電子データHF].[MST_消費税計算区分] AS 税出力区分
,[V_電子データHF].[店舗伝票金額_外税対象] AS 外税対象金額
,CASE WHEN dbo.fn_GetGetsudo([V_電子データHF].[精算仕入日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [V_電子データHF].[店舗伝票金額_外税消費税]
      ELSE [V_電子データHF].[店舗伝票金額_外税消費税] + [V_電子データHF].[店舗伝票金額_内税消費税]
 END AS 伝票消費税
,[V_電子データHF].[店舗伝票金額_内税込] AS 店舗伝票合計金額
,[V_電子データHF].[伝票金額_内税込] AS 伝票合計金額
,1 AS 選択ﾌﾗｸﾞ
,[V_電子データHF].[伝票発行区分]
,CASE WHEN [電子帳簿データMF].[消費税区分] = 2 THEN 0
      ELSE CASE WHEN [電子帳簿データMF].[消費税率区分] = 1 OR [V_電子データHF].[旧税率ﾌﾗｸﾞ] = 1
                THEN ISNULL([V_電子データHF].[消費税率], 0)
                ELSE ISNULL([V_電子データHF].[消費税率_軽減], 0)
           END
 END AS 税率
,ISNULL([電子帳簿データMF].[出荷明細備考], '') AS 出荷明細備考
,CASE WHEN dbo.fn_GetGetsudo([V_電子データHF].[精算仕入日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN '単価'
      ELSE CASE WHEN [V_電子データHF].[MST_消費税計算方法区分] = 1 THEN '税抜単価'
                WHEN [V_電子データHF].[MST_消費税計算方法区分] = 2 THEN '税込単価'
                ELSE ''
           END
 END AS 単価ラベル
,[V_電子データHF].[MST_適格請求書発行事業者番号] AS 適格請求書発行事業者番号
,ISNULL([V_電子データHF].[返品元年月], '') AS 返品元年月
,[V_電子データHF].[MST_適格請求書_確認メッセージ] AS 適格請求書_確認メッセージ
,[V_電子データHF].[旧税率ﾌﾗｸﾞ] AS 旧税率ﾌﾗｸﾞ
,[V_電子データHF].[店舗伝票金額_税抜] AS 合計欄_税抜合計
,[V_電子データHF].[店舗伝票金額_消費税] AS 合計欄_消費税
,[V_電子データHF].[店舗伝票金額_税込] AS 合計欄_税込合計
,CASE WHEN [V_電子データHF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [V_電子データHF].[店舗伝票金額_旧税率_税抜]
 END AS 合計欄_旧税率_税抜合計
,CASE WHEN [V_電子データHF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [V_電子データHF].[店舗伝票金額_旧税率_消費税]
 END AS 合計欄_旧税率_消費税
,CASE WHEN [V_電子データHF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [V_電子データHF].[店舗伝票金額_旧税率_税込]
 END AS 合計欄_旧税率_税込合計
,CASE WHEN [V_電子データHF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [V_電子データHF].[店舗伝票金額_旧税率_内税対象] + [V_電子データHF].[店舗伝票金額_旧税率_外税対象]
 END AS 合計欄_旧税率_内税込合計
,[V_電子データHF].[消費税率_軽減] AS 合計欄_軽減税率_税率値
,[V_電子データHF].[店舗伝票金額_軽減税率_税抜] AS 合計欄_軽減税率_税抜合計
,[V_電子データHF].[店舗伝票金額_軽減税率_消費税] AS 合計欄_軽減税率_消費税
,[V_電子データHF].[店舗伝票金額_軽減税率_税込] AS 合計欄_軽減税率_税込合計
,[V_電子データHF].[店舗伝票金額_軽減税率_内税対象] + [V_電子データHF].[店舗伝票金額_軽減税率_外税対象] AS 合計欄_軽減税率_内税込合計
,CASE WHEN [V_電子データHF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 8
      ELSE [V_電子データHF].[消費税率]
 END AS 合計欄_標準税率_税率値
,CASE WHEN [V_電子データHF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [V_電子データHF].[店舗伝票金額_旧税率_税抜]
      ELSE [V_電子データHF].[店舗伝票金額_標準税率_税抜]
 END AS 合計欄_標準税率_税抜合計
,CASE WHEN [V_電子データHF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [V_電子データHF].[店舗伝票金額_旧税率_消費税]
      ELSE [V_電子データHF].[店舗伝票金額_標準税率_消費税]
 END AS 合計欄_標準税率_消費税
,CASE WHEN [V_電子データHF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [V_電子データHF].[店舗伝票金額_旧税率_税込]
      ELSE [V_電子データHF].[店舗伝票金額_標準税率_税込]
 END AS 合計欄_標準税率_税込合計
,CASE WHEN [V_電子データHF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [V_電子データHF].[店舗伝票金額_旧税率_内税対象] + [V_電子データHF].[店舗伝票金額_旧税率_外税対象]
      ELSE [V_電子データHF].[店舗伝票金額_標準税率_内税対象] + [V_電子データHF].[店舗伝票金額_標準税率_外税対象]
 END AS 合計欄_標準税率_内税込合計
,[V_電子データHF].[店舗伝票金額_非課税対象] AS 合計欄_非課税合計
,[V_電子データHF].[MST_消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度], [M_企業仕入先].[締日], 1), 10) AS 消費税計算方法切替日
  FROM [VS_電子帳簿データHF_納品明細書_企業] AS [V_電子データHF] WITH(NOLOCK)
  LEFT JOIN [S_電子帳簿データMF_納品明細書_企業] AS [電子帳簿データMF] WITH(NOLOCK)
    ON [V_電子データHF].[企業CD]       = [電子帳簿データMF].[企業CD]
   AND [V_電子データHF].[企業伝票番号] = [電子帳簿データMF].[企業伝票番号]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD]   = [V_電子データHF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_電子データHF].[仕入先CD]
  LEFT JOIN [M_単位] AS M_発注単位 WITH(NOLOCK)
    ON M_発注単位.[単位CD] = [電子帳簿データMF].[MST_発注単位]
  LEFT JOIN [M_単位] AS M_単価単位 WITH(NOLOCK)
    ON M_単価単位.[単位CD] = [電子帳簿データMF].[MST_単価単位]
 INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
    ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 WHERE [V_電子データHF].[企業CD] = :kigyoCode
   AND [V_電子データHF].[店舗CD] = :tenpoCode
   AND [V_電子データHF].[企業伝票番号] = :denpyoNo
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindStrValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindStrValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
        return $stmt->executeSql();
    }

    /**
     * [SVS_納品明細書]（[SVS_納品明細書k]） の登録処理
     *
     * @param string $createDateTime          作成日時
     * @param array  $requestData             画面引継値
     * @param bool   $reducedTaxRateStartFlag 軽減税率開始フラグ（精算仕入日 >= 軽減税率開始日のときTrue）
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertWorkForPdf(string $createDateTime, array $requestData, bool $reducedTaxRateStartFlag): int
    {
        if ($reducedTaxRateStartFlag) {
            return $this->insertWorkForPdfAfterReducedTaxRateStart($createDateTime, $requestData);
        } else {
            return $this->insertWorkForPdfBeforeReducedTaxRateStart($createDateTime, $requestData);
        }
    }

    /**
     * [SVS_納品明細書] の登録処理（軽減税率開始日より前）
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面引継値
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function insertWorkForPdfBeforeReducedTaxRateStart(string $createDateTime, array $requestData): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築（事前DELETE）
        $sql = <<<SQL
DELETE FROM dbo.[SVS_納品明細書]
 WHERE dbo.[SVS_納品明細書].[作成日時]   = :createDateTime
   AND dbo.[SVS_納品明細書].[SESSIONID]  = :aspitId
   AND dbo.[SVS_納品明細書].[サーバー名] = :serverName
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->executeSql();

        //SQL構築（INSERT）
        $sql = <<<SQL
INSERT INTO [SVS_納品明細書]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[精算仕入日]
,[発注日]
,[仕入日]
,[行番号]
,[企業食材CD]
,[企業食材名]
,[業者食材CD]
,[業者食材名]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[出荷数]
,[店舗単価]
,[店舗金額]
,[税出力区分]
,[外税対象金額]
,[伝票消費税]
,[店舗伝票合計金額]
,[伝票合計金額]
,[選択ﾌﾗｸﾞ]
,[伝票発行区分]
)
SELECT
 :aspitId
,:createDateTime
,:serverName
,[VS_仕入伝票HF].[企業CD]
,[M_企業].[企業名称]
,[VS_仕入伝票HF].[店舗CD]
,[M_店舗].[店舗名称]
,[VS_仕入伝票HF].[部門CD]
,ISNULL([M_部門].[部門名称], '') AS 部門名称
,[VS_仕入伝票HF].[企業伝票番号] AS 伝票番号
,[VS_仕入伝票HF].[伝票区分]
,[VS_仕入伝票HF].[仕入先CD]
,[M_企業仕入先].[仕入先略称]
,[VS_仕入伝票HF].[仕入先営業所CD] AS 営業所CD
,ISNULL([M_取引設定_営業所情報].[営業所名称], '') AS 営業所名
,[VS_仕入伝票HF].[精算仕入日]
,[VS_仕入伝票HF].[発注日]
,[VS_仕入伝票HF].[仕入日]
,[S_仕入伝票MF].[行番号]
,ISNULL([S_仕入伝票MF].[企業食材CD], '') AS 企業食材CD
,ISNULL([M_企業食材].[企業食材名称], '') AS 企業食材名称
,[S_仕入伝票MF].[業者食材CD]
,[M_業者企業食材].[業者食材名称]
,[M_業者企業食材].[規格]
,[M_業者企業食材].[発注入数] AS 入数
,ISNULL([S_仕入伝票MF].[発注数量], 0) AS 発注数量
,ISNULL(M_発注単位.単位名称, '') AS 発注単位
,ISNULL(M_単価単位.単位名称, '') AS 単位
,CASE WHEN [VS_仕入伝票HF].[伝票区分] = 1
      THEN [S_仕入伝票MF].[仕入数量] * (-1)
      ELSE [S_仕入伝票MF].[仕入数量]
 END AS 出荷数
,[S_仕入伝票MF].[店舗仕入単価] AS 店舗単価
,CASE WHEN [VS_仕入伝票HF].[伝票区分] = 1
      THEN [S_仕入伝票MF].[店舗仕入金額] * (-1)
      ELSE [S_仕入伝票MF].[店舗仕入金額]
 END AS 店舗金額
,[M_企業仕入先].[消費税計算区分] AS 税出力区分
,[VS_仕入伝票HF].[店舗伝票金額_外税対象] AS 外税対象金額
,[VS_仕入伝票HF].[店舗伝票金額_外税消費税] AS 伝票消費税
,CASE WHEN dbo.fn_GetGetsudo([VS_仕入伝票HF].[精算仕入日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [VS_仕入伝票HF].[店舗伝票金額_内税込]
      ELSE 仕入伝票MF_集計.店舗合計金額
 END AS 店舗伝票合計金額
,CASE WHEN dbo.fn_GetGetsudo([VS_仕入伝票HF].[精算仕入日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [VS_仕入伝票HF].[伝票金額_内税込]
      ELSE 仕入伝票MF_集計.合計金額
 END AS 伝票合計金額
,1 AS 選択ﾌﾗｸﾞ
,[VS_仕入伝票HF].[伝票発行区分]
  FROM [VS_仕入伝票HF] WITH(NOLOCK)
  LEFT JOIN [S_仕入伝票MF] WITH(NOLOCK)
    ON [VS_仕入伝票HF].[企業CD]       = [S_仕入伝票MF].[企業CD]
   AND [VS_仕入伝票HF].[企業伝票番号] = [S_仕入伝票MF].[企業伝票番号]
  LEFT JOIN (
       SELECT [S_仕入伝票MF].[企業CD]
             ,[S_仕入伝票MF].[企業伝票番号]
             ,SUM([S_仕入伝票MF].[店舗仕入金額]) AS 店舗合計金額
             ,SUM([S_仕入伝票MF].[仕入金額]) AS 合計金額
         FROM [S_仕入伝票HF] WITH(NOLOCK)
        INNER JOIN [S_仕入伝票MF] WITH(NOLOCK)
           ON [S_仕入伝票MF].[企業CD]       = [S_仕入伝票HF].[企業CD]
          AND [S_仕入伝票MF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
        WHERE [S_仕入伝票HF].[企業CD] = :kigyoCode_001
        GROUP BY
              [S_仕入伝票MF].[企業CD]
             ,[S_仕入伝票MF].[企業伝票番号]
  ) AS 仕入伝票MF_集計
    ON 仕入伝票MF_集計.[企業CD]       = [VS_仕入伝票HF].[企業CD]
   AND 仕入伝票MF_集計.[企業伝票番号] = [VS_仕入伝票HF].[企業伝票番号]
 INNER JOIN [M_企業] WITH(NOLOCK)
    ON [M_企業].[企業CD] = [VS_仕入伝票HF].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [VS_仕入伝票HF].[企業CD]
   AND [M_店舗].[店舗CD] = [VS_仕入伝票HF].[店舗CD]
  LEFT JOIN [M_部門] WITH(NOLOCK)
    ON [M_部門].[企業CD] = [VS_仕入伝票HF].[企業CD]
   AND [M_部門].[店舗CD] = [VS_仕入伝票HF].[店舗CD]
   AND [M_部門].[部門CD] = [VS_仕入伝票HF].[部門CD]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD]   = [VS_仕入伝票HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [VS_仕入伝票HF].[仕入先CD]
 INNER JOIN [M_仕入先] WITH(NOLOCK)
    ON [M_仕入先].[仕入先CD] = [VS_仕入伝票HF].[仕入先CD]
 INNER JOIN [M_企業食材] WITH(NOLOCK)
    ON [M_企業食材].[企業CD]     = [VS_仕入伝票HF].[企業CD]
   AND [M_企業食材].[企業食材CD] = [S_仕入伝票MF].[企業食材CD]
  LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
    ON [M_業者企業食材].[企業CD]     = [VS_仕入伝票HF].[企業CD]
   AND [M_業者企業食材].[業者CD]     = [VS_仕入伝票HF].[仕入先CD]
   AND [M_業者企業食材].[企業食材CD] = [S_仕入伝票MF].[企業食材CD]
   AND [M_業者企業食材].[業者食材CD] = [S_仕入伝票MF].[業者食材CD]
 INNER JOIN [M_単位] AS M_発注単位 WITH(NOLOCK)
    ON M_発注単位.[単位CD] = [M_業者企業食材].[発注単位]
 INNER JOIN [M_単位] AS M_単価単位 WITH(NOLOCK)
    ON M_単価単位.[単位CD] = [M_業者企業食材].[単価単位]
  LEFT JOIN [M_取引設定] WITH(NOLOCK)
    ON [M_取引設定].[企業CD]   = [VS_仕入伝票HF].[企業CD]
   AND [M_取引設定].[仕入先CD] = [VS_仕入伝票HF].[仕入先CD]
  LEFT JOIN [M_取引設定_営業所情報] WITH(NOLOCK)
    ON [M_取引設定_営業所情報].[企業CD] = [VS_仕入伝票HF].[企業CD]
   AND [M_取引設定_営業所情報].[仕入先CD] = [VS_仕入伝票HF].[仕入先CD]
   AND [M_取引設定_営業所情報].[営業所CD] = [VS_仕入伝票HF].[仕入先営業所CD]
 WHERE [VS_仕入伝票HF].[企業CD] = :kigyoCode_002
   AND [VS_仕入伝票HF].[店舗CD] = :tenpoCode
   AND [VS_仕入伝票HF].[企業伝票番号] = :denpyoNo
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindStrValue('kigyoCode_001', $requestData['kigyoCode']);
        $stmt->bindStrValue('kigyoCode_002', $requestData['kigyoCode']);
        $stmt->bindStrValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
        return $stmt->executeSql();
    }

    /**
     * [SVS_納品明細書k] の登録処理（軽減税率開始日以降）
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面引継値
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function insertWorkForPdfAfterReducedTaxRateStart(string $createDateTime, array $requestData): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築（事前DELETE）
        $sql = <<<SQL
DELETE FROM dbo.[SVS_納品明細書k]
 WHERE dbo.[SVS_納品明細書k].[作成日時]   = :createDateTime
   AND dbo.[SVS_納品明細書k].[SESSIONID]  = :aspitId
   AND dbo.[SVS_納品明細書k].[サーバー名] = :serverName
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->executeSql();

        //SQL構築（INSERT）
        $sql = <<<SQL
INSERT INTO [SVS_納品明細書k]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[精算仕入日]
,[発注日]
,[仕入日]
,[行番号]
,[企業食材CD]
,[企業食材名]
,[業者食材CD]
,[業者食材名]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[出荷数]
,[店舗単価]
,[店舗金額]
,[税出力区分]
,[外税対象金額]
,[伝票消費税]
,[店舗伝票合計金額]
,[伝票合計金額]
,[選択ﾌﾗｸﾞ]
,[伝票発行区分]
,[税率]
,[出荷明細備考]
,[単価ラベル]
,[適格請求書発行事業者番号]
,[返品元年月]
,[適格請求書_確認メッセージ]
,[旧税率ﾌﾗｸﾞ]
,[合計欄_税抜合計]
,[合計欄_消費税]
,[合計欄_税込合計]
,[合計欄_旧税率_税抜合計]
,[合計欄_旧税率_消費税]
,[合計欄_旧税率_税込合計]
,[合計欄_旧税率_内税込合計]
,[合計欄_軽減税率_税率値]
,[合計欄_軽減税率_税抜合計]
,[合計欄_軽減税率_消費税]
,[合計欄_軽減税率_税込合計]
,[合計欄_軽減税率_内税込合計]
,[合計欄_標準税率_税率値]
,[合計欄_標準税率_税抜合計]
,[合計欄_標準税率_消費税]
,[合計欄_標準税率_税込合計]
,[合計欄_標準税率_内税込合計]
,[合計欄_非課税合計]
,[消費税計算方法区分]
,[消費税計算方法切替日]
)
SELECT
 :aspitId
,:createDateTime
,:serverName
,[VS_仕入伝票HF].[企業CD]
,[M_企業].[企業名称]
,[VS_仕入伝票HF].[店舗CD]
,[M_店舗].[店舗名称]
,[VS_仕入伝票HF].[部門CD]
,ISNULL([M_部門].[部門名称], '') AS 部門名称
,[VS_仕入伝票HF].[企業伝票番号] AS 伝票番号
,[VS_仕入伝票HF].[伝票区分]
,[VS_仕入伝票HF].[仕入先CD]
,[M_企業仕入先].[仕入先略称]
,[VS_仕入伝票HF].[仕入先営業所CD] AS 営業所CD
,ISNULL([M_仕入先営業所].[営業所名称], '') AS 営業所名
,[VS_仕入伝票HF].[精算仕入日]
,[VS_仕入伝票HF].[発注日]
,[VS_仕入伝票HF].[仕入日]
,[S_仕入伝票MF].[行番号]
,ISNULL([S_仕入伝票MF].[企業食材CD], '') AS 企業食材CD
,ISNULL([M_企業食材].[企業食材名称], '') AS 企業食材名称
,[S_仕入伝票MF].[業者食材CD]
,[M_業者企業食材].[業者食材名称]
,[M_業者企業食材].[規格]
,[M_業者企業食材].[発注入数] AS 入数
,ISNULL([S_仕入伝票MF].[発注数量], 0) AS 発注数量
,ISNULL(M_発注単位.単位名称, '') AS 発注単位
,ISNULL(M_単価単位.単位名称, '') AS 単位
,CASE WHEN [VS_仕入伝票HF].[伝票区分] = 1
      THEN [S_仕入伝票MF].[仕入数量] * (-1)
      ELSE [S_仕入伝票MF].[仕入数量]
 END AS 出荷数
,CASE WHEN dbo.fn_GetGetsudo([VS_仕入伝票HF].[精算仕入日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [S_仕入伝票MF].[店舗仕入単価]
      ELSE CASE WHEN [M_企業仕入先].[消費税計算方法区分] = 1 THEN [S_仕入伝票MF].[店舗税抜単価]
                WHEN [M_企業仕入先].[消費税計算方法区分] = 2 THEN [S_仕入伝票MF].[店舗税抜単価] + [S_仕入伝票MF].[店舗単価消費税]
                ELSE 0
           END
 END AS 店舗単価
,CASE WHEN [VS_仕入伝票HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE WHEN dbo.fn_GetGetsudo([VS_仕入伝票HF].[精算仕入日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
           THEN [S_仕入伝票MF].[店舗仕入金額]
      WHEN [M_企業仕入先].[消費税計算方法区分] = 1 AND [S_仕入伝票MF].[消費税区分] = 1
           THEN dbo.fn_金額計算_整数端数処理([S_仕入伝票MF].[店舗税抜単価] * [S_仕入伝票MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
      WHEN [M_企業仕入先].[消費税計算方法区分] = 2 AND [S_仕入伝票MF].[消費税区分] = 0
           THEN dbo.fn_金額計算_整数端数処理(([S_仕入伝票MF].[店舗税抜単価] + [S_仕入伝票MF].[店舗単価消費税]) * [S_仕入伝票MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
      ELSE [S_仕入伝票MF].[店舗仕入金額]
 END AS 店舗金額
,[M_企業仕入先].[消費税計算区分] AS 税出力区分
,[VS_仕入伝票HF].[店舗伝票金額_外税対象] AS 外税対象金額
,CASE WHEN dbo.fn_GetGetsudo([VS_仕入伝票HF].[精算仕入日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [VS_仕入伝票HF].[店舗伝票金額_外税消費税]
      ELSE [VS_仕入伝票HF].[店舗伝票金額_外税消費税] + [VS_仕入伝票HF].[店舗伝票金額_内税消費税]
 END AS 伝票消費税
,[VS_仕入伝票HF].[店舗伝票金額_内税込] AS 店舗伝票合計金額
,[VS_仕入伝票HF].[伝票金額_内税込] AS 伝票合計金額
,1 AS 選択ﾌﾗｸﾞ
,[VS_仕入伝票HF].[伝票発行区分]
,CASE WHEN [S_仕入伝票MF].[消費税区分] = 2 THEN 0
      ELSE CASE WHEN [S_仕入伝票MF].[消費税率区分] = 1 OR [VS_仕入伝票HF].[旧税率ﾌﾗｸﾞ] = 1
                THEN ISNULL([VS_仕入伝票HF].[消費税率], 0)
                ELSE ISNULL([VS_仕入伝票HF].[消費税率_軽減], 0)
           END
 END AS 税率
,ISNULL([S_伝票明細備考].[明細備考], '') AS 出荷明細備考
,CASE WHEN dbo.fn_GetGetsudo([VS_仕入伝票HF].[精算仕入日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN '単価'
      ELSE CASE WHEN [M_企業仕入先].[消費税計算方法区分] = 1 THEN '税抜単価'
                WHEN [M_企業仕入先].[消費税計算方法区分] = 2 THEN '税込単価'
                ELSE ''
           END
 END AS 単価ラベル
,CASE WHEN [M_企業仕入先].[消費税計算区分] = 1
        AND [M_企業仕入先].[適格請求書発行事業者登録番号出力区分] = 3 THEN
            CASE
                 WHEN [VS_仕入伝票HF].[精算仕入日] >= [M_企業仕入先].[企業発行適格請求書_新事業者区分開始日] THEN
                      CASE WHEN [M_企業仕入先].[企業発行適格請求書_新事業者区分] = 1 THEN
                                CASE WHEN [VS_仕入伝票HF].[精算仕入日] >= [M_企業仕入先].[企業発行適格請求書_事業者登録番号出力適用日]
                                     THEN [M_企業仕入先].[企業発行適格請求書_仕入先登録番号]
                                     ELSE ''
                                END
                           WHEN [M_企業仕入先].[企業発行適格請求書_新事業者区分] = 2 THEN ''
                           WHEN [M_企業仕入先].[企業発行適格請求書_新事業者区分] = 0 THEN
                                CASE
                                     WHEN [VS_仕入伝票HF].[精算仕入日] >= [M_仕入先].[新事業者区分開始日] THEN
                                          CASE
                                               WHEN [M_仕入先].[新事業者区分] = 1 AND [VS_仕入伝票HF].[精算仕入日] >= [M_仕入先].[事業者登録番号出力適用日]
                                               THEN [M_仕入先].[適格請求書発行事業者登録番号]
                                               ELSE ''
                                          END
                                     ELSE
                                          CASE
                                               WHEN [M_仕入先].[事業者区分] = 1 AND [VS_仕入伝票HF].[精算仕入日] >= [M_仕入先].[事業者登録番号出力適用日]
                                               THEN [M_仕入先].[適格請求書発行事業者登録番号]
                                               ELSE ''
                                          END
                                END
                      END
                 ELSE
                      CASE WHEN [M_企業仕入先].[企業発行適格請求書_事業者区分] = 1 THEN
                                CASE WHEN [VS_仕入伝票HF].[精算仕入日] >= [M_企業仕入先].[企業発行適格請求書_事業者登録番号出力適用日]
                                     THEN [M_企業仕入先].[企業発行適格請求書_仕入先登録番号]
                                     ELSE ''
                                END
                           WHEN [M_企業仕入先].[企業発行適格請求書_事業者区分] = 2 THEN ''
                           WHEN [M_企業仕入先].[企業発行適格請求書_事業者区分] = 0 THEN
                                CASE
                                     WHEN [VS_仕入伝票HF].[精算仕入日] >= [M_仕入先].[新事業者区分開始日] THEN
                                          CASE
                                               WHEN [M_仕入先].[新事業者区分] = 1 AND [VS_仕入伝票HF].[精算仕入日] >= [M_仕入先].[事業者登録番号出力適用日]
                                               THEN [M_仕入先].[適格請求書発行事業者登録番号]
                                               ELSE ''
                                          END
                                     ELSE
                                          CASE
                                               WHEN [M_仕入先].[事業者区分] = 1 AND [VS_仕入伝票HF].[精算仕入日] >= [M_仕入先].[事業者登録番号出力適用日]
                                               THEN [M_仕入先].[適格請求書発行事業者登録番号]
                                               ELSE ''
                                          END
                                END
                      END
            END
      ELSE ''
 END AS 適格請求書発行事業者番号
,ISNULL([VS_仕入伝票HF].[返品元年月], '') AS 返品元年月
,[M_企業仕入先].[企業発行適格請求書_確認メッセージ] AS 適格請求書_確認メッセージ
,[VS_仕入伝票HF].[旧税率ﾌﾗｸﾞ] AS 旧税率ﾌﾗｸﾞ
,[VS_仕入伝票HF].[店舗伝票金額_税抜] AS 合計欄_税抜合計
,[VS_仕入伝票HF].[店舗伝票金額_消費税] AS 合計欄_消費税
,[VS_仕入伝票HF].[店舗伝票金額_税込] AS 合計欄_税込合計
,CASE WHEN [VS_仕入伝票HF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [VS_仕入伝票HF].[店舗伝票金額_旧税率_税抜]
 END AS 合計欄_旧税率_税抜合計
,CASE WHEN [VS_仕入伝票HF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [VS_仕入伝票HF].[店舗伝票金額_旧税率_消費税]
 END AS 合計欄_旧税率_消費税
,CASE WHEN [VS_仕入伝票HF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [VS_仕入伝票HF].[店舗伝票金額_旧税率_税込]
 END AS 合計欄_旧税率_税込合計
,CASE WHEN [VS_仕入伝票HF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [VS_仕入伝票HF].[店舗伝票金額_旧税率_内税対象] + [VS_仕入伝票HF].[店舗伝票金額_旧税率_外税対象]
 END AS 合計欄_旧税率_内税込合計
,[VS_仕入伝票HF].[消費税率_軽減] AS 合計欄_軽減税率_税率値
,[VS_仕入伝票HF].[店舗伝票金額_軽減税率_税抜] AS 合計欄_軽減税率_税抜合計
,[VS_仕入伝票HF].[店舗伝票金額_軽減税率_消費税] AS 合計欄_軽減税率_消費税
,[VS_仕入伝票HF].[店舗伝票金額_軽減税率_税込] AS 合計欄_軽減税率_税込合計
,[VS_仕入伝票HF].[店舗伝票金額_軽減税率_内税対象] + [VS_仕入伝票HF].[店舗伝票金額_軽減税率_外税対象] AS 合計欄_軽減税率_内税込合計
,CASE WHEN [VS_仕入伝票HF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 8
      ELSE [VS_仕入伝票HF].[消費税率]
 END AS 合計欄_標準税率_税率値
,CASE WHEN [VS_仕入伝票HF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [VS_仕入伝票HF].[店舗伝票金額_旧税率_税抜]
      ELSE [VS_仕入伝票HF].[店舗伝票金額_標準税率_税抜]
 END AS 合計欄_標準税率_税抜合計
,CASE WHEN [VS_仕入伝票HF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [VS_仕入伝票HF].[店舗伝票金額_旧税率_消費税]
      ELSE [VS_仕入伝票HF].[店舗伝票金額_標準税率_消費税]
 END AS 合計欄_標準税率_消費税
,CASE WHEN [VS_仕入伝票HF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [VS_仕入伝票HF].[店舗伝票金額_旧税率_税込]
      ELSE [VS_仕入伝票HF].[店舗伝票金額_標準税率_税込]
 END AS 合計欄_標準税率_税込合計
,CASE WHEN [VS_仕入伝票HF].[精算仕入日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [VS_仕入伝票HF].[店舗伝票金額_旧税率_内税対象] + [VS_仕入伝票HF].[店舗伝票金額_旧税率_外税対象]
      ELSE [VS_仕入伝票HF].[店舗伝票金額_標準税率_内税対象] + [VS_仕入伝票HF].[店舗伝票金額_標準税率_外税対象]
 END AS 合計欄_標準税率_内税込合計
,[VS_仕入伝票HF].[店舗伝票金額_非課税対象] AS 合計欄_非課税合計
,[M_企業仕入先].[消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度], [M_企業仕入先].[締日], 1), 10) AS 消費税計算方法切替日
  FROM [VS_仕入伝票HF] WITH(NOLOCK)
  LEFT JOIN [S_仕入伝票MF] WITH(NOLOCK)
    ON [VS_仕入伝票HF].[企業CD]       = [S_仕入伝票MF].[企業CD]
   AND [VS_仕入伝票HF].[企業伝票番号] = [S_仕入伝票MF].[企業伝票番号]
  LEFT JOIN (
       SELECT [S_仕入伝票MF].[企業CD]
             ,[S_仕入伝票MF].[企業伝票番号]
             ,SUM([S_仕入伝票MF].[店舗仕入金額]) AS 店舗合計金額
             ,SUM([S_仕入伝票MF].[仕入金額]) AS 合計金額
         FROM [S_仕入伝票HF] WITH(NOLOCK)
        INNER JOIN [S_仕入伝票MF] WITH(NOLOCK)
           ON [S_仕入伝票MF].[企業CD]       = [S_仕入伝票HF].[企業CD]
          AND [S_仕入伝票MF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
        WHERE [S_仕入伝票HF].[企業CD] = :kigyoCode_001
        GROUP BY
              [S_仕入伝票MF].[企業CD]
             ,[S_仕入伝票MF].[企業伝票番号]
  ) AS 仕入伝票MF_集計
    ON 仕入伝票MF_集計.[企業CD]       = [VS_仕入伝票HF].[企業CD]
   AND 仕入伝票MF_集計.[企業伝票番号] = [VS_仕入伝票HF].[企業伝票番号]
 INNER JOIN [M_企業] WITH(NOLOCK)
    ON [M_企業].[企業CD] = [VS_仕入伝票HF].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [VS_仕入伝票HF].[企業CD]
   AND [M_店舗].[店舗CD] = [VS_仕入伝票HF].[店舗CD]
  LEFT JOIN [M_部門] WITH(NOLOCK)
    ON [M_部門].[企業CD] = [VS_仕入伝票HF].[企業CD]
   AND [M_部門].[店舗CD] = [VS_仕入伝票HF].[店舗CD]
   AND [M_部門].[部門CD] = [VS_仕入伝票HF].[部門CD]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD]   = [VS_仕入伝票HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [VS_仕入伝票HF].[仕入先CD]
 INNER JOIN [M_仕入先] WITH(NOLOCK)
    ON [M_仕入先].[仕入先CD] = [VS_仕入伝票HF].[仕入先CD]
  LEFT JOIN [M_企業食材] WITH(NOLOCK)
    ON [M_企業食材].[企業CD]     = [VS_仕入伝票HF].[企業CD]
   AND [M_企業食材].[企業食材CD] = [S_仕入伝票MF].[企業食材CD]
  LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
    ON [M_業者企業食材].[企業CD]     = [VS_仕入伝票HF].[企業CD]
   AND [M_業者企業食材].[業者CD]     = [VS_仕入伝票HF].[仕入先CD]
   AND [M_業者企業食材].[業者食材CD] = [S_仕入伝票MF].[業者食材CD]
  LEFT JOIN [M_単位] AS M_発注単位 WITH(NOLOCK)
    ON M_発注単位.[単位CD] = [M_業者企業食材].[発注単位]
  LEFT JOIN [M_単位] AS M_単価単位 WITH(NOLOCK)
    ON M_単価単位.[単位CD] = [M_業者企業食材].[単価単位]
  LEFT JOIN [M_取引設定] WITH(NOLOCK)
    ON [M_取引設定].[企業CD]   = [VS_仕入伝票HF].[企業CD]
   AND [M_取引設定].[仕入先CD] = [VS_仕入伝票HF].[仕入先CD]
  LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
    ON [M_仕入先営業所].[仕入先CD] = [VS_仕入伝票HF].[仕入先CD]
   AND [M_仕入先営業所].[営業所CD] = [VS_仕入伝票HF].[仕入先営業所CD]
  LEFT JOIN [S_伝票明細備考] WITH(NOLOCK)
    ON [S_伝票明細備考].[企業CD]       = [S_仕入伝票MF].[企業CD]
   AND [S_伝票明細備考].[企業伝票番号] = [S_仕入伝票MF].[企業伝票番号]
   AND [S_伝票明細備考].[行番号]       = [S_仕入伝票MF].[行番号]
 INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
    ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 WHERE [VS_仕入伝票HF].[企業CD] = :kigyoCode_002
   AND [VS_仕入伝票HF].[店舗CD] = :tenpoCode
   AND [VS_仕入伝票HF].[企業伝票番号] = :denpyoNo
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindStrValue('kigyoCode_001', $requestData['kigyoCode']);
        $stmt->bindStrValue('kigyoCode_002', $requestData['kigyoCode']);
        $stmt->bindStrValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo']);
        return $stmt->executeSql();
    }

    /**
     * 伝票別税種別合計情報の取得処理。
     *
     * @param string $createDateTime 作成日時
     * @return array 伝票別税種別合計情報
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException 抽出データ無し時。
     */
    public function selectDenpyoSumInfo(string $createDateTime): array
    {
        $sql = <<<SQL
SELECT [企業CD]
      ,[伝票番号]
      ,[税出力区分]
      ,SUM([店舗伝票合計金額]) AS 合計金額
      ,SUM([合計欄_税抜合計]) AS 合計欄_税抜合計
      ,SUM([合計欄_消費税]) AS 合計欄_消費税
      ,SUM([合計欄_税込合計]) AS 合計欄_税込合計
      ,SUM([合計欄_旧税率_税抜合計]) AS 合計欄_旧税率_税抜合計
      ,SUM([合計欄_旧税率_消費税]) AS 合計欄_旧税率_消費税
      ,SUM([合計欄_旧税率_税込合計]) AS 合計欄_旧税率_税込合計
      ,SUM([合計欄_旧税率_内税込合計]) AS 合計欄_旧税率_内税込合計
      ,SUM([合計欄_軽減税率_税率値]) AS 合計欄_軽減税率_税率値
      ,SUM([合計欄_軽減税率_税抜合計]) AS 合計欄_軽減税率_税抜合計
      ,SUM([合計欄_軽減税率_消費税]) AS 合計欄_軽減税率_消費税
      ,SUM([合計欄_軽減税率_税込合計]) AS 合計欄_軽減税率_税込合計
      ,SUM([合計欄_軽減税率_内税込合計]) AS 合計欄_軽減税率_内税込合計
      ,SUM([合計欄_標準税率_税率値]) AS 合計欄_標準税率_税率値
      ,SUM([合計欄_標準税率_税抜合計]) AS 合計欄_標準税率_税抜合計
      ,SUM([合計欄_標準税率_消費税]) AS 合計欄_標準税率_消費税
      ,SUM([合計欄_標準税率_税込合計]) AS 合計欄_標準税率_税込合計
      ,SUM([合計欄_標準税率_内税込合計]) AS 合計欄_標準税率_内税込合計
      ,SUM([合計欄_非課税合計]) AS 合計欄_非課税合計
      ,[消費税計算方法区分]
      ,[消費税計算方法切替日]
      ,[旧税率ﾌﾗｸﾞ]
      ,[精算仕入日]
  FROM [SVS_納品明細書k] WITH(NOLOCK)
 WHERE [作成日時]   = :createDateTime
   AND [SESSIONID]  = :aspitId
   AND [サーバー名] = :serverName
   AND [行番号]     = 1
 GROUP BY
       [企業CD]
      ,[伝票番号]
      ,[税出力区分]
      ,[消費税計算方法区分]
      ,[消費税計算方法切替日]
      ,[旧税率ﾌﾗｸﾞ]
      ,[精算仕入日]
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        return $stmt->selectFirstRow();
    }

    /**
     * 伝票別税種別合計情報の取得処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $denpyoSumInfo  伝票別税種別合計情報
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateDenpyoSumInfo(string $createDateTime, array $denpyoSumInfo): int
    {
        //1：合計行、2：旧税率、3：軽減/標準/非課税
        $tempInfo = [
            '合計欄_左_ラベル_1'  => '',
            '合計欄_左_ラベル_2'  => '',
            '合計欄_左_ラベル_3'  => '',
            '合計欄_左_金額_1' => '0',
            '合計欄_左_金額_2' => '0',
            '合計欄_左_金額_3' => '0',
            '合計欄_中_ラベル_1'  => '',
            '合計欄_中_ラベル_2'  => '',
            '合計欄_中_ラベル_3'  => '',
            '合計欄_中_金額_1' => '0',
            '合計欄_中_金額_2' => '0',
            '合計欄_中_金額_3' => '0',
            '合計欄_右_ラベル_1'  => '',
            '合計欄_右_ラベル_2'  => '',
            '合計欄_右_ラベル_3'  => '',
            '合計欄_右_金額_1' => '0',
            '合計欄_右_金額_2' => '0',
            '合計欄_右_金額_3' => '0',
        ];

        $index = 1;
        if ($denpyoSumInfo['税出力区分'] === '1') {
            //[M_企業仕入先].[消費得字計算区分]が伝票単位
            $tempInfo["合計欄_左_ラベル_{$index}"] = '税抜合計';
            $tempInfo["合計欄_左_金額_{$index}"] = $denpyoSumInfo['合計欄_税抜合計'];
            $tempInfo["合計欄_中_ラベル_{$index}"] = '消費税';
            $tempInfo["合計欄_中_金額_{$index}"] = $denpyoSumInfo['合計欄_消費税'];
            $tempInfo["合計欄_右_ラベル_{$index}"] = '税込合計';
            $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_税込合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_{$index}"] = '旧税率対象合計';
                $tempInfo["合計欄_左_金額_{$index}"] = $denpyoSumInfo['合計欄_旧税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_{$index}"] = '旧税率消費税';
                $tempInfo["合計欄_中_金額_{$index}"] = $denpyoSumInfo['合計欄_旧税率_消費税'];
                $tempInfo["合計欄_右_ラベル_{$index}"] = '旧税率税込合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_旧税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%対象合計';
                $tempInfo["合計欄_左_金額_{$index}"] = $denpyoSumInfo['合計欄_軽減税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%対象消費税';
                $tempInfo["合計欄_中_金額_{$index}"] = $denpyoSumInfo['合計欄_軽減税率_消費税'];
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_軽減税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%対象合計';
                $tempInfo["合計欄_左_金額_{$index}"] = $denpyoSumInfo['合計欄_標準税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%対象消費税';
                $tempInfo["合計欄_中_金額_{$index}"] = $denpyoSumInfo['合計欄_標準税率_消費税'];
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_標準税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_{$index}"] = '非課税';
                $tempInfo["合計欄_左_金額_{$index}"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } elseif ($denpyoSumInfo['消費税計算方法切替日'] > $denpyoSumInfo['精算仕入日']) {
            //インボイス非対応
            $tempInfo["合計欄_右_ラベル_{$index}"] = '合計金額';
            $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計金額'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = '旧税率合計金額';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_旧税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%合計金額';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_軽減税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%合計金額';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_標準税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = '非課税';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } elseif ($denpyoSumInfo['消費税計算方法区分'] === '1') {
            //インボイス対応後、税抜計算
            $tempInfo["合計欄_右_ラベル_{$index}"] = '税抜合計';
            $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_税抜合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = '旧税率税抜合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_旧税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税抜合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_軽減税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税抜合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_標準税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = '非課税';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } else {
            //インボイス対応後、税込計算
            $tempInfo["合計欄_右_ラベル_{$index}"] = '税込合計';
            $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_税込合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = '旧税率税込合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_旧税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_軽減税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_標準税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = '非課税';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        }

        //SQL構築
        $sql = <<<SQL
UPDATE [SVS_納品明細書k]
   SET [合計欄_左_ラベル_1] = :leftLabel_1
      ,[合計欄_左_ラベル_2] = :leftLabel_2
      ,[合計欄_左_ラベル_3] = :leftLabel_3
      ,[合計欄_左_金額_1] = :leftMoney_1
      ,[合計欄_左_金額_2] = :leftMoney_2
      ,[合計欄_左_金額_3] = :leftMoney_3
      ,[合計欄_中_ラベル_1] = :centerLabel_1
      ,[合計欄_中_ラベル_2] = :centerLabel_2
      ,[合計欄_中_ラベル_3] = :centerLabel_3
      ,[合計欄_中_金額_1] = :centerMoney_1
      ,[合計欄_中_金額_2] = :centerMoney_2
      ,[合計欄_中_金額_3] = :centerMoney_3
      ,[合計欄_右_ラベル_1] = :rightLabel_1
      ,[合計欄_右_ラベル_2] = :rightLabel_2
      ,[合計欄_右_ラベル_3] = :rightLabel_3
      ,[合計欄_右_金額_1] = :rightMoney_1
      ,[合計欄_右_金額_2] = :rightMoney_2
      ,[合計欄_右_金額_3] = :rightMoney_3
 WHERE [作成日時]   = :createDateTime
   AND [SESSIONID]  = :aspitId
   AND [サーバー名] = :serverName
   AND [企業CD]     = :kigyoCode
   AND [伝票番号]   = :denpyoNo
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('leftLabel_1', $tempInfo['合計欄_左_ラベル_1']);
        $stmt->bindStrValue('leftLabel_2', $tempInfo['合計欄_左_ラベル_2']);
        $stmt->bindStrValue('leftLabel_3', $tempInfo['合計欄_左_ラベル_3']);
        $stmt->bindDecValue('leftMoney_1', $tempInfo['合計欄_左_金額_1']);
        $stmt->bindDecValue('leftMoney_2', $tempInfo['合計欄_左_金額_2']);
        $stmt->bindDecValue('leftMoney_3', $tempInfo['合計欄_左_金額_3']);
        $stmt->bindStrValue('centerLabel_1', $tempInfo['合計欄_中_ラベル_1']);
        $stmt->bindStrValue('centerLabel_2', $tempInfo['合計欄_中_ラベル_2']);
        $stmt->bindStrValue('centerLabel_3', $tempInfo['合計欄_中_ラベル_3']);
        $stmt->bindDecValue('centerMoney_1', $tempInfo['合計欄_中_金額_1']);
        $stmt->bindDecValue('centerMoney_2', $tempInfo['合計欄_中_金額_2']);
        $stmt->bindDecValue('centerMoney_3', $tempInfo['合計欄_中_金額_3']);
        $stmt->bindStrValue('rightLabel_1', $tempInfo['合計欄_右_ラベル_1']);
        $stmt->bindStrValue('rightLabel_2', $tempInfo['合計欄_右_ラベル_2']);
        $stmt->bindStrValue('rightLabel_3', $tempInfo['合計欄_右_ラベル_3']);
        $stmt->bindDecValue('rightMoney_1', $tempInfo['合計欄_右_金額_1']);
        $stmt->bindDecValue('rightMoney_2', $tempInfo['合計欄_右_金額_2']);
        $stmt->bindDecValue('rightMoney_3', $tempInfo['合計欄_右_金額_3']);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindIntValue('kigyoCode', $denpyoSumInfo['企業CD']);
        $stmt->bindIntValue('denpyoNo', $denpyoSumInfo['伝票番号']);
        return $stmt->executeSql();
    }

    /**
     * 電子帳簿保存。
     * PS_電子帳簿データ_納品明細書_企業 実行
     *
     * @param string $createDateTime 作成日時
     * @throws AspitException DBエラー発生時
     */
    public function executePrcDenshiChobo(string $createDateTime)
    {
        //サブクエリの作成
        $subQuery = 'SELECT DISTINCT 企業CD , 伝票番号 AS 企業伝票番号 , 作成日時 FROM SVS_納品明細書k WHERE 作成日時 = \'' . $createDateTime . '\' AND SESSIONID = \'' . $this->getAspitID() . '\'';
        $subQuery = rtrim($subQuery, '\'') . '\'';

        //[PS_電子帳簿データ_納品明細書_企業] 作成日時 ユーザID サブクエリ(企業CD、企業伝票番号、作成日時)
        $sql = 'EXECUTE [dbo].[PS_電子帳簿データ_納品明細書_企業] :createDateTime, :userId, :subQuery';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('subQuery', $subQuery);
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PS_電子帳簿データ_納品明細書_企業');
    }

    /**
     * ワーク存在チェックと帳票用SQL取得処理。
     *
     * @param string $createDateTime          作成日時
     * @param bool   $reducedTaxRateStartFlag 軽減税率開始フラグ（精算仕入日 >= 軽減税率開始日のときTrue）
     * @return string 帳票用SQL（※データなし時は空文字・※帳票用SQLはアドホッククエリ）
     * @throws AspitException DBエラー発生時
     */
    public function selectExistWorkAndGetPdfSql(string $createDateTime, bool $reducedTaxRateStartFlag): string
    {
        $aspitId = $this->getAspitID();
        //SQL構築
        if ($reducedTaxRateStartFlag) {
            $sql = <<<SQL
SELECT *
  FROM [SVS_納品明細書k]
 WHERE [作成日時]  = '{$createDateTime}'
   AND [SESSIONID] = '{$aspitId}'
   AND [選択ﾌﾗｸﾞ]  = 1
 ORDER BY [精算仕入日], [行番号]
SQL;
        } else {
            $sql = <<<SQL
SELECT *
  FROM [SVS_納品明細書]
 WHERE [作成日時]  = '{$createDateTime}'
   AND [SESSIONID] = '{$aspitId}'
   AND [選択ﾌﾗｸﾞ]  = 1
 ORDER BY [精算仕入日], [行番号]
SQL;
        }
        //存在チェック処理
        $stmt = $this->prepare($sql);
        if ($stmt->selectExistData()) {
            return $sql;
        } else {
            throw new AspitNoRecordException();
        }
    }

    /**
     * 伝票発行区分の更新処理。
     *
     * @param string $createDateTime          作成日時
     * @param bool   $reducedTaxRateStartFlag 軽減税率開始フラグ（精算仕入日 >= 軽減税率開始日のときTrue）
     * @param string $isDenshiChoboUser       電子帳簿保存利用ユーザ判定フラグ
     * @return int 更新件数
     * @throws AspitException DBエラー発生時
     */
    public function updateDenpyoPublishKubun(string $createDateTime, bool $reducedTaxRateStartFlag, string $isDenshiChoboUser): int
    {
        $return = 0;

        //SQL構築（仕入伝票）
        if ($reducedTaxRateStartFlag) {
            $sql = <<<SQL
UPDATE [S_仕入伝票HF]
   SET [伝票発行区分] = 1
 WHERE EXISTS (SELECT *
                 FROM [SVS_納品明細書k] WITH(NOLOCK)
                WHERE [SVS_納品明細書k].[作成日時]   = :createDateTime
                  AND [SVS_納品明細書k].[SESSIONID]  = :aspitId
                  AND [SVS_納品明細書k].[サーバー名] = :serverName
                  AND [SVS_納品明細書k].[企業CD]     = [S_仕入伝票HF].[企業CD]
                  AND [SVS_納品明細書k].[伝票番号]   = [S_仕入伝票HF].[企業伝票番号])
SQL;
        } else {
            $sql = <<<SQL
UPDATE [S_仕入伝票HF]
   SET [伝票発行区分] = 1
 WHERE EXISTS (SELECT *
                 FROM [SVS_納品明細書] WITH(NOLOCK)
                WHERE [SVS_納品明細書].[作成日時]   = :createDateTime
                  AND [SVS_納品明細書].[SESSIONID]  = :aspitId
                  AND [SVS_納品明細書].[サーバー名] = :serverName
                  AND [SVS_納品明細書].[企業CD]     = [S_仕入伝票HF].[企業CD]
                  AND [SVS_納品明細書].[伝票番号]   = [S_仕入伝票HF].[企業伝票番号])
SQL;
        }
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        $return += $stmt->executeSql();

        //SQL構築_電子帳簿データHF_納品明細書）
        if ($isDenshiChoboUser && $reducedTaxRateStartFlag) {
            //電子帳簿利用企業かつ、軽減税率開始日以降
            $sql = <<<SQL
UPDATE [S_電子帳簿データHF_納品明細書_企業]
   SET [伝票発行区分] = 1
 WHERE EXISTS (SELECT *
                 FROM [SVS_納品明細書k] WITH(NOLOCK)
                WHERE [SVS_納品明細書k].[作成日時]   = :createDateTime
                  AND [SVS_納品明細書k].[SESSIONID]  = :aspitId
                  AND [SVS_納品明細書k].[サーバー名] = :serverName
                  AND [SVS_納品明細書k].[企業CD]     = [S_電子帳簿データHF_納品明細書_企業].[企業CD]
                  AND [SVS_納品明細書k].[伝票番号]   = [S_電子帳簿データHF_納品明細書_企業].[企業伝票番号])
SQL;
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('serverName', gethostname());
            $return += $stmt->executeSql();
        }
        return $return;
    }

    /**
     * 伝票発行区分の更新処理。
     * S_電子帳簿データHF_納品明細書_企業
     *
     * @param string $createDateTime 作成日時
     * @return int 更新件数
     * @throws AspitException DBエラー発生時
     */
    public function updateDenpyoPublishKubunForDenshiChobo(string $createDateTime): int
    {
        //SQL構築（仕入伝票）
        $sql = <<<SQL
UPDATE [S_電子帳簿データHF_納品明細書_企業]
   SET [伝票発行区分] = 1
 WHERE EXISTS (SELECT *
                 FROM [SVS_納品明細書k] WITH(NOLOCK)
                WHERE [SVS_納品明細書k].[作成日時]   = :createDateTime
                  AND [SVS_納品明細書k].[SESSIONID]  = :aspitId
                  AND [SVS_納品明細書k].[サーバー名] = :serverName
                  AND [SVS_納品明細書k].[企業CD]     = [S_電子帳簿データHF_納品明細書_企業].[企業CD]
                  AND [SVS_納品明細書k].[伝票番号]   = [S_電子帳簿データHF_納品明細書_企業].[企業伝票番号])
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        return $stmt->executeSql();
    }

    /**
     * L_プレビューログFの登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $fileName       ファイル名
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function insertPreviewLogF(string $createDateTime, string $fileName): string
    {
        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, 'tsf050', $fileName);

        //SQL構築（保存先ﾌｧｲﾙﾊﾟｽのセット）
        $sql = <<<SQL
UPDATE [L_プレビューログF]
   SET [保存先ﾌｧｲﾙﾊﾟｽ] = :filePath
 WHERE [処理ID] = :shoriId
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('filePath', AspitPath::getPathOfPdf() . DS . $fileName);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->executeSql();

        return $shoriId;
    }
//endregion

    //トレイトの追加
    use GetsudoTrait;
}
