<?php
/**
 * Aspit
 *
 * @noinspection PhpConditionAlreadyCheckedInspection 結果が常にtrueになるという警告は抑止しておく
 * @noinspection PhpArrayWriteIsNotUsedInspection 配列の要素に使われない要素があるという警告を抑止しておく
 * @noinspection PhpUnnecessaryCurlyVarSyntaxInspection 波括弧が不要という警告は該当箇所が多すぎるので警告を抑止しておく
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu\Dao;

//インポート
use App\Common\Dao\Food\Juchu\JuchuDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\DenpyoTypeKubun;
use App\Common\Enum\Food\Juchu\DenpyoShubetsu;
use App\Common\Enum\Food\Master\DenpyoMeisaiInputTargetKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitPDOException;
use App\Common\Item\AspitItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\Food\GetsudoTrait;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Juchu\Item\Tjf060RequestData;


/**
 * 「売上伝票」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.3.11  No.18_015 軽減税率対応 s-57 新規作成 by 村井
 * @version  Rev 19.5.9   No.18_015 軽減税率対応 s-57 ロジック実装 by 川村
 * @version  Rev 19.11.1  明細取得処理レスポンス改善 by 川村
 * @version  Rev 19.12.3  売上伝票表示時のレスポンス対応 by 川村
 * @version  Rev 20.8.12  No.156 イートアンド様ホールディングス化に伴う分社化対応（s-1067） by 松尾
 * @version  Rev 22.3.10  No.318 レスポンス向上対応（s-1144） by 松尾
 * @version  Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.5.31  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 店舗毎単価対応 by 廣瀬
 * @version  Rev 23.11.8  V2A9-450 レスポンス向上対応 第2フェーズ（s-1208） by 鈴木隆士
 * @version  Rev 23.12.1  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 吉村
 * @version  Rev 24.2.7   V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 発注No表示対応 by 森口
 * @version  Rev 24.3.11  V2A9-935 適格請求書発行事業者情報 登録仕様の変更（s-1285）by 伊藤
 * @version  Rev 24.3.13  V2A9-1008 伝票の複写登録機能（s-1309）by 川上
 * @version  Rev 24.11.28  V2A9-1169 help-12400 売上伝票(tjf060)のデッドロックについて by 吉田
 * @version  Rev 24.11.19 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257）by 横尾
 * @version  Rev 25.1.6   V2A9-1081 トーホー様買掛案件の追加対応2次（s-1343） by 川村
 */
class Tjf060Dao extends JuchuDao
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
     * @return string 存在しないマスタ名
     * @throws AspitException DBエラー発生時
     */
    public function selectExistMasterList(array $criteria): string
    {
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            if (!$this->selectExistHacchuControl()) {
                return '発注基本';
            }
            $dao = new SelectboxShiiresakiDao($this->info);
            if (!$dao->selectExistList($criteria)) {
                return '仕入先';
            }
        } else {
            //企業リストの存在チェック
            $selectboxKigyoDao = new SelectboxKigyoDao($this->info);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                return '企業';
            }
        }
        //店舗リストの存在チェック
        $selectboxTenpoDao = new SelectboxTenpoDao($this->info);
        if (!$selectboxTenpoDao->selectExistList($criteria)) {
            return '店舗';
        }
        //チェックOK
        return '';
    }

    //region [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ]関連

    /**
     * [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ]=1のレコード有無
     *
     * @param bool $isChoai 帳合先の場合true
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistHacchuGroup(bool $isChoai): bool
    {
        //SQL構築
        if ($isChoai) {
            $sql = <<<SQL
SELECT * FROM [M_企業仕入先] WITH(NOLOCK)
 WHERE EXISTS
 (SELECT * FROM [M_ﾄｰﾎｰ取引帳合先店舗関連] WITH(NOLOCK)
   WHERE [M_ﾄｰﾎｰ取引帳合先店舗関連].[帳合仕入先CD] = :shiiresakiCode
     AND [M_企業仕入先].[企業CD] = [M_ﾄｰﾎｰ取引帳合先店舗関連].[企業CD]
     AND [M_企業仕入先].[仕入先CD] = [M_ﾄｰﾎｰ取引帳合先店舗関連].[メーカー仕入先CD]
 )
 AND [ﾄｰﾎｰ発注グループ利用フラグ] = 1
SQL;
        } else {
            $sql = <<<SQL
SELECT * FROM [M_企業仕入先] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [ﾄｰﾎｰ発注グループ利用フラグ] = 1
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 発注グループ利用判定処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $shiiresakiCode 仕入先CD
     * @return bool 発注グループ利用の場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUseHacchuGroup(string $kigyoCode, string $shiiresakiCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_企業仕入先] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [仕入先CD] = :shiiresakiCode
 AND [ﾄｰﾎｰ発注グループ利用フラグ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        //存在チェック
        return $stmt->selectExistData();
    }
    //endregion

    //region 帳合食材関連

    /**
     * 帳合仕入先と取引有無取得処理
     *
     * @return bool 帳合仕入先と取引がある場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistChoaiShokuzai(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 * FROM [M_ﾄｰﾎｰ取引帳合先店舗関連] WITH(NOLOCK)
 WHERE [メーカー仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 帳合先名取得
     *
     * @param string $choaiSakiCode 帳合仕入先CD
     * @return string 帳合先名
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectChoaiSakiName(string $choaiSakiCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT 仕入先略称
  FROM [M_仕入先] WITH(NOLOCK)
 WHERE [仕入先CD] = :choaiSakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('choaiSakiCode', $choaiSakiCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '帳合先無し';
        }
    }

    //endregion

    //region トーホー企業と取引があるかどうか関連

    /**
     * トーホー企業と取引があるかどうかの判定処理
     *
     * @return bool トーホー企業と取引がある場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistTohoTradeKigyo(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 * FROM [M_店舗仕入先選択] WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
 ON [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]
 AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
 WHERE EXISTS (SELECT * FROM [M_FTP企業管理_新] WITH(NOLOCK) WHERE [M_FTP企業管理_新].[企業CD] = [M_店舗仕入先選択].[企業CD])
 AND [M_店舗仕入先選択].[仕入先CD] = :shiiresakiCode
 AND [M_店舗仕入先選択].[店舗CD] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * トーホー企業かどうかの判定処理
     *
     * @param string $kigyoCode 企業CD
     * @return bool トーホー企業の場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectIsTohoTradeKigyo(string $kigyoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 * FROM [M_FTP企業管理_新] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //存在チェック
        return $stmt->selectExistData();
    }
    //endregion

    //region 直送先関連
    /**
     * 直送先名リストの取得処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $shiiresakiCode 仕入先CD
     * @return array 直送先名リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDirectDeliveryList(string $kigyoCode, string $tenpoCode, string $shiiresakiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [直送先名称]
 FROM [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH(NOLOCK)
 WHERE [直送先名称] > ''
   AND EXISTS
(SELECT * FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
 WHERE [S_入出荷予定伝票HF].[企業CD] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD]
 AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号]
 AND [S_入出荷予定伝票HF].[企業CD] = :kigyoCode
 AND [S_入出荷予定伝票HF].[店舗CD] = :tenpoCode
 AND [S_入出荷予定伝票HF].[仕入先CD] = :shiiresakiCode
 AND [S_入出荷予定伝票HF].[精算仕入日] >= FORMAT(DATEADD(MONTH, -6, GETDATE()), 'yyyy/MM/dd')
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        //１項目の全行取得
        return $stmt->selectFirstCol();
    }
    //endregion

    //region ヘッダ・明細情報用の関数群

    /**
     * 初期表示用ヘッダデータを取得
     *
     * @param Tjf060RequestData $requestMode
     * @return array ヘッダデータ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function getInitializeHeaderData(Tjf060RequestData $requestMode): array
    {
        return [
            '企業CD'              => $requestMode->kigyoCode(),
            '店舗CD'              => $requestMode->tenpoCode(),
            '部門CD'              => $requestMode->bumonCode(),
            '科目CD'              => $requestMode->kamokuCode(),
            '仕入先CD'            => $requestMode->shiiresakiCode(),
            '配送ﾊﾟﾀｰﾝCD'         => $requestMode->shiiresakiDeliveryPatternCode(),
            '納品日'              => $requestMode->nouhinDate(),
            '売上日'              => $requestMode->uriageDate(),
            'ﾋﾟｯｷﾝｸﾞ日'           => $requestMode->pickingDate(),
            '使用日'              => $requestMode->usefulDate(),
            '伝票区分'            => $requestMode->denpyoKubun(),
            'FC区分'              => $this->selectFCKubun($requestMode->kigyoCode(), $requestMode->tenpoCode()),
            '企業伝票番号'        => '0',
            '元企業伝票番号'      => '',
            '仕入先伝票番号'      => '0',
            '発注書兼納品書番号'  => '0',
            '企業略称'            => '',
            '店舗名称'            => '',
            '部門名称'            => '',
            '科目名称'            => '',
            '仕入先略称'          => '',
            '配送ﾊﾟﾀｰﾝ名称'       => '',
            '支払区分'            => $requestMode->paymentKubun(),
            '返品元年月'          => '',
            '旧税率ﾌﾗｸﾞ'          => $requestMode->oldTaxRateFlag(),
            '発注日'              => '',
            '買掛締年月日'        => '',
            '仕入_精算仕入日'     => '',
            '仕入_科目CD'         => '',
            '仕入_旧税率ﾌﾗｸﾞ'     => '',
            '仕入_返品元年月'     => '',
            '備考'                => '',
            '企業備考'            => '',
            '更新日付'            => date_create()->format(DateTimeUtility::DATE_TIME),
            'ﾏｽﾀ単価自動反映区分' => '0',
            '伝票制御区分'        => '',
            '違算ﾌﾗｸﾞ'            => '0',
            '企業CD_ｻﾌﾞMF'        => '0',
            '仕入先営業所CD'      => $requestMode->eigyoshoCode(),
            '帳合仕入先CD'        => '0',
            '帳合先名'            => '',
            '伝票種別'            => $requestMode->denpyoType(),
            '直送先名称'          => $requestMode->directDelivery(),
            '直送先郵便番号'      => '',
            '直送先住所'          => '',
            '直送先電話番号'      => '',
            '直送備考'            => '',
        ];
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
                '食材ID'                          => '',
                '業者食材CD'                      => '',
                '業者食材名称'                    => '',
                '規格'                            => '',
                '取扱終了日'                      => '9999/99/99',
                '諸口区分'                        => '',
                '相場品区分'                      => '',
                '消費税区分'                      => '',
                '消費税率区分'                    => '',
                '消費税率区分名称'                => '',
                '数量'                            => '',
                '単価'                            => '',
                '単価単位名称'                    => '',
                '発注数量'                        => '',
                '発注入数'                        => '',
                '発注単位名称'                    => '',
                '小数発注'                        => '',
                '金額'                            => '',
                '店舗金額'                        => '',
                '本部売価'                        => '',
                '仕入単価'                        => '',
                '店舗単価'                        => '',
                '店舗売価'                        => '',
                '本部旧売価'                      => '',
                '本部新売価'                      => '',
                '業者本部旧売価'                  => '',
                '業者本部新売価'                  => '',
                '前回本部旧売価'                  => '',
                '前回本部新売価'                  => '',
                '業者前回本部旧売価'              => '',
                '業者前回本部新売価'              => '',
                '元店舗旧売価'                    => '',
                '元店舗新売価'                    => '',
                '業者店舗旧売価'                  => '',
                '業者店舗新売価'                  => '',
                '前回店舗旧売価'                  => '',
                '前回店舗新売価'                  => '',
                '業者前回店舗旧売価'              => '',
                '業者前回店舗新売価'              => '',
                '店舗旧単価適用区分'              => '',
                '店舗新単価適用区分'              => '',
                '業者店舗旧単価適用区分'          => '',
                '業者店舗新単価適用区分'          => '',
                '店舗売価_本部単価連動用'         => '',
                '店舗単価適用区分_本部単価連動用' => '',
                'UP率'                            => '',
                'UP額'                            => '',
                'VM単価の使用判断'                 => '',
                '端数処理区分'                    => '',
                '端数桁数'                        => '',
                '伝票明細入力対象区分'            => DenpyoMeisaiInputTargetKubun::NOT_TARGET,
                '明細備考'                        => '',
                '実施日'                          => '',
                '提供時間CD'                      => '0',
                '提供時間名称'                    => '',
                '食種名'                          => '',
                '料理名'                          => '',
                '摘要名称'                        => '',
                '摘要文言'                        => '',
                '食材削除ﾌﾗｸﾞ'                    => '',
                '仕入_消費税区分'                 => '',
                '仕入_消費税率区分'               => '',
                '仕入_仕入数量'                   => '',
                '仕入_仕入単価'                   => '',
                '仕入_仕入金額'                   => '',
                '仕入_店舗仕入単価'               => '',
                '仕入_店舗仕入金額'               => '',
                '仕入_実施日'                     => '',
                '仕入_提供時間CD'                 => '',
                '仕入_提供時間名称'               => '',
                '仕入_食種名'                     => '',
                '仕入_料理名'                     => '',
            ];
        }
        return $list;
    }

    /**
     * ヘッダ情報の取得
     *
     * @param Tjf060RequestData $requestMode 遷移元引継値
     * @return array ヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectHeaderDataByRequestMode(Tjf060RequestData $requestMode): array
    {
        return $this->selectHeaderData($requestMode->fromTjf040(), $requestMode->kigyoCode(), $requestMode->denpyoNumber(), $requestMode->isReturnOrDiffer());
    }

    /**
     * ヘッダ情報の取得
     *
     * ・Tjf040から遷移した場合・・・・・・・・・S_入出荷予定伝票 関連から取得。
     * ・それ以外(Tjf050, Guf020)からの場合・・・S_売上伝票 関連から取得。
     * ・TOHO関連情報（帳合仕入先CD,帳合先名,伝票種別,直送先名称,直送先郵便番号,直送先住所,直送先電話番号,直送備考）・・・S_ﾄｰﾎｰ発注伝票付加情報HFから取得
     *
     * @param bool   $fromTjf040        遷移元がTJF040の場合true
     * @param string $kigyoCode         企業CD
     * @param string $kigyoDenpyoNumber 企業伝票番号
     * @param bool   $isReturnOrDiffer  true：返品・差分登録時、false：それ以外
     * @return array ヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectHeaderData(bool $fromTjf040, string $kigyoCode, string $kigyoDenpyoNumber, bool $isReturnOrDiffer): array
    {
        //SQL構築
        //====================================
        // SELECT句
        //====================================
        $sql = /** @lang text */
            <<<SQL
SELECT
  [WORK_HF].[企業伝票番号]
 ,[WORK_HF].[元企業伝票番号]
 ,[WORK_HF].[伝票区分]
 ,[WORK_HF].[支払区分]
 ,[WORK_HF].[出荷日] AS [納品日]
 ,[WORK_HF].[売上日]
 ,ISNULL([WORK_HF].[発注日], '') AS [発注日]
 ,[WORK_HF].[企業CD]
 ,[WORK_HF].[店舗CD]
 ,[WORK_HF].[部門CD]
 ,[WORK_HF].[科目CD]
 ,[WORK_HF].[仕入先CD]
 ,[WORK_HF].[仕入先営業所CD]
 ,[WORK_HF].[摘要設定]
 ,[WORK_HF].[更新日付]
 ,[WORK_HF].[更新ﾌﾗｸﾞ]
 ,[WORK_HF].[旧税率ﾌﾗｸﾞ]
 ,CASE WHEN [WORK_HF].[返品元年月] > '' THEN [WORK_HF].[返品元年月] ELSE '' END AS [返品元年月]
 ,ISNULL([WORK_SUB_HF].[配送ﾊﾟﾀｰﾝCD], 0) AS [配送ﾊﾟﾀｰﾝCD]
 ,ISNULL([WORK_SUB_HF].[ﾋﾟｯｷﾝｸﾞ日], '') AS [ﾋﾟｯｷﾝｸﾞ日]
 ,ISNULL([WORK_SUB_HF].[消費税率], 0) AS [消費税率]
 ,ISNULL([WORK_SUB_MF].[発注書兼納品書番号], 0) AS [発注書兼納品書番号]
 ,ISNULL([WORK_SUB_MF].[実施日], '') AS [使用日]
 ,ISNULL([WORK_SUB_MF].[企業CD], '0') AS [企業CD_ｻﾌﾞMF]
 ,[M_企業].[企業略称]
 ,[M_店舗].[店舗名称]
 ,[M_部門].[部門名称]
 ,[M_科目].[科目名称]
 ,[M_企業仕入先].[仕入先略称]
 ,[M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ]
 ,[M_仕入先営業所].[営業所名称]
 ,[M_店舗].[FC区分]
 ,CASE WHEN dbo.fn_GetGetsudo([S_仕入伝票HF].[精算仕入日], [M_企業仕入先].[締日], 1) <> dbo.fn_GetGetsudo([WORK_HF].[売上日], [M_企業仕入先].[締日], 1)
       THEN 1
       WHEN [M_ｺﾝﾄﾛｰﾙ].[新消費税開始日] > [S_仕入伝票HF].[精算仕入日]
       THEN CASE WHEN     (ISNULL([S_仕入伝票HF].[店舗伝票合計金額], 0) + ISNULL([S_仕入伝票HF].[店舗伝票外税消費税金額], 0)) = ([WORK_HF].[店舗伝票合計金額] + [WORK_HF].[店舗伝票外税消費税金額])
                      AND (ISNULL([S_仕入伝票HF].[伝票合計金額], 0)     + ISNULL([S_仕入伝票HF].[伝票外税消費税金額], 0))     = ([WORK_HF].[伝票合計金額]     + [WORK_HF].[伝票外税消費税金額])
                 THEN 0
                 ELSE 1
            END
       ELSE CASE WHEN     (ISNULL([S_仕入伝票HF].[店舗伝票合計金額], 0)       - ISNULL([S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額], 0)) = ([WORK_HF].[店舗伝票合計金額]       - [WORK_SUB_HF].[店舗伝票内税消費税金額])
                      AND (ISNULL([S_仕入伝票HF].[伝票合計金額], 0)           - ISNULL([S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額], 0))     = ([WORK_HF].[伝票合計金額]           - [WORK_SUB_HF].[伝票内税消費税金額])
                      AND (ISNULL([S_仕入伝票HF].[店舗伝票外税消費税金額], 0) + ISNULL([S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額], 0)) = ([WORK_HF].[店舗伝票外税消費税金額] + [WORK_SUB_HF].[店舗伝票内税消費税金額])
                      AND (ISNULL([S_仕入伝票HF].[伝票外税消費税金額], 0)     + ISNULL([S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額], 0))     = ([WORK_HF].[伝票外税消費税金額]     + [WORK_SUB_HF].[伝票内税消費税金額])
                      AND ISNULL([S_仕入伝票ｻﾌﾞHF].[伝票非課税対象金額], 0)                                                            = [WORK_SUB_HF].[伝票非課税対象金額]
                      AND ISNULL([S_仕入伝票HF].[旧税率ﾌﾗｸﾞ], 0)                                                                       = [WORK_HF].[旧税率ﾌﾗｸﾞ]
                 THEN 0
                 ELSE 1
            END
  END AS [違算ﾌﾗｸﾞ]
 ,0 AS [在庫管理制御ﾌﾗｸﾞ]
 ,[M_企業仕入先].[伝票制御区分]
 ,ISNULL([S_仕入伝票HF].[備考], '') AS [企業備考]
 ,ISNULL([S_仕入伝票HF].[科目CD], 0) AS [仕入_科目CD]
 ,ISNULL([S_仕入伝票HF].[旧税率ﾌﾗｸﾞ], 0) AS [仕入_旧税率ﾌﾗｸﾞ]
 ,ISNULL([S_仕入伝票HF].[返品元年月], 0) AS [仕入_返品元年月]
 ,ISNULL([S_仕入伝票ｻﾌﾞHF].[消費税率], 0) AS [仕入_消費税率]
 ,ISNULL([S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ], 0) AS [出荷確定ﾌﾗｸﾞ]
 ,CASE WHEN ISNULL([WORK_SUB_HF].[配送ﾊﾟﾀｰﾝCD], 0) = 0 THEN '基本配送' ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '') END AS [配送ﾊﾟﾀｰﾝ名称]
 ,ISNULL([M_発注ｺﾝﾄﾛｰﾙ].[使用開始日], '0000/00/00') AS [使用開始日]
 ,[S_ﾄｰﾎｰ発注伝票付加情報HF].[発注NO]
 ,ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD], 0) AS [帳合仕入先CD]
 ,ISNULL(帳合仕入先.[仕入先略称], '') AS [帳合先名]
 ,ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票種別], 0) AS [伝票種別]
 ,ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[直送先名称], '') AS [直送先名称]
 ,ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[直送先郵便番号], '') AS [直送先郵便番号]
 ,ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[直送先住所], '') AS [直送先住所]
 ,ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[直送先電話番号], '') AS [直送先電話番号]
 ,ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[直送備考], '') AS [直送備考]
SQL;
        //引継情報によって取得項目を制御（3分岐）
        if ($isReturnOrDiffer) {
            if ($fromTjf040) {
// ① - 差分・返品伝票登録画面かつ、未出荷一覧から遷移
                $sql .= <<<PARTS
 ,ISNULL([S_仕入伝票HF].[精算仕入日], '') AS [仕入_精算仕入日]
 ,ISNULL([S_仕入伝票HF].[精算仕入日], '') AS [仕入_買掛日]
PARTS;
            } else {
// ② - 差分・返品伝票登録画面かつ、出荷確定一覧 or 売掛明細照合 から遷移
                $sql .= <<<PARTS
 ,'' AS [仕入_精算仕入日]
 ,'' AS [仕入_買掛日]
PARTS;
            }
        } else {
// ③ - 差分・返品伝票登録画面を除く
            $sql .= <<<PARTS
 ,ISNULL([S_仕入伝票HF].[精算仕入日], '') AS [仕入_精算仕入日]
 ,'' AS [仕入_買掛日]
PARTS;
        }

        if ($fromTjf040) {
            $sql .= <<<PARTS
 ,ISNULL([WORK_HF].[仕入先伝票番号], 0) AS [仕入先伝票番号]
 ,'' AS [備考]
 ,[WORK_HF].[検品ﾌﾗｸﾞ]
PARTS;
        } else {
            $sql .= <<<PARTS
 ,ISNULL([WORK_HF].[仕入先企業伝票番号], 0) AS [仕入先伝票番号]
 ,ISNULL([WORK_HF].[備考], '') AS [備考]
 ,CASE WHEN ISNULL([S_仕入伝票HF].[企業伝票番号], 0) > 0 THEN 1 ELSE 0 END AS [検品ﾌﾗｸﾞ]
PARTS;
        }

        //====================================
        // FROM ～ JOIN句
        //====================================
        $sql .= <<<PARTS
FROM (
PARTS;
        if ($fromTjf040) {
            $sql .= <<<PARTS
  SELECT
    *
   ,[仕入日] AS [出荷日]
   ,[精算仕入日] AS [売上日]
  FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
  WHERE [企業CD] = :kigyoCode
    AND [企業伝票番号]= :kigyoDenpyoNumber
PARTS;
            $subHfTable = 'S_入出荷予定伝票ｻﾌﾞHF';
            $mfTable = 'S_入出荷予定伝票MF';
            $subMfTable = 'S_入出荷予定伝票ｻﾌﾞMF';
        } else {
            $sql .= <<<PARTS
  SELECT *
  FROM [S_売上伝票HF] WITH(NOLOCK)
  WHERE [企業CD] = :kigyoCode
    AND [企業伝票番号]= :kigyoDenpyoNumber
PARTS;
            $subHfTable = 'S_売上伝票ｻﾌﾞHF';
            $mfTable = 'S_売上伝票MF';
            $subMfTable = 'S_売上伝票ｻﾌﾞMF';
        }

        $sql .= <<<PARTS
) AS [WORK_HF]
LEFT JOIN [{$subHfTable}] AS [WORK_SUB_HF] WITH(NOLOCK)
  ON [WORK_HF].[企業CD] = [WORK_SUB_HF].[企業CD]
  AND [WORK_HF].[企業伝票番号] = [WORK_SUB_HF].[企業伝票番号]
LEFT JOIN (
  SELECT
    [企業CD]
   ,[企業伝票番号]
   ,[発注書兼納品書番号]
   ,[実施日]
  FROM [{$subMfTable}] WITH(NOLOCK)
  WHERE [行番号] = 1
) AS [WORK_SUB_MF]
  ON [WORK_HF].[企業CD] = [WORK_SUB_MF].[企業CD]
  AND [WORK_HF].[企業伝票番号] = [WORK_SUB_MF].[企業伝票番号]
LEFT JOIN [S_入出荷予定伝票HF] WITH(NOLOCK)
  ON [WORK_HF].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [WORK_HF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
LEFT JOIN [S_仕入伝票HF] WITH(NOLOCK)
  ON [WORK_HF].[企業CD] = [S_仕入伝票HF].[企業CD]
  AND [WORK_HF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)
  ON [WORK_HF].[企業CD] = [S_仕入伝票ｻﾌﾞHF].[企業CD]
  AND [WORK_HF].[企業伝票番号] = [S_仕入伝票ｻﾌﾞHF].[企業伝票番号]
LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH(NOLOCK)
  ON [WORK_HF].[企業CD] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD]
  AND [WORK_HF].[企業伝票番号] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号]
LEFT JOIN [M_仕入先] AS 帳合仕入先 WITH(NOLOCK)
  ON 帳合仕入先.[仕入先CD] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD]
LEFT JOIN [M_企業] WITH(NOLOCK)
  ON [WORK_HF].[企業CD] = [M_企業].[企業CD]
LEFT JOIN [M_店舗] WITH(NOLOCK)
  ON [WORK_HF].[企業CD] = [M_店舗].[企業CD]
  AND [WORK_HF].[店舗CD] = [M_店舗].[店舗CD]
LEFT JOIN [M_部門] WITH(NOLOCK)
  ON [WORK_HF].[企業CD] = [M_部門].[企業CD]
  AND [WORK_HF].[店舗CD] = [M_部門].[店舗CD]
  AND [WORK_HF].[部門CD] = [M_部門].[部門CD]
LEFT JOIN [M_科目] WITH(NOLOCK)
  ON [WORK_HF].[企業CD] = [M_科目].[企業CD]
  AND [WORK_HF].[科目CD] = [M_科目].[科目CD]
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [WORK_HF].[企業CD] = [M_企業仕入先].[企業CD]
  AND [WORK_HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
  ON [M_仕入先営業所].[仕入先CD] = [WORK_HF].[仕入先CD]
  AND [M_仕入先営業所].[営業所CD] = [WORK_HF].[仕入先営業所CD]
LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  ON [WORK_SUB_HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [WORK_SUB_HF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
  AND [WORK_HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
LEFT JOIN [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
  ON [WORK_HF].[企業CD] = [M_発注ｺﾝﾄﾛｰﾙ].[企業CD]
INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
  ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
PARTS;
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //企業ユーザの場合
            $search = '0 AS [在庫管理制御ﾌﾗｸﾞ]';
            $replace = <<<REPLACE
 CASE WHEN EXISTS (
    SELECT * FROM [{$mfTable}] AS [WORK_MF] WITH(NOLOCK)
    WHERE [WORK_MF].[企業CD] = [WORK_HF].[企業CD]
      AND [WORK_MF].[企業伝票番号] = [WORK_HF].[企業伝票番号]
      AND NOT EXISTS (
        SELECT * FROM [M_食材在庫情報_卸] WITH(NOLOCK)
         WHERE [M_食材在庫情報_卸].[業者CD] = [WORK_HF].[仕入先CD]
           AND [M_食材在庫情報_卸].[業者食材CD] = [WORK_MF].[業者食材CD]
           AND [M_食材在庫情報_卸].[企業CD] = [WORK_HF].[企業CD]
           AND [M_食材在庫情報_卸].[在庫管理区分1] <> 0
      )
 )
 THEN 1
 ELSE 0
 END AS [在庫管理制御ﾌﾗｸﾞ]
REPLACE;
            $sql = str_replace($search, $replace, $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('kigyoDenpyoNumber', $kigyoDenpyoNumber);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 明細情報の取得
     *
     * @param Tjf060RequestData $requestMode 遷移元引継値
     * @param string            $tenpoCode   店舗CD
     * @return array 明細情報
     * @throws AspitDatabaseException
     */
    public function selectMeisaiDataByRequestMode(Tjf060RequestData $requestMode, string $tenpoCode): array
    {
        return $this->selectMeisaiData($requestMode->fromTjf040(), $requestMode->kigyoCode(), $requestMode->shiiresakiCode(), $requestMode->denpyoNumber(), $tenpoCode);
    }

    /**
     * 明細情報の取得
     *
     * ・Tjf040から遷移した場合、S_入出荷予定伝票 関連から取得。
     * ・それ以外(Tjf050, Guf020)からの場合、S_売上伝票 関連から取得。
     *
     * １．ワークに伝票情報を追加
     * ２．ワークの明細情報を更新
     * ３．ワークにマスタテーブルなどをJOINし明細に必要なデータを取得
     *
     * @param bool   $fromTjf040        遷移元がTJF040の場合true
     * @param string $kigyoCode         企業CD
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoDenpyoNumber 企業伝票番号
     * @param string $tenpoCode         店舗CD
     * @return array 明細情報
     * @throws AspitDatabaseException
     * @noinspection PhpIfWithCommonPartsInspection 共通部分があるという警告を抑止
     * @noinspection SqlConstantExpression 定数の比較に対する警告の抑止
     * @noinspection MssqlBuiltin 「ISNULL() の第 2 引数が暗黙的に切り捨てられています」という警告を抑止
     */
    private function selectMeisaiData(bool $fromTjf040, string $kigyoCode, string $shiiresakiCode, string $kigyoDenpyoNumber, string $tenpoCode): array
    {
        //作成日時（ワークテーブル参照用）
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //０．ワークテーブルの事前削除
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

        if ($fromTjf040) {
            //１．処理対象の S_入出荷予定伝票 関連をワークテーブルへ投入する
            $sql = <<<SQL
INSERT INTO [W_一時保存_伝票データ]
(
  [作成日時]
, [SESSIONID]
, [サーバー名]
, [企業CD]
, [企業伝票番号]
, [店舗CD]
, [仕入日]
, [仕入先CD]
, [行番号]
, [企業食材CD]
, [業者食材CD]
, [発注数量]
, [出荷数量]
, [売上数量]
, [売上単価]
, [売上金額]
, [店舗売上単価]
, [店舗売上金額]
, [消費税区分]
, [消費税率区分]
, [摘要CD]
, [摘要文言]
)
SELECT
  :createDateTime AS [作成日時]
, :aspitId AS [SESSIONID]
, :serverName AS [サーバー名]
, WORK_HF.[企業CD]
, WORK_HF.[企業伝票番号]
, WORK_HF.[店舗CD]
, WORK_HF.[仕入日]
, WORK_HF.[仕入先CD]
, WORK_MF.[行番号]
, WORK_MF.[企業食材CD]
, WORK_MF.[業者食材CD]
, WORK_MF.[発注数量]
, WORK_MF.[出荷数量]
, WORK_MF.[仕入数量] AS [売上数量]
, WORK_MF.[仕入単価] AS [売上単価]
, WORK_MF.[仕入金額] AS [売上金額]
, WORK_MF.[店舗仕入単価] AS [店舗売上単価]
, WORK_MF.[店舗仕入金額] AS [店舗売上金額]
, WORK_MF.[消費税区分]
, WORK_MF.[消費税率区分]
, WORK_MF.[摘要CD]
, WORK_MF.[摘要文言]
FROM [S_入出荷予定伝票HF] AS [WORK_HF] WITH(NOLOCK)
INNER JOIN [S_入出荷予定伝票MF] AS [WORK_MF] WITH(NOLOCK)
  ON WORK_MF.[企業CD] = WORK_HF.[企業CD]
  AND WORK_MF.[企業伝票番号] = WORK_HF.[企業伝票番号]
WHERE WORK_HF.[企業CD] = :kigyoCode
  AND WORK_HF.[企業伝票番号] = :kigyoDenpyoNumber
  AND WORK_HF.[仕入先CD] = :shiiresakiCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('serverName', gethostname());
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('kigyoDenpyoNumber', $kigyoDenpyoNumber);
            $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
            //SQL実行
            $stmt->executeSql();

            //２．ワークに[S_仕入伝票MF]＆[S_仕入伝票ｻﾌﾞMF]＆[S_入出荷予定伝票MF]＆[S_入出荷予定伝票ｻﾌﾞMF]の情報を追加投入
            $sql = <<<SQL
UPDATE [W_一時保存_伝票データ] SET
  [仕入単価] = TMP.[仕入単価]
, [仕入金額] = TMP.[仕入金額]
, [店舗仕入単価] = TMP.[店舗仕入単価]
, [店舗仕入金額] = TMP.[店舗仕入金額]
, [実施日] = TMP.[実施日]
, [食種名] = TMP.[食種名]
, [料理名] = TMP.[料理名]
, [提供時間CD] = TMP.[提供時間CD]
FROM (
    SELECT
      WORK.[作成日時]
    , WORK.[SESSIONID]
    , WORK.[サーバー名]
    , WORK.[企業CD]
    , WORK.[企業伝票番号]
    , WORK.[行番号]
    , ISNULL([S_仕入伝票MF].[仕入単価], [S_入出荷予定伝票MF].[仕入単価]) AS 仕入単価
    , ISNULL([S_仕入伝票MF].[仕入金額] ,[S_入出荷予定伝票MF].[仕入金額]) AS 仕入金額
    , ISNULL([S_仕入伝票MF].[店舗仕入単価], [S_入出荷予定伝票MF].[店舗仕入単価]) AS 店舗仕入単価
    , ISNULL([S_仕入伝票MF].[店舗仕入金額], [S_入出荷予定伝票MF].[店舗仕入金額]) AS 店舗仕入金額
    , ISNULL([S_仕入伝票ｻﾌﾞMF].[実施日], [S_入出荷予定伝票ｻﾌﾞMF].[実施日]) AS 実施日
    , ISNULL([S_仕入伝票ｻﾌﾞMF].[食種名], [S_入出荷予定伝票ｻﾌﾞMF].[食種名]) AS 食種名
    , ISNULL([S_仕入伝票ｻﾌﾞMF].[料理名], [S_入出荷予定伝票ｻﾌﾞMF].[料理名]) AS 料理名
    , ISNULL(ISNULL([S_仕入伝票ｻﾌﾞMF].[提供時間CD], [S_入出荷予定伝票ｻﾌﾞMF].[提供時間CD]), 0) AS 提供時間CD
    FROM  [W_一時保存_伝票データ] AS WORK WITH(NOLOCK)
    LEFT JOIN [S_仕入伝票MF] WITH(NOLOCK)
      ON [S_仕入伝票MF].[企業CD] = [WORK].[企業CD]
      AND [S_仕入伝票MF].[企業伝票番号] = [WORK].[企業伝票番号]
      AND [S_仕入伝票MF].[行番号] = WORK.[行番号]
    LEFT JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
      ON [S_入出荷予定伝票MF].[企業CD] = WORK.[企業CD]
      AND [S_入出荷予定伝票MF].[企業伝票番号] = WORK.[企業伝票番号]
      AND [S_入出荷予定伝票MF].[行番号] = WORK.[行番号]
    LEFT JOIN [S_仕入伝票ｻﾌﾞMF] WITH(NOLOCK)
      ON [S_仕入伝票ｻﾌﾞMF].[企業CD] = [WORK].[企業CD]
      AND [S_仕入伝票ｻﾌﾞMF].[企業伝票番号] = [WORK].[企業伝票番号]
      AND [S_仕入伝票ｻﾌﾞMF].[行番号] = WORK.[行番号]
    LEFT JOIN [S_入出荷予定伝票ｻﾌﾞMF] WITH(NOLOCK)
      ON [S_入出荷予定伝票ｻﾌﾞMF].[企業CD] = WORK.[企業CD]
      AND [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号] = WORK.[企業伝票番号]
      AND [S_入出荷予定伝票ｻﾌﾞMF].[行番号] = WORK.[行番号]
    WHERE WORK.[作成日時] = :createDateTime
      AND WORK.[SESSIONID] = :aspitId
      AND WORK.[サーバー名] = :serverName
      AND WORK.[企業CD] = :kigyoCode
      AND WORK.[企業伝票番号] = :kigyoDenpyoNumber
) AS TMP
WHERE TMP.[作成日時] = [W_一時保存_伝票データ].[作成日時]
  AND TMP.[SESSIONID] = [W_一時保存_伝票データ].[SESSIONID]
  AND TMP.[サーバー名] = [W_一時保存_伝票データ].[サーバー名]
  AND TMP.[企業CD] = [W_一時保存_伝票データ].[企業CD]
  AND TMP.[企業伝票番号] = [W_一時保存_伝票データ].[企業伝票番号]
  AND TMP.[行番号] = [W_一時保存_伝票データ].[行番号]
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('serverName', gethostname());
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('kigyoDenpyoNumber', $kigyoDenpyoNumber);
            //SQL実行
            $stmt->executeSql();

        } else {
            //１．処理対象の S_売上伝票HF 関連をワークテーブルへ投入する
            $sql = <<<SQL
INSERT INTO [W_一時保存_伝票データ]
(
  [作成日時]
, [SESSIONID]
, [サーバー名]
, [企業CD]
, [企業伝票番号]
, [店舗CD]
, [仕入日]
, [仕入先CD]
, [行番号]
, [企業食材CD]
, [業者食材CD]
, [発注数量]
, [出荷数量]
, [売上数量]
, [売上単価]
, [売上金額]
, [店舗売上単価]
, [店舗売上金額]
, [消費税区分]
, [消費税率区分]
, [摘要CD]
, [摘要文言]
)
SELECT
  :createDateTime AS [作成日時]
, :aspitId AS [SESSIONID]
, :serverName AS [サーバー名]
, WORK_HF.[企業CD]
, WORK_HF.[企業伝票番号]
, WORK_HF.[店舗CD]
, WORK_HF.[出荷日] AS 仕入日
, WORK_HF.[仕入先CD]
, WORK_MF.[行番号]
, WORK_MF.[企業食材CD]
, WORK_MF.[業者食材CD]
, WORK_MF.[発注数量]
, WORK_MF.[出荷数量]
, WORK_MF.[売上数量]
, WORK_MF.[売上単価]
, WORK_MF.[売上金額]
, WORK_MF.[店舗売上単価]
, WORK_MF.[店舗売上金額]
, WORK_MF.[消費税区分]
, WORK_MF.[消費税率区分]
, WORK_MF.[摘要CD]
, WORK_MF.[摘要文言]
FROM [S_売上伝票HF] AS WORK_HF WITH(NOLOCK)
INNER JOIN [S_売上伝票MF] AS [WORK_MF] WITH(NOLOCK)
  ON WORK_MF.[企業CD] = WORK_HF.[企業CD]
  AND WORK_MF.[企業伝票番号] = WORK_HF.[企業伝票番号]
WHERE WORK_HF.[企業CD] = :kigyoCode
  AND WORK_HF.[企業伝票番号] = :kigyoDenpyoNumber
  AND WORK_HF.[仕入先CD] = :shiiresakiCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('serverName', gethostname());
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('kigyoDenpyoNumber', $kigyoDenpyoNumber);
            $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
            //SQL実行
            $stmt->executeSql();

            //２．ワークに[S_入出荷予定伝票MF]＆[S_入出荷予定伝票ｻﾌﾞMF]の情報を追加投入
            $sql = <<<SQL
UPDATE [W_一時保存_伝票データ] SET
  [仕入単価] = TMP.[仕入単価]
, [仕入金額] = TMP.[仕入金額]
, [店舗仕入単価] = TMP.[店舗仕入単価]
, [店舗仕入金額] = TMP.[店舗仕入金額]
, [実施日] = TMP.[実施日]
, [食種名] = TMP.[食種名]
, [料理名] = TMP.[料理名]
, [提供時間CD] = TMP.[提供時間CD]
FROM (
    SELECT
      WORK.[作成日時]
    , WORK.[SESSIONID]
    , WORK.[サーバー名]
    , WORK.[企業CD]
    , WORK.[企業伝票番号]
    , WORK.[行番号]
    , [S_入出荷予定伝票MF].[仕入単価]
    , [S_入出荷予定伝票MF].[仕入金額]
    , [S_入出荷予定伝票MF].[店舗仕入単価]
    , [S_入出荷予定伝票MF].[店舗仕入金額]
    , ISNULL([S_入出荷予定伝票ｻﾌﾞMF].[実施日], '') AS 実施日
    , ISNULL([S_入出荷予定伝票ｻﾌﾞMF].[食種名], '') AS 食種名
    , ISNULL([S_入出荷予定伝票ｻﾌﾞMF].[料理名], '') AS 料理名
    , ISNULL([S_入出荷予定伝票ｻﾌﾞMF].[提供時間CD], 0) AS 提供時間CD
    FROM [W_一時保存_伝票データ] AS WORK WITH(NOLOCK)
    LEFT JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
      ON [S_入出荷予定伝票MF].[企業CD] = WORK.[企業CD]
      AND [S_入出荷予定伝票MF].[企業伝票番号] = WORK.[企業伝票番号]
      AND [S_入出荷予定伝票MF].[行番号] = WORK.[行番号]
    LEFT JOIN [S_入出荷予定伝票ｻﾌﾞMF] WITH(NOLOCK)
      ON [S_入出荷予定伝票ｻﾌﾞMF].[企業CD] = WORK.[企業CD]
      AND [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号] = WORK.[企業伝票番号]
      AND [S_入出荷予定伝票ｻﾌﾞMF].[行番号] = WORK.[行番号]
    WHERE WORK.[作成日時] = :createDateTime
      AND WORK.[SESSIONID] = :aspitId
      AND WORK.[サーバー名] = :serverName
      AND WORK.[企業CD] = :kigyoCode
      AND WORK.[企業伝票番号] = :kigyoDenpyoNumber
) AS TMP
WHERE TMP.[作成日時] = [W_一時保存_伝票データ].[作成日時]
  AND TMP.[SESSIONID] = [W_一時保存_伝票データ].[SESSIONID]
  AND TMP.[サーバー名] = [W_一時保存_伝票データ].[サーバー名]
  AND TMP.[企業CD] = [W_一時保存_伝票データ].[企業CD]
  AND TMP.[企業伝票番号] = [W_一時保存_伝票データ].[企業伝票番号]
  AND TMP.[行番号] = [W_一時保存_伝票データ].[行番号]
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('serverName', gethostname());
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('kigyoDenpyoNumber', $kigyoDenpyoNumber);
            //SQL実行
            $stmt->executeSql();
        }

        //３．ワークとマスタから必要なデータを取得
        $sql = <<<SQL
SELECT
  1 AS [追加済行ﾌﾗｸﾞ]
 ,[店舗使用食材一覧].[食材ID]
 ,WORK.[業者食材CD]
 ,WORK.[行番号]
 ,WORK.[発注数量]
 ,WORK.[出荷数量]
 ,ISNULL(RTRIM(LTRIM([ﾄｰﾎｰ発注単位].[発注単位])), [発注単位].[単位名称]) AS [発注単位名称]
 ,[単価単位].[単位名称] AS [単価単位名称]
 ,[店舗使用食材一覧].[業者食材名称]
 ,[店舗使用食材一覧].[規格]
 ,ISNULL([ﾄｰﾎｰ発注単位].[発注単位数], [店舗使用食材一覧].[発注入数]) AS [発注入数]
 ,[店舗使用食材一覧].[小数発注]
 ,ISNULL(
  CASE WHEN [店舗使用食材一覧].[新消費税区分開始日] > WORK.[仕入日]
       THEN [店舗使用食材一覧].[消費税区分]
       ELSE [店舗使用食材一覧].[新消費税区分]
  END, 0) AS [消費税区分]
 ,ISNULL([店舗使用食材一覧].[消費税率区分], 1) AS [消費税率区分]
 ,[店舗使用食材一覧].[相場品区分]
 ,[店舗使用食材一覧].[諸口区分]
 ,ISNULL([店舗使用食材一覧].[取扱終了日], '9999/99/99') AS [取扱終了日]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN CASE WHEN [店舗使用食材一覧].[新単価開始日_店舗毎] <= WORK.[仕入日]
            THEN [店舗使用食材一覧].[本部新売価_店舗毎]
            ELSE [店舗使用食材一覧].[本部旧売価_店舗毎]
       END
       ELSE CASE WHEN [店舗使用食材一覧].[新単価開始日] <= WORK.[仕入日]
            THEN [店舗使用食材一覧].[本部新売価]
            ELSE [店舗使用食材一覧].[本部旧売価]
       END
  END AS [本部売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN 店舗売価_店舗毎
       ELSE [店舗使用食材一覧].[店舗売価]
  END AS [店舗売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[本部旧売価_店舗毎]
       ELSE [店舗使用食材一覧].[本部旧売価]
  END AS [本部旧売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[本部新売価_店舗毎]
       ELSE [店舗使用食材一覧].[本部新売価]
  END AS [本部新売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[業者本部旧売価_店舗毎]
       ELSE [店舗使用食材一覧].[業者本部旧売価]
  END AS [業者本部旧売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[業者本部新売価_店舗毎]
       ELSE [店舗使用食材一覧].[業者本部新売価]
  END AS [業者本部新売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[前回本部旧売価_店舗毎]
       ELSE [店舗使用食材一覧].[前回本部旧売価]
  END AS [前回本部旧売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[前回本部新売価_店舗毎]
       ELSE [店舗使用食材一覧].[前回本部新売価]
  END AS [前回本部新売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[業者前回本部旧売価_店舗毎]
       ELSE [店舗使用食材一覧].[業者前回本部旧売価]
  END AS [業者前回本部旧売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[業者前回本部新売価_店舗毎]
       ELSE [店舗使用食材一覧].[業者前回本部新売価]
  END AS [業者前回本部新売価]
 ,CASE WHEN [店舗使用食材一覧].[新単価開始日] > WORK.[仕入日]
       THEN [店舗使用食材一覧].[元店舗旧売価]
       ELSE [店舗使用食材一覧].[元店舗新売価]
  END AS [店舗売価_本部単価連動用]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN CASE WHEN [店舗使用食材一覧].[新単価開始日_店舗毎] <= WORK.[仕入日]
            THEN [店舗使用食材一覧].[店舗新単価適用区分_店舗毎]
            ELSE [店舗使用食材一覧].[店舗旧単価適用区分_店舗毎]
       END
       ELSE CASE WHEN [店舗使用食材一覧].[新単価開始日] <= WORK.[仕入日]
            THEN [店舗使用食材一覧].[店舗新単価適用区分]
            ELSE [店舗使用食材一覧].[店舗旧単価適用区分]
       END
  END AS [店舗単価適用区分_本部単価連動用]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[店舗旧単価適用区分_店舗毎]
       ELSE [店舗使用食材一覧].[店舗旧単価適用区分]
  END AS [店舗旧単価適用区分]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[店舗新単価適用区分_店舗毎]
       ELSE [店舗使用食材一覧].[店舗新単価適用区分]
  END AS [店舗新単価適用区分]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[業者店舗旧単価適用区分_店舗毎]
       ELSE [店舗使用食材一覧].[業者店舗旧単価適用区分]
  END AS [業者店舗旧単価適用区分]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[業者店舗新単価適用区分_店舗毎]
       ELSE [店舗使用食材一覧].[業者店舗新単価適用区分]
  END AS [業者店舗新単価適用区分]
 ,[店舗使用食材一覧].[元店舗旧売価]
 ,[店舗使用食材一覧].[元店舗新売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[業者店舗旧売価_店舗毎]
       ELSE [店舗使用食材一覧].[業者店舗旧売価]
  END AS [業者店舗旧売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[業者店舗新売価_店舗毎]
       ELSE [店舗使用食材一覧].[業者店舗新売価]
  END AS [業者店舗新売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[前回店舗旧売価_店舗毎]
       ELSE [店舗使用食材一覧].[前回店舗旧売価]
  END AS [前回店舗旧売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[前回店舗新売価_店舗毎]
       ELSE [店舗使用食材一覧].[前回店舗新売価]
  END AS [前回店舗新売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[業者前回店舗旧売価_店舗毎]
       ELSE [店舗使用食材一覧].[業者前回店舗旧売価]
  END AS [業者前回店舗旧売価]
 ,CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
  AND [店舗使用食材一覧].[適用開始日_店舗毎] <= WORK.[仕入日] AND WORK.[仕入日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
       THEN [店舗使用食材一覧].[業者前回店舗新売価_店舗毎]
       ELSE [店舗使用食材一覧].[業者前回店舗新売価]
  END AS [業者前回店舗新売価]
 ,[店舗使用食材一覧].[伝票明細入力対象区分]
 ,[M_摘要名称].[摘要名称]
 ,WORK.[摘要文言]
 ,CASE WHEN ISNULL([店舗使用食材一覧].[消費税率区分], 1) = 0 THEN '軽減' ELSE '' END AS [消費税率区分名称]
 ,[S_伝票明細備考].[明細備考]
 ,CASE WHEN [店舗使用食材一覧].[業者食材名称] IS NOT NULL
       THEN 0 ELSE 1
  END AS [食材削除ﾌﾗｸﾞ]
 ,ISNULL([店舗使用食材一覧].[UP率], 0) AS [UP率]
 ,ISNULL([店舗使用食材一覧].[UP額], 0) AS [UP額]
 ,ISNULL([店舗使用食材一覧].[端数処理区分], 2) AS [端数処理区分]
 ,ISNULL([店舗使用食材一覧].[端数桁数], 3) AS [端数桁数]
 ,[店舗使用食材一覧].[VM単価の使用判断]
 ,ISNULL(WORK.[消費税区分], 0) AS [売上_消費税区分]
 ,ISNULL(WORK.[消費税率区分], 0) AS [売上_消費税率区分]
 ,ISNULL([S_仕入伝票MF].[消費税区分], 0) AS [仕入_消費税区分]
 ,ISNULL([S_仕入伝票MF].[消費税率区分], 0) AS [仕入_消費税率区分]
 ,ISNULL([S_仕入伝票MF].[仕入数量], 0) AS [仕入_仕入数量]
 ,ISNULL([S_仕入伝票MF].[仕入単価], 0) AS [仕入_仕入単価]
 ,ISNULL([S_仕入伝票MF].[仕入金額], 0) AS [仕入_仕入金額]
 ,ISNULL([S_仕入伝票MF].[店舗仕入単価], 0) AS [仕入_店舗仕入単価]
 ,ISNULL([S_仕入伝票MF].[店舗仕入金額], 0) AS [仕入_店舗仕入金額]
 ,ISNULL([S_仕入伝票ｻﾌﾞMF].[実施日], '') AS [仕入_実施日]
 ,ISNULL([S_仕入伝票ｻﾌﾞMF].[食種名], '') AS [仕入_食種名]
 ,ISNULL([S_仕入伝票ｻﾌﾞMF].[料理名], '') AS [仕入_料理名]
 ,ISNULL([S_仕入伝票ｻﾌﾞMF].[提供時間CD], 0) AS [仕入_提供時間CD]
 ,ISNULL([MNT_提供時間_仕入伝票].[提供時間名称], '') AS [仕入_提供時間名称]
 ,WORK.[売上数量] AS [数量]
 ,WORK.[売上単価] AS [単価]
 ,WORK.[売上金額] AS [金額]
 ,WORK.[店舗売上単価] AS [店舗単価]
 ,WORK.[店舗売上金額] AS [店舗金額]
 ,WORK.[仕入単価]
 ,WORK.[仕入金額]
 ,WORK.[店舗仕入単価]
 ,WORK.[店舗仕入金額]
 ,WORK.[実施日]
 ,WORK.[食種名]
 ,WORK.[料理名]
 ,WORK.[提供時間CD]
 ,ISNULL([MNT_提供時間].[提供時間名称], '') AS [提供時間名称]
FROM [W_一時保存_伝票データ] AS WORK WITH(NOLOCK)
LEFT JOIN
  (SELECT 0 AS 食材ID, 0 AS 企業CD, 0 AS 店舗CD, '' AS 企業食材CD, '' AS 業者食材名称, '' AS 開始日, '' AS 終了日, '' AS 取扱終了日, 0 AS 仕入先CD, '' AS 規格, 0 AS 発注入数, 0 AS 小数発注, '' AS 単価単位, '' AS 発注単位, 0 AS 相場品区分, 0 AS 諸口区分, '' AS 新単価開始日, 0 AS 本部旧売価, 0 AS 本部新売価, 0 AS 前回本部旧売価, 0 AS 前回本部新売価, 0 AS 業者本部旧売価, 0 AS 業者本部新売価, 0 AS 業者前回本部旧売価, 0 AS 業者前回本部新売価, 0 AS 店舗売価, 0 AS 元店舗旧売価, 0 AS 元店舗新売価, 0 AS 前回店舗旧売価, 0 AS 前回店舗新売価, 0 AS 店舗旧単価適用区分, 0 AS 店舗新単価適用区分, 0 AS 業者店舗旧売価, 0 AS 業者店舗新売価, 0 AS 業者前回店舗旧売価, 0 AS 業者前回店舗新売価, 0 AS 業者店舗旧単価適用区分, 0 AS 業者店舗新単価適用区分, 0 AS UP率, 0 AS UP額, 0 AS 端数処理区分, 0 AS 端数桁数, 0 AS VM単価の使用判断, '' AS 新消費税区分開始日, 0 AS 消費税区分, 0 AS 新消費税区分, 0 AS 消費税率区分, 0 AS 伝票明細入力対象区分, 0 AS 店舗毎単価使用区分, 0 AS 適用開始日_店舗毎, 0 AS 適用終了日_店舗毎, 0 AS 新単価開始日_店舗毎, 0 AS 本部新売価_店舗毎, 0 AS 本部旧売価_店舗毎, 0 AS 店舗売価_店舗毎, 0 AS 業者本部旧売価_店舗毎, 0 AS 業者本部新売価_店舗毎, 0 AS 前回本部旧売価_店舗毎, 0 AS 前回本部新売価_店舗毎, 0 AS 業者前回本部旧売価_店舗毎, 0 AS 業者前回本部新売価_店舗毎, 0 AS 店舗新単価適用区分_店舗毎, 0 AS 店舗旧単価適用区分_店舗毎, 0 AS 業者店舗旧単価適用区分_店舗毎, 0 AS 業者店舗新単価適用区分_店舗毎, 0 AS 業者店舗旧売価_店舗毎, 0 AS 業者店舗新売価_店舗毎, 0 AS 前回店舗旧売価_店舗毎, 0 AS 前回店舗新売価_店舗毎, 0 AS 業者前回店舗旧売価_店舗毎, 0 AS 業者前回店舗新売価_店舗毎)
AS [店舗使用食材一覧]
  ON [店舗使用食材一覧].[企業CD] = WORK.[企業CD]
  AND [店舗使用食材一覧].[店舗CD] = WORK.[店舗CD]
  AND [店舗使用食材一覧].[企業食材CD] = WORK.[企業食材CD]
  AND [店舗使用食材一覧].[開始日] <= WORK.[仕入日]
  AND [店舗使用食材一覧].[終了日] > WORK.[仕入日]
LEFT JOIN [M_単位] AS [発注単位] WITH(NOLOCK)
  ON [発注単位].[単位CD] = [店舗使用食材一覧].[発注単位]
LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報MF] AS [ﾄｰﾎｰ発注単位] WITH(NOLOCK)
  ON [ﾄｰﾎｰ発注単位].[企業CD] = WORK.[企業CD]
  AND [ﾄｰﾎｰ発注単位].[企業伝票番号] = WORK.[企業伝票番号]
  AND [ﾄｰﾎｰ発注単位].[行番号] = WORK.[行番号]
  AND RTRIM(LTRIM([ﾄｰﾎｰ発注単位].[発注単位])) <> ''
LEFT JOIN [M_単位] AS [単価単位] WITH(NOLOCK)
  ON [単価単位].[単位CD] = [店舗使用食材一覧].[単価単位]
LEFT JOIN [S_仕入伝票MF] WITH(NOLOCK)
  ON [S_仕入伝票MF].[企業CD] = WORK.[企業CD]
  AND [S_仕入伝票MF].[企業伝票番号] = WORK.[企業伝票番号]
  AND [S_仕入伝票MF].[行番号] = WORK.[行番号]
LEFT JOIN [S_仕入伝票ｻﾌﾞMF] WITH(NOLOCK)
  ON [S_仕入伝票ｻﾌﾞMF].[企業CD] = WORK.[企業CD]
  AND [S_仕入伝票ｻﾌﾞMF].[企業伝票番号] = WORK.[企業伝票番号]
  AND [S_仕入伝票ｻﾌﾞMF].[行番号] = WORK.[行番号]
LEFT JOIN [M_摘要名称] WITH(NOLOCK)
  ON [M_摘要名称].[企業CD] = WORK.[企業CD]
  AND [M_摘要名称].[仕入先CD] = WORK.[仕入先CD]
  AND [M_摘要名称].[摘要CD] = WORK.[摘要CD]
LEFT JOIN [S_伝票明細備考] WITH(NOLOCK)
  ON [S_伝票明細備考].[企業CD] = WORK.[企業CD]
  AND [S_伝票明細備考].[企業伝票番号] = WORK.[企業伝票番号]
  AND [S_伝票明細備考].[行番号] = WORK.[行番号]
LEFT JOIN [MNT_提供時間] WITH(NOLOCK)
  ON [MNT_提供時間].[企業CD] = WORK.[企業CD]
  AND [MNT_提供時間].[提供時間CD] = WORK.[提供時間CD]
LEFT JOIN [MNT_提供時間] AS [MNT_提供時間_仕入伝票] WITH(NOLOCK)
  ON [MNT_提供時間_仕入伝票].[企業CD] = [S_仕入伝票ｻﾌﾞMF].[企業CD]
  AND [MNT_提供時間_仕入伝票].[提供時間CD] = [S_仕入伝票ｻﾌﾞMF].[提供時間CD]
WHERE WORK.[作成日時] = :createDateTime
  AND WORK.[SESSIONID] = :aspitId
  AND WORK.[サーバー名] = :serverName
  AND WORK.[企業CD] = :kigyoCode
  AND WORK.[企業伝票番号] = :kigyoDenpyoNumber
ORDER BY
  WORK.[行番号]
SQL;
        $tenpoUsableShokuzaiSubQuery = $this->getTenpoUsableShokuzaiSubQuery($kigyoCode, $tenpoCode, [
            'kigyo'      => true,
            'shiiresaki' => true,
            'baika'      => true,
            'perTenpo'   => true,
        ]);
        $sql = str_replace("SELECT 0 AS 食材ID, 0 AS 企業CD, 0 AS 店舗CD, '' AS 企業食材CD, '' AS 業者食材名称, '' AS 開始日, '' AS 終了日, '' AS 取扱終了日, 0 AS 仕入先CD, '' AS 規格, 0 AS 発注入数, 0 AS 小数発注, '' AS 単価単位, '' AS 発注単位, 0 AS 相場品区分, 0 AS 諸口区分, '' AS 新単価開始日, 0 AS 本部旧売価, 0 AS 本部新売価, 0 AS 前回本部旧売価, 0 AS 前回本部新売価, 0 AS 業者本部旧売価, 0 AS 業者本部新売価, 0 AS 業者前回本部旧売価, 0 AS 業者前回本部新売価, 0 AS 店舗売価, 0 AS 元店舗旧売価, 0 AS 元店舗新売価, 0 AS 前回店舗旧売価, 0 AS 前回店舗新売価, 0 AS 店舗旧単価適用区分, 0 AS 店舗新単価適用区分, 0 AS 業者店舗旧売価, 0 AS 業者店舗新売価, 0 AS 業者前回店舗旧売価, 0 AS 業者前回店舗新売価, 0 AS 業者店舗旧単価適用区分, 0 AS 業者店舗新単価適用区分, 0 AS UP率, 0 AS UP額, 0 AS 端数処理区分, 0 AS 端数桁数, 0 AS VM単価の使用判断, '' AS 新消費税区分開始日, 0 AS 消費税区分, 0 AS 新消費税区分, 0 AS 消費税率区分, 0 AS 伝票明細入力対象区分, 0 AS 店舗毎単価使用区分, 0 AS 適用開始日_店舗毎, 0 AS 適用終了日_店舗毎, 0 AS 新単価開始日_店舗毎, 0 AS 本部新売価_店舗毎, 0 AS 本部旧売価_店舗毎, 0 AS 店舗売価_店舗毎, 0 AS 業者本部旧売価_店舗毎, 0 AS 業者本部新売価_店舗毎, 0 AS 前回本部旧売価_店舗毎, 0 AS 前回本部新売価_店舗毎, 0 AS 業者前回本部旧売価_店舗毎, 0 AS 業者前回本部新売価_店舗毎, 0 AS 店舗新単価適用区分_店舗毎, 0 AS 店舗旧単価適用区分_店舗毎, 0 AS 業者店舗旧単価適用区分_店舗毎, 0 AS 業者店舗新単価適用区分_店舗毎, 0 AS 業者店舗旧売価_店舗毎, 0 AS 業者店舗新売価_店舗毎, 0 AS 前回店舗旧売価_店舗毎, 0 AS 前回店舗新売価_店舗毎, 0 AS 業者前回店舗旧売価_店舗毎, 0 AS 業者前回店舗新売価_店舗毎", $tenpoUsableShokuzaiSubQuery, $sql);
        $sql = str_replace('店舗売価_店舗毎', $this->getTenpoBaikaPerTenpoByCode($kigyoCode, $tenpoCode, '店舗使用食材一覧', 'WORK.[仕入日]'), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('kigyoDenpyoNumber', $kigyoDenpyoNumber);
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
     * 参照データ固定。
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFixedSettingList(): array
    {
        $this->logger->debug('Tjf060Dao->selectFixedSettingList：固定値設定リストの取得');
        $settingList = [];
        $settingList['isKigyo'] = ($this->getAspitSession()->workUserType() === UserType::HONBU);

        //売上日・納品日ラベルのデータ取得
        $result = $this->selectReplaceDateLabel();
        if ($settingList['isKigyo']) {
            $settingList['replaceNouhinDate'] = '出荷日';
        } else {
            $settingList['replaceNouhinDate'] = $result['納品日'];
        }
        $settingList['replaceUriageDate'] = $result['売上日'];

        //消費税率・新消費税開始日取得
        $dao = new MControlDao($this->info);
        $result = $dao->selectData();
        $settingList['oldTaxRate'] = $result['旧消費税率'];
        $settingList['newTaxRate'] = $result['新消費税率'];
        $settingList['newTaxStartDate'] = $result['新消費税開始日'];
        $settingList['oldReducedTaxRate'] = $result['旧軽減税率'];
        $settingList['newReducedTaxRate'] = $result['新軽減税率'];
        $settingList['reducedTaxRateStartDate'] = $result['軽減税率開始日'];

        //営業所名セレクトボックス使用可否の取得
        $settingList['existAllEigyoshoControlFlg'] = $this->selectExistAllEigyoshoControlFlg();

        return $settingList;
    }

    /**
     * 納品日・売上日ラベルのデータ取得
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectReplaceDateLabel(): array
    {
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU) {
            //SQL構築
            $sql = <<<SQL
SELECT
  [元ﾗﾍﾞﾙ]
 ,[置換ﾗﾍﾞﾙ]
FROM [MNT_特別ﾗﾍﾞﾙ置換] WITH(NOLOCK)
WHERE [企業区分] = 3
  AND [企業CD] = :kigyoCode
  AND [元ﾗﾍﾞﾙ] IN ('納品日', '売上日')
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
  [元ﾗﾍﾞﾙ]
 ,[置換ﾗﾍﾞﾙ]
FROM [MNT_特別ﾗﾍﾞﾙ置換] WITH(NOLOCK)
WHERE [企業区分] = 2
  AND [企業CD] = :shiiresakiCode
  AND [元ﾗﾍﾞﾙ] IN ('納品日', '売上日')
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        }
        return $stmt->selectKeyValueData() + ['納品日' => '納品日', '売上日' => '売上日'];
    }

    /**
     * 備考リストの取得
     *
     * @param string $kigyoCode      企業CD
     * @param string $shiiresakiCode 仕入先CD
     * @return array 備考リスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectRemarksList(string $kigyoCode, string $shiiresakiCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  ISNULL([備考文言], ' ') AS [備考文言]
 ,[備考名称]
FROM [M_備考名称] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [仕入先CD] = :shiiresakiCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        return $stmt->selectKeyValueData();
    }

    /**
     * 変動値設定リストの取得
     *
     * 検索条件のセレクトボックスの値によって参照先が変わる。
     *
     * @param string $kigyoCode      企業CD
     * @param string $shiiresakiCode 仕入先CD
     * @param string $fcKubun        対象店舗のFC区分
     * @param bool   $isModify       訂正モード（false:新規伝票、true:伝票訂正）
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectVariableSettingList(string $kigyoCode, string $shiiresakiCode, string $fcKubun, bool $isModify): array
    {
        $this->logger->debug('Tjf060Dao->selectVariableSettingList：変動値設定リストの取得');
        $settingList = [];

        //M_発注ｺﾝﾛﾄｰﾙの取得
        $result = $this->selectHacchuControlData($kigyoCode);
        $settingList['existHacchuControl'] = ($result['企業CD'] > '0') ? '1' : '0';
        $settingList['isSoftMeritUseful'] = $result['ｿﾌﾒﾘ使用ﾌﾗｸﾞ'];
        $settingList['usefulDateUseKubun'] = !$result['ｿﾌﾒﾘ使用ﾌﾗｸﾞ'] ? $result['使用日利用区分'] : '0';
        $settingList['default_usefulDay'] = $result['使用日初期値'];
        $settingList['kowakeInputUseKubun'] = $result['小分け入力利用区分'];

        //M_企業仕入先の取得
        $result = $this->selectKigyoShiiresakiData($kigyoCode, $shiiresakiCode);
        $settingList['isShowTenpoColumn'] = ($result['店舗仕入単価設定区分'] <> '1' && $fcKubun === '1') ? '1' : '0';
        $settingList['isDisable_kamokuSelect'] = $result['科目違い伝票登録否認区分'];
        $settingList['fcKubun'] = $fcKubun;
        $settingList['masterTankaAutoReflectKubun'] = $result['ﾏｽﾀ単価自動反映区分'];
        $settingList['shimeDay'] = $result['締日'];
        $settingList['sumHasuShori'] = $result['合計端数処理区分'];
        $settingList['sumHasuDigit'] = $result['合計端数桁数'];
        $settingList['taxHasuShori'] = $result['消費税端数処理区分'];
        $settingList['taxHasuDigit'] = $result['消費税端数桁数'];
        $settingList['taxCalculateMethod'] = $result['消費税計算方法区分'];
        $settingList['taxCalculateSwitchGetsudo'] = $result['消費税計算方法切替月度'];

        //備考リスト取得
        $settingList['remarksList'] = $this->selectRemarksList($kigyoCode, $shiiresakiCode);

        //提供時間リストの取得
        $settingList['provideTimeList'] = [];
        if ($settingList['isSoftMeritUseful']) {
            $settingList['provideTimeList'] = $this->selectProvideTimeList($kigyoCode);
        }

        //買掛締年月日の取得
        $result = $this->selectKaikakeShimeDate($kigyoCode, $shiiresakiCode);
        $settingList['kaikakeShimeDate'] = $result;

        //M_摘要管理の取得
        $result = $this->selectRemarksAndSummaryUseKubun($kigyoCode, $shiiresakiCode);
        $settingList['summaryUseKubun'] = $isModify ? $result['摘要区分'] : '0';
        $settingList['remarksUseKubun'] = ($settingList['isSoftMeritUseful'] || $result['備考区分']) ? '1' : '0';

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
  [企業CD]
 ,[ｿﾌﾒﾘ使用ﾌﾗｸﾞ]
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
                '企業CD'            => '0',
                'ｿﾌﾒﾘ使用ﾌﾗｸﾞ'      => '0',
                '使用日利用区分'    => '0',
                '使用日初期値'      => '',
                '小分け入力利用区分' => '0',
            ];
        }
    }

    /**
     * M_企業仕入先取得
     *
     * ・店舗仕入単価設定区分・・・"1"以外（かつFC区分 = 1）の場合、店舗伝票合計金額の消費税内訳欄を表示する。
     * ・科目違い伝票登録否認区分・・・"1"の場合、科目セレクトを編集不可にする。
     * ・伝票単価制御区分・・・更新前の単価チェック時に利用する。
     * ・合計端数処理区分～消費税計算方法区分・・・金額計算で利用する。
     * @param string $kigyoCode      企業CD
     * @param string $shiiresakiCode 仕入先CD
     * @return array 取得データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectKigyoShiiresakiData(string $kigyoCode, string $shiiresakiCode): array
    {
        if (!($kigyoCode > 0 && $shiiresakiCode > 0)) {
            //選択無しの場合、デフォルト値を返す
            return [
                '店舗仕入単価設定区分'    => '0',
                '科目違い伝票登録否認区分' => '0',
                'ﾏｽﾀ単価自動反映区分'     => '0',
                '伝票単価制御区分'        => '0',
                '締日'                    => '99',
                '合計端数処理区分'        => '0',
                '合計端数桁数'            => '1',
                '消費税端数処理区分'      => '0',
                '消費税端数桁数'          => '1',
                '消費税計算方法区分'      => '1',
                '消費税計算方法切替月度'  => '2019/10',
            ];
        }

        //SQL構築
        $sql = <<<SQL
SELECT
  [店舗仕入単価設定区分]
 ,[科目違い伝票登録否認区分]
 ,[伝票単価制御区分]
 ,[ﾏｽﾀ単価自動反映区分]
 ,[締日]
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
     * 提供時間リストを取得
     *
     * @param string $kigyoCode 企業CD
     * @return array 提供時間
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
     * 買掛締年月日の最大値の取得処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $shiiresakiCode 仕入先CD
     * @return string 買掛締年月日の最大値
     * @throws AspitDatabaseException
     */
    private function selectKaikakeShimeDate(string $kigyoCode, string $shiiresakiCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT MAX([買掛締年月日]) AS [買掛締年月日]
FROM [VJ_買掛締] WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
  AND 仕入先CD = :shiiresakiCode
GROUP BY
 [企業CD]
,[仕入先CD]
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
    private function selectRemarksAndSummaryUseKubun(string $kigyoCode, string $shiiresakiCode): array
    {
        //デフォルト値
        $list = [
            '摘要区分' => '0',
            '備考区分' => '0',
        ];
        if (!($kigyoCode > 0 && $shiiresakiCode > 0)) {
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

    /**
     * FC区分取得
     *
     * $this->selectVariableSettingList()で取得する「店舗仕入単価設定区分」とセットで利用
     *・FC区分    ・・・"1"（かつ店舗仕入単価設定区分 <> 1）の場合、店舗伝票合計金額の消費税内訳欄を表示する。
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string FC区分
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectFCKubun(string $kigyoCode, string $tenpoCode): string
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

    //endregion

    //region 確定処理用関数群
    /**
     * ピッキング日の取得
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return string ピッキング日
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function getPickingDate(Tjf060RequestData $requestData): string
    {
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //企業ユーザの場合、ピッキング日を空とする
            return '';
        } else {
            $dao = new JuchuDao($this->info);
            $pickingLeadTime = $dao->selectPickingLeadTime($requestData->kigyoCode(), $requestData->tenpoCode(), $requestData->shiiresakiDeliveryPatternCode(), $requestData->nouhinDate());
            if ((int)$pickingLeadTime > 0) {
                $pickingDate = date_create_immutable($requestData->nouhinDate())->modify("-{$pickingLeadTime} day");
            } else {
                $pickingDate = date_create_immutable($requestData->nouhinDate());
            }
            return $pickingDate->format(DateTimeUtility::DATE);
        }
    }

    /**
     * 食材データチェック
     *
     * resultTypeについて
     * 'success'：処理続行可能。
     * 'alert'  ：処理を続行するかユーザ判断が必要。一旦画面に戻してアラート表示後、必要ならば再処理。
     * 'back'   ：処理を中断。画面表示はそのままエラーメッセージを表示し、続けての操作が可能。
     * 'error'  ：処理を中断。画面操作ではエラーを解決できないため、明細やコマンドを非表示化して続けての操作も不可能。
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return array                         [
     *                                       'resultType'    => 'success' or 'alert' or 'back' or 'error',
     *                                       'resultMessage' => メッセージ,
     *                                       ]
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function validateShokuzaiData(Tjf060RequestData $requestData): array
    {
        $resultType = 'success';
        //明細データに対応する食材データリストの取得
        $shokuzaiDataList = $this->selectShokuzaiDataList($requestData);

        //M_企業仕入先の取得
        $kigyoShiiresakiData = $this->selectKigyoShiiresakiData($requestData->kigyoCode(), $requestData->shiiresakiCode());

        //引継値に含まれない情報を抽出した食材データから明細データにセット
        $requestData->setMeisaiDataList($shokuzaiDataList, $kigyoShiiresakiData);

        //--------------------------------------------------------------------------------
        // ■ 食材使用可否チェック（ＮＧ → エラーとして処理中断）
        //--------------------------------------------------------------------------------
        $messageList = [];
        foreach ($requestData->meisaiDataList() as $rowNumber => $meisaiData) {
            $isOK = array_reduce($shokuzaiDataList, function ($carry, $data) use ($meisaiData) {
                if ($meisaiData['gyoshaShokuzaiCode'] === $data['業者食材CD']) {
                    //一致する食材があるので、その明細行はチェックＯＫ
                    $carry = true;
                }
                return $carry;
            }, false);
            if (!$isOK) {
                //一致する食材が無いのでエラー
                $messageList[] = "{$rowNumber}行目    食材CD：{$meisaiData['gyoshaShokuzaiCode']}    食材名称：{$meisaiData['gyoshaShokuzaiName']}";
            }
        }
        if ($messageList) {
            //食材使用可否チェックＮＧ → 処理中断
            $resultType = 'back';
            $resultMessage = "使用できない食材が含まれています。(取扱期間外、マスタ情報なし など)\n" . implode("\n", $messageList);
            return compact('resultType', 'resultMessage');
        }

        //--------------------------------------------------------------------------------
        // ■ 科目チェック（ＮＧ → 一旦画面に戻してアラート表示後、再処理）
        //--------------------------------------------------------------------------------
        //科目変換処理
        if ($this->selectExistsKamokuHenkan($requestData)) {
            // [M_科目変換設定] にデータがあれば科目変換
            foreach ($shokuzaiDataList as &$shokuzaiData) {
                $shokuzaiData['科目CD'] = $this->selectShokuzaiKamokuCode($requestData, $shokuzaiData['大分類CD'], $shokuzaiData['中分類CD']);
            }
            unset($shokuzaiData);
        }

        if ($requestData->isKamokuChecked()) {
            //再処理のため科目チェック無し
        } else {
            if ($requestData->kamokuCode() === '0') {
                //科目単一チェック
                $kamokuList = array_unique(array_map(function ($data) {
                    return $data['科目CD'];
                }, $shokuzaiDataList));
                if (count($kamokuList) > 1) {
                    $resultType = 'alert';
                    $resultMessage = '科目が異なる食材がありますが、よろしいですか？';
                    return compact('resultType', 'resultMessage');
                }
            } else {
                //科目一致チェック
                $differList = array_filter($shokuzaiDataList, function ($data) use ($requestData) {
                    return ($requestData->kamokuCode() !== $data['科目CD']);
                });
                if ($differList) {
                    $resultType = 'alert';
                    $resultMessage = '設定した科目と異なる食材がありますが、よろしいですか？';
                    return compact('resultType', 'resultMessage');
                }
            }
        }
        //伝票登録のため先頭行の科目CDをセット
        if ($requestData->kamokuCode() === '0') {
            foreach ($shokuzaiDataList as $shokuzaiData) {
                if ($shokuzaiData['業者食材CD'] === $requestData->meisaiDataList()[1]['gyoshaShokuzaiCode']) {
                    $requestData->setKamokuCode($shokuzaiData['科目CD']);
                    break;
                }
            }
        }
        //科目チェックＯＫ
        $resultMessage = '';

        //--------------------------------------------------------------------------------
        // ■ 単価チェック（ＮＧ → 伝票単価制御区分によってエラー、または警告）
        //--------------------------------------------------------------------------------
        $errorMessageList = [];
        $infoMessageList = [];
        $denpyoTankaControlKubun = $kigyoShiiresakiData['伝票単価制御区分'];
        if ($requestData->isModify()) {
            //伝票訂正、または差分・返品伝票登録の場合
            foreach ($requestData->meisaiDataList() as $rowNumber => $meisaiData) {
                if ($meisaiData['soubahinKubun'] !== '2') {
                    //相場品でなければチェックが必要
                    if ($denpyoTankaControlKubun === '0') {
                        //承認済み単価のみ許可の場合、売上伝票（未出荷時は入出荷予定伝票）に登録済みの単価もチェックＯＫ
                        $honbuTankaList = [
                            $shokuzaiDataList[$rowNumber - 1]['本部売価'],
                            $shokuzaiDataList[$rowNumber - 1]['売上仕入単価'],
                        ];
                        $tenpoTankaList = [
                            $shokuzaiDataList[$rowNumber - 1]['店舗売価'],
                            $shokuzaiDataList[$rowNumber - 1]['店舗売上仕入単価'],
                        ];
                        if ($requestData->isIsanClearing()) {
                            //違算消込時は、仕入伝票に登録されている単価も許可する
                            $honbuTankaList[] = $shokuzaiDataList[$rowNumber - 1]['仕入_本部単価'];
                            $tenpoTankaList[] = $shokuzaiDataList[$rowNumber - 1]['仕入_店舗単価'];
                        }
                        if (!in_array($meisaiData['honbuTanka'], $honbuTankaList) || !in_array($meisaiData['tenpoTanka'], $tenpoTankaList)) {
                            $errorMessageList[] = "{$rowNumber}行目    食材CD：{$meisaiData['gyoshaShokuzaiCode']}    食材名称：{$meisaiData['gyoshaShokuzaiName']}";
                        }
                    }
                    //マスタ単価と入力値が異なっていれば、完了画面で警告表示（上述の処理で既にエラーの場合、そちらが優先される）
                    if ($meisaiData['honbuTanka'] != $shokuzaiDataList[$rowNumber - 1]['本部売価'] || $meisaiData['tenpoTanka'] != $shokuzaiDataList[$rowNumber - 1]['店舗売価']) {
                        $infoMessageList[] = "{$rowNumber}行目    食材CD：{$meisaiData['gyoshaShokuzaiCode']}    食材名称：{$meisaiData['gyoshaShokuzaiName']}";
                    }
                }
            }
        } else {
            //新規伝票登録の場合
            foreach ($requestData->meisaiDataList() as $rowNumber => $meisaiData) {
                if ($meisaiData['soubahinKubun'] !== '2') {
                    //相場品でなければチェックが必要
                    foreach ($shokuzaiDataList as $shokuzaiData) {
                        if ($meisaiData['gyoshaShokuzaiCode'] === $shokuzaiData['業者食材CD']) {
                            if ($meisaiData['honbuTanka'] != $shokuzaiData['本部売価'] || $meisaiData['tenpoTanka'] != $shokuzaiData['店舗売価']) {
                                if ($denpyoTankaControlKubun === '0') {
                                    //承認済み単価のみ許可
                                    $errorMessageList[] = "{$rowNumber}行目    食材CD：{$meisaiData['kigyoShokuzaiCode']}    食材名称：{$meisaiData['gyoshaShokuzaiName']}";
                                } else {
                                    //未承認単価も許可
                                    $infoMessageList[] = "{$rowNumber}行目    食材CD：{$meisaiData['kigyoShokuzaiCode']}    食材名称：{$meisaiData['gyoshaShokuzaiName']}";
                                }
                            }
                        }
                    }
                }
            }
        }
        if ($errorMessageList) {
            $resultType = 'back';
            $resultMessage = "承認済み単価のみ登録および修正可能です。\n";
            $resultMessage .= "※以下、承認済み単価でない食材\n";
            $resultMessage .= implode("\n", $errorMessageList);
        } else if ($infoMessageList) {
            if ($resultMessage === '') {
                $resultType = 'success';
                $resultMessage = "\n※入力された食材単価はマスタ単価と異なっています。\n";
                $resultMessage .= "必要に応じて修正を行ってください。\n";
                $resultMessage .= implode("\n", $infoMessageList);
            }
        }
        return compact('resultType', 'resultMessage');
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
     * @param Tjf060RequestData $requestData 画面引継値
     * @return array                         [
     *                                       'resultType'    => 'success' or 'back' or 'error',
     *                                       'resultMessage' => メッセージ,
     *                                       ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsCheckForEatAnd(Tjf060RequestData $requestData): array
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
   AND [旧企業終了日] < :uriageDate_1
 UNION ALL
SELECT 2 AS 結果コード
      ,[MNT_イートアンド移行店舗情報].[新企業開始日] AS 結果日付
  FROM [MNT_イートアンド移行店舗情報] WITH(NOLOCK)
 WHERE [新企業CD]     = :kigyoCode_2
   AND [新店舗CD]     = :tenpoCode_2
   AND [新企業開始日] > :uriageDate_2
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $requestData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_2', $requestData->kigyoCode());
        $stmt->bindIntValue('tenpoCode_1', $requestData->tenpoCode());
        $stmt->bindIntValue('tenpoCode_2', $requestData->tenpoCode());
        $stmt->bindStrValue('uriageDate_1', $requestData->uriageDate());
        $stmt->bindStrValue('uriageDate_2', $requestData->uriageDate());
        try {
            $result = $stmt->selectFirstRow();
            $resultType = 'back';
            $tempDate = date_create_immutable($result['結果日付'])->format(DateTimeUtility::DATE_JP);
            switch ($result['結果コード']) {
                case '1':
                    //旧企業終了日より後に、旧企業店舗からの伝票登録
                    $resultMessage = "移行元企業店舗の場合、売上日が $tempDate より後の伝票は登録できません。";
                    break;
                default:
                    //新企業開始日より前に、新企業店舗からの伝票登録
                    $resultMessage = "移行先企業店舗の場合、売上日が $tempDate より前の伝票は登録できません。";
            }
        } catch (AspitNoRecordException $e) {
            //レコード無しはチェックＯＫ
        }
        return compact('resultType', 'resultMessage');
    }

    /**
     * 店舗使用食材データ の取得
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return array 食材データリスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectShokuzaiDataList(Tjf060RequestData $requestData): array
    {
        //WJ_売上伝票_明細単価情報の登録
        $createDateTime = date_create()->format(DateTimeUtility::DATE_TIME);
        $this->insertTankaInformation($requestData, $createDateTime);

        //SQL構築
        $parameterInfoList = new ParameterInfoList();
        $sql = <<<PARTS
SELECT 店舗使用食材.[業者食材CD]
      ,店舗使用食材.[企業食材CD]
      ,店舗使用食材.[食材ID枝番]
      ,店舗使用食材.[相場品区分]
      ,CASE WHEN 店舗使用食材.[新消費税区分開始日] > :nouhinDate_01
            THEN 店舗使用食材.[消費税区分] ELSE 店舗使用食材.[新消費税区分]
       END AS 消費税区分
      ,店舗使用食材.[消費税率区分]
      ,[M_大分類].[科目CD]
      ,店舗使用食材.[大分類CD]
      ,店舗使用食材.[中分類CD]
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= 基準日.[基準日] AND 基準日.[基準日] <= 店舗使用食材.[適用終了日_店舗毎]
            THEN CASE WHEN 店舗使用食材.[新単価開始日_店舗毎] <= 基準日.[基準日]
                 THEN 店舗使用食材.[本部新売価_店舗毎]
                 ELSE 店舗使用食材.[本部旧売価_店舗毎]
            END
            ELSE CASE WHEN 店舗使用食材.[新単価開始日] <= :nouhinDate_02
                 THEN 店舗使用食材.[本部新売価]
                 ELSE 店舗使用食材.[本部旧売価]
            END
       END AS 本部売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= 基準日.[基準日] AND 基準日.[基準日] <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗売価_店舗毎_1
            ELSE 店舗使用食材.[店舗売価]
       END AS [店舗売価]
PARTS;
        $sql = str_replace('店舗売価_店舗毎_1', $this->getTenpoBaikaPerTenpoByCode($requestData->kigyoCode(), $requestData->tenpoCode()), $sql);

        $parameterInfoList->addStrValue('nouhinDate_01', $requestData->nouhinDate());
        $parameterInfoList->addStrValue('nouhinDate_02', $requestData->nouhinDate());
        $parameterInfoList->addStrValue('nouhinDate_06', $requestData->nouhinDate());

        if ($requestData->isIsanClearing()) {
            $sql .= <<<PARTS
      ,ISNULL([WJ_売上伝票_明細単価情報].[仕入伝票_仕入単価],
              CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
              AND 店舗使用食材.[適用開始日_店舗毎] <= 基準日.[基準日] AND 基準日.[基準日] <= 店舗使用食材.[適用終了日_店舗毎]
                   THEN CASE WHEN 店舗使用食材.[新単価開始日_店舗毎] <= 基準日.[基準日]
                        THEN 店舗使用食材.[本部新売価_店舗毎]
                        ELSE 店舗使用食材.[本部旧売価_店舗毎]
                   END
                   ELSE CASE WHEN 店舗使用食材.[新単価開始日] <= :nouhinDate_03
                        THEN 店舗使用食材.[本部新売価]
                        ELSE 店舗使用食材.[本部旧売価]
                   END
              END
       ) AS 仕入_本部単価
      ,ISNULL([WJ_売上伝票_明細単価情報].[仕入伝票_店舗仕入単価],
            CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
            AND 店舗使用食材.[適用開始日_店舗毎] <= 基準日.[基準日] AND 基準日.[基準日] <= 店舗使用食材.[適用終了日_店舗毎]
                 THEN 店舗売価_店舗毎_2
                 ELSE 店舗使用食材.[店舗売価]
            END
      ) AS 仕入_店舗単価
PARTS;
            $sql = str_replace('店舗売価_店舗毎_2', $this->getTenpoBaikaPerTenpoByCode($requestData->kigyoCode(), $requestData->tenpoCode()), $sql);

            $parameterInfoList->addStrValue('nouhinDate_03', $requestData->nouhinDate());
        }

        if ($requestData->isModify()) {
            $sql .= <<<PARTS
      ,ISNULL([WJ_売上伝票_明細単価情報].[売上伝票_店舗売上単価], [WJ_売上伝票_明細単価情報].[入出荷予定伝票_店舗仕入単価]) AS 店舗売上仕入単価
      ,ISNULL([WJ_売上伝票_明細単価情報].[売上伝票_売上単価], [WJ_売上伝票_明細単価情報].[入出荷予定伝票_仕入単価]) AS 売上仕入単価
      ,[WJ_売上伝票_明細単価情報].[入出荷予定伝票_店舗仕入単価] AS 入出荷_店舗仕入単価
      ,[WJ_売上伝票_明細単価情報].[入出荷予定伝票_仕入単価] AS 入出荷_仕入単価
PARTS;
        } else {
            $sql .= <<<PARTS
      ,0 AS 店舗売上仕入単価
      ,0 AS 売上仕入単価
      ,0 AS 入出荷_店舗仕入単価
      ,0 AS 入出荷_仕入単価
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
  LEFT JOIN [M_大分類] WITH(NOLOCK)
    ON [M_大分類].[企業CD]   = 店舗使用食材.[企業CD]
   AND [M_大分類].[大分類CD] = 店舗使用食材.[大分類CD]
  LEFT JOIN [WJ_売上伝票_明細単価情報] WITH(NOLOCK)
    ON [WJ_売上伝票_明細単価情報].[作成日時] = :createDateTime
   AND [WJ_売上伝票_明細単価情報].[AspitID] = :aspitId
   AND [WJ_売上伝票_明細単価情報].[企業CD] = 店舗使用食材.[企業CD]
   AND [WJ_売上伝票_明細単価情報].[企業伝票番号] = :denpyoNumber
   AND [WJ_売上伝票_明細単価情報].[業者食材CD] = 店舗使用食材.[業者食材CD]
 CROSS JOIN (SELECT :nouhinDate_06 AS 基準日) AS 基準日
 WHERE 店舗使用食材.[企業CD]   = :kigyoCode
   AND 店舗使用食材.[店舗CD]   = :tenpoCode
   AND 店舗使用食材.[仕入先CD] = :shiiresakiCode
   AND 店舗使用食材.[開始日]  <= :nouhinDate_04
   AND 店舗使用食材.[終了日]   > :nouhinDate_05
PARTS;
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        if ($requestData->isReturnOrDiffer()) {
            //差分伝票作成、または返品伝票作成の場合、返品元伝票番号
            $parameterInfoList->addIntValue('denpyoNumber', $requestData->motoDenpyoNumber());
        } else {
            //上記以外の場合、企業伝票番号
            $parameterInfoList->addIntValue('denpyoNumber', $requestData->denpyoNumber());
        }
        $parameterInfoList->addIntValue('kigyoCode', $requestData->kigyoCode());
        $parameterInfoList->addIntValue('tenpoCode', $requestData->tenpoCode());
        $parameterInfoList->addIntValue('shiiresakiCode', $requestData->shiiresakiCode());
        $parameterInfoList->addStrValue('nouhinDate_04', $requestData->nouhinDate());
        $parameterInfoList->addStrValue('nouhinDate_05', $requestData->nouhinDate());
        $parameterInfoList->addStrValue('nouhinDate_06', $requestData->nouhinDate());

        $temp = [];
        foreach ($requestData->meisaiDataList() as $rowNumber => $meisaiData) {
            if ($meisaiData['gyoshaShokuzaiCode'] !== '') {
                $temp[] = ":gyoshaShokuzaiCode_{$rowNumber}";
                $parameterInfoList->addStrValue("gyoshaShokuzaiCode_{$rowNumber}", $meisaiData['gyoshaShokuzaiCode']);
            }
        }
        if ($temp) {
            $temp = implode(',', $temp);
            $sql .= <<<PARTS
   AND 店舗使用食材.[業者食材CD] IN ({$temp})
PARTS;
        }

        if ($requestData->isModify()) {
            $sql .= <<<PARTS
 ORDER BY [WJ_売上伝票_明細単価情報].[行番号]
PARTS;
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->selectArrayData();
    }

    /**
     * WJ_売上伝票_明細単価情報 の登録（DELETE - INSERT）
     *
     * @param Tjf060RequestData $requestData    画面引継値
     * @param string            $createDateTime 作成日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function insertTankaInformation(Tjf060RequestData $requestData, string $createDateTime): int
    {
        //SQL構築（DELETE）
        $sql = <<<SQL
DELETE FROM [WJ_売上伝票_明細単価情報]
 WHERE [作成日時] = :createDateTime
   AND [AspitID]  = :aspitId
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->executeSql();

        //SQL構築（INSERT）
        $sql = 'INSERT INTO' . ' ';
        $sql .= <<<PARTS
 [WJ_売上伝票_明細単価情報]
     ( 作成日時
      ,AspitID
      ,企業CD
      ,企業伝票番号
      ,行番号
      ,業者食材CD
      ,入出荷予定伝票_店舗仕入単価
      ,入出荷予定伝票_仕入単価
      ,売上伝票_店舗売上単価
      ,売上伝票_売上単価
      ,仕入伝票_店舗仕入単価
      ,仕入伝票_仕入単価
     )
SELECT :createDateTime
      ,:aspitId
      ,[S_入出荷予定伝票MF].[企業CD]
      ,[S_入出荷予定伝票MF].[企業伝票番号]
      ,[S_入出荷予定伝票MF].[行番号]
      ,[S_入出荷予定伝票MF].[業者食材CD]
      ,[S_入出荷予定伝票MF].[店舗仕入単価] AS 入出荷予定伝票_店舗仕入単価
      ,[S_入出荷予定伝票MF].[仕入単価] AS 入出荷予定伝票_仕入単価
PARTS;
        if (!$requestData->fromTjf040()) {
            $sql .= <<<PARTS
      ,[S_売上伝票MF].[店舗売上単価] AS 売上伝票_店舗売上単価
      ,[S_売上伝票MF].[売上単価] AS 売上伝票_売上単価
PARTS;
        } else {
            $sql .= <<<PARTS
      ,NULL AS 売上伝票_店舗売上単価
      ,NULL AS 売上伝票_売上単価
PARTS;
        }
        if ($requestData->isIsanClearing()) {
            $sql .= <<<PARTS
      ,[S_仕入伝票MF].[店舗仕入単価] AS 仕入伝票_店舗仕入単価
      ,[S_仕入伝票MF].[仕入単価] AS 仕入伝票_仕入単価
PARTS;
        } else {
            $sql .= <<<PARTS
      ,NULL AS 仕入伝票_店舗仕入単価
      ,NULL AS 仕入伝票_仕入単価
PARTS;
        }
        $sql .= <<<PARTS
  FROM [S_入出荷予定伝票MF] WITH(NOLOCK)
PARTS;
        if (!$requestData->fromTjf040()) {
            $sql .= <<<PARTS
  LEFT JOIN [S_売上伝票MF] WITH(NOLOCK)
    ON [S_売上伝票MF].[企業CD] = [S_入出荷予定伝票MF].[企業CD]
   AND [S_売上伝票MF].[企業伝票番号] = [S_入出荷予定伝票MF].[企業伝票番号]
   AND [S_売上伝票MF].[行番号] = [S_入出荷予定伝票MF].[行番号]
PARTS;
        }
        if ($requestData->isIsanClearing()) {
            $sql .= <<<PARTS
  LEFT JOIN [S_仕入伝票MF] WITH(NOLOCK)
    ON [S_仕入伝票MF].[企業CD] = [S_入出荷予定伝票MF].[企業CD]
   AND [S_仕入伝票MF].[企業伝票番号] = [S_入出荷予定伝票MF].[企業伝票番号]
   AND [S_仕入伝票MF].[行番号] = [S_入出荷予定伝票MF].[行番号]
PARTS;
        }
        $sql .= <<<PARTS
 WHERE [S_入出荷予定伝票MF].[企業CD] = :kigyoCode
   AND [S_入出荷予定伝票MF].[企業伝票番号] = :denpyoNumber
PARTS;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        if ($requestData->isReturnOrDiffer()) {
            //差分伝票作成、または返品伝票作成の場合、返品元伝票番号
            $stmt->bindIntValue('denpyoNumber', $requestData->motoDenpyoNumber());
        } else {
            //上記以外の場合、企業伝票番号
            $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        }
        return $stmt->executeSql();
    }

    /**
     * 科目変換マスタ存在チェック
     *
     * @param Tjf060RequestData $requestMode 動作モード
     * @return bool レコードが存在すればTrue
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectExistsKamokuHenkan(Tjf060RequestData $requestMode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_科目変換設定] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] IN (0, :tenpoCode)
   AND [部門CD] = :bumonCode
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestMode->kigyoCode());
        $stmt->bindIntValue('tenpoCode', $requestMode->tenpoCode());
        $stmt->bindIntValue('bumonCode', $requestMode->bumonCode());
        return $stmt->selectExistData();
    }

    /**
     * 食材科目存在チェック
     *
     * @param Tjf060RequestData $requestMode   動作モード
     * @param string            $daibunruiCode 大分類CD
     * @param string            $chubunruiCode 中分類CD
     * @return string 科目CD
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectShokuzaiKamokuCode(Tjf060RequestData $requestMode, string $daibunruiCode, string $chubunruiCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT ISNULL(TMP_科目変換_個別店舗個別中分類.[変換後科目CD],
       ISNULL(TMP_科目変換_個別店舗全中分類.[変換後科目CD],
       ISNULL(TMP_科目変換_全店舗個別中分類.[変換後科目CD],
       ISNULL(TMP_科目変換_全店舗全中分類.[変換後科目CD], TMP_大分類.[科目CD]))))
  FROM (
        SELECT * FROM [M_大分類] WITH(NOLOCK)
         WHERE [企業CD]   = :kigyoCode_01
           AND [大分類CD] = :daibunruiCode_01
       ) TMP_大分類
  LEFT JOIN (
             SELECT * FROM [M_科目変換設定] WITH(NOLOCK)
              WHERE [企業CD]   = :kigyoCode_02
                AND [店舗CD]   = 0
                AND [部門CD]   = :bumonCode_01
                AND [大分類CD] = :daibunruiCode_02
                AND [中分類CD] = 0
            ) TMP_科目変換_全店舗全中分類
    ON TMP_科目変換_全店舗全中分類.企業CD   = TMP_大分類.企業CD
   AND TMP_科目変換_全店舗全中分類.大分類CD = TMP_大分類.大分類CD
  LEFT JOIN (
             SELECT * FROM [M_科目変換設定]
              WHERE [企業CD]   = :kigyoCode_03
                AND [店舗CD]   = 0
                AND [部門CD]   = :bumonCode_02
                AND [大分類CD] = :daibunruiCode_03
                AND [中分類CD] = :chubunruiCode_01
            ) AS TMP_科目変換_全店舗個別中分類
    ON TMP_科目変換_全店舗個別中分類.企業CD   = TMP_大分類.企業CD
   AND TMP_科目変換_全店舗個別中分類.大分類CD = TMP_大分類.大分類CD
LEFT JOIN (
             SELECT * FROM [M_科目変換設定]
              WHERE [企業CD]   = :kigyoCode_04
                AND [店舗CD]   = :tenpoCode_01
                AND [部門CD]   = :bumonCode_03
                AND [大分類CD] = :daibunruiCode_04
                AND [中分類CD] = 0
            ) AS TMP_科目変換_個別店舗全中分類
    ON TMP_科目変換_個別店舗全中分類.企業CD   = TMP_大分類.企業CD
   AND TMP_科目変換_個別店舗全中分類.大分類CD = TMP_大分類.大分類CD
LEFT JOIN (
             SELECT * FROM [M_科目変換設定]
              WHERE [企業CD]   = :kigyoCode_05
                AND [店舗CD]   = :tenpoCode_02
                AND [部門CD]   = :bumonCode_04
                AND [大分類CD] = :daibunruiCode_05
                AND [中分類CD] = :chubunruiCode_02
            ) AS TMP_科目変換_個別店舗個別中分類
    ON TMP_科目変換_個別店舗個別中分類.企業CD   = TMP_大分類.企業CD
   AND TMP_科目変換_個別店舗個別中分類.大分類CD = TMP_大分類.大分類CD
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_01', $requestMode->kigyoCode());
        $stmt->bindIntValue('kigyoCode_02', $requestMode->kigyoCode());
        $stmt->bindIntValue('kigyoCode_03', $requestMode->kigyoCode());
        $stmt->bindIntValue('kigyoCode_04', $requestMode->kigyoCode());
        $stmt->bindIntValue('kigyoCode_05', $requestMode->kigyoCode());
        $stmt->bindIntValue('tenpoCode_01', $requestMode->tenpoCode());
        $stmt->bindIntValue('tenpoCode_02', $requestMode->tenpoCode());
        $stmt->bindIntValue('bumonCode_01', $requestMode->bumonCode());
        $stmt->bindIntValue('bumonCode_02', $requestMode->bumonCode());
        $stmt->bindIntValue('bumonCode_03', $requestMode->bumonCode());
        $stmt->bindIntValue('bumonCode_04', $requestMode->bumonCode());
        $stmt->bindIntValue('daibunruiCode_01', $daibunruiCode);
        $stmt->bindIntValue('daibunruiCode_02', $daibunruiCode);
        $stmt->bindIntValue('daibunruiCode_03', $daibunruiCode);
        $stmt->bindIntValue('daibunruiCode_04', $daibunruiCode);
        $stmt->bindIntValue('daibunruiCode_05', $daibunruiCode);
        $stmt->bindIntValue('chubunruiCode_01', $chubunruiCode);
        $stmt->bindIntValue('chubunruiCode_02', $chubunruiCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * 仕入最終伝票番号の更新と、更新後の値の取得処理
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return string 新企業伝票番号
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateAndSelectDenpyoNumber(Tjf060RequestData $requestData): string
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
     * 営業所CDの取得処理。
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return string 営業所CD
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectEigyoshoCode(Tjf060RequestData $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [営業所CD] FROM [M_仕入先営業所設定] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
  AND [仕入先CD] = :shiiresakiCode
  AND [店舗CD] = :tenpoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('shiiresakiCode', $requestData->shiiresakiCode());
        $stmt->bindIntValue('tenpoCode', $requestData->tenpoCode());

        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }

    /**
     * 受注営業所の取得処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $shiiresakiCode 仕入先CD
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectJuchuEigyosho(string $kigyoCode, string $tenpoCode, string $shiiresakiCode): array
    {
        if ($kigyoCode && $tenpoCode && $shiiresakiCode) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [営業所CD] AS juchuEigyoshoCode
,[営業所略称] AS juchuEigyoshoName
 FROM [M_仕入先営業所] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM [M_仕入先営業所設定] WITH(NOLOCK)
  WHERE [M_仕入先営業所設定].[企業CD] = :kigyoCode
    AND [M_仕入先営業所設定].[仕入先CD] = :shiiresakiCode
    AND [M_仕入先営業所設定].[店舗CD] = :tenpoCode
    AND [M_仕入先営業所].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]
    AND [M_仕入先営業所].[営業所CD] = [M_仕入先営業所設定].[営業所CD]
)
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);

            try {
                return $stmt->selectFirstRow();
            } catch (AspitNoRecordException $e) {
                //見つからない時は-1を返却
            }
        }
        return ['juchuEigyoshoCode' => '-1', 'juchuEigyoshoName' => ''];
    }

    /**
     * W_消費税計算_伝票単位の登録処理
     *
     * @param Tjf060RequestData $requestData     画面引継値
     * @param string            $eigyoshoCode    営業所CD
     * @param string            $denpyoTypeKubun 伝票種類区分
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertWTaxCalculate(Tjf060RequestData $requestData, string $eigyoshoCode, string $denpyoTypeKubun): int
    {
        //新規伝票登録時、新しい伝票番号が未取得なので一旦 0 として登録する
        $denpyoNumber = (!$requestData->isModify() || $requestData->isReturnOrDiffer()) ? '0' : $requestData->denpyoNumber();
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
      ,:kigyoCode_01
      ,:denpyoNumber
      ,:tenpoCode
      ,:bumonCode
      ,:shiiresakiCode_01
      ,:eigyoshoCode
      ,:kamokuCode
      ,:uriageDate
      ,:denpyoKubun
      ,:henpinMotoNengetsu
      ,:oldTaxRateFlag
      ,[締日]
      ,[消費税端数桁数]
      ,[消費税端数処理区分]
      ,[合計端数桁数]
      ,[合計端数処理区分]
      ,[消費税計算方法切替月度]
      ,[消費税計算方法区分]
  FROM [M_企業仕入先] WITH(NOLOCK)
 WHERE [企業CD]   = :kigyoCode_02
   AND [仕入先CD] = :shiiresakiCode_02
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('denpyoTypeKubun', $denpyoTypeKubun);
        $stmt->bindIntValue('kigyoCode_01', $requestData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_02', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        $stmt->bindIntValue('tenpoCode', $requestData->tenpoCode());
        $stmt->bindIntValue('bumonCode', $requestData->bumonCode());
        $stmt->bindIntValue('shiiresakiCode_01', $requestData->shiiresakiCode());
        $stmt->bindIntValue('shiiresakiCode_02', $requestData->shiiresakiCode());
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('kamokuCode', $requestData->kamokuCode());
        $stmt->bindStrValue('uriageDate', $requestData->uriageDate());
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
       ,:denpyoNumber
       ,:rowNumber
       ,:kigyoShokuzaiCode
       ,:gyoshaShokuzaiCode
       ,:shukkaAmount
       ,:tenpoTanka
       ,:honbuTanka
       ,:taxKubun
       ,:taxRateKubun
       )
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
            $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
            $stmt->bindIntValue('denpyoTypeKubun', $denpyoTypeKubun);
            $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
            $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
            $stmt->bindIntValue('rowNumber', $rowNumber);
            $stmt->bindStrValue('kigyoShokuzaiCode', $meisaiData['kigyoShokuzaiCode']);
            $stmt->bindStrValue('gyoshaShokuzaiCode', $meisaiData['gyoshaShokuzaiCode']);
            $stmt->bindDecValue('shukkaAmount', $meisaiData['shukkaAmount']);
            if ($denpyoTypeKubun === DenpyoTypeKubun::NYUSHUKKA) {
                $stmt->bindDecValue('tenpoTanka', $meisaiData['masterTenpoTanka']);
                $stmt->bindDecValue('honbuTanka', $meisaiData['masterHonbuTanka']);
            } else {
                $stmt->bindDecValue('tenpoTanka', $meisaiData['tenpoTanka']);
                $stmt->bindDecValue('honbuTanka', $meisaiData['honbuTanka']);
            }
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
     * @throws AspitException PDOエラー発生時
     */
    public function executePWTaxCalculate(string $createDateTime)
    {
        //[PW_消費税計算_伝票単位] 作成日時, AspitID
        $sql = 'EXECUTE [dbo].[PW_消費税計算_伝票単位] :varCreateDateTime, :varAspitId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('varCreateDateTime', $createDateTime);
        $stmt->bindStrValue('varAspitId', $this->getAspitID());

        /*
        * ストアドプロシージャの実行およびエラー発生時のリトライ処理
        * {$limitRetryNum} で設定した回数を上限にリトライを行う
        * ※ストアドプロシージャ内でもリトライ処理があるが、デッドロック発生時のリトライが機能していないためPHP側でリトライを行う
        */

        // リトライ回数の限度値
        $limitRetryNum = 3;

        // リトライ回数のカウンター
        $retryCount = 0;

        // リトライ処理開始
        while (True) {

            try {
                //ストアドプロシージャの実行
                $stmt->executeProcedure('PW_消費税計算_伝票単位');

                // 正常に終了した場合ループを抜ける
                break;
            } // PDOエラー発生時
            catch (AspitPDOException $pdoEx) {

                // {$pdoEx} のコードがタイムアウトまたはデッドロックの場合
                if ($pdoEx->isSystemRetryPossible()) {

                    // リトライ回数が限度値の場合、ログを出力し例外をスローする
                    if ($retryCount == $limitRetryNum) {
                        $this->logger->error("Tjf060Dao->executePWTaxCalculate：リトライ上限回数に達したため処理を終了します", $pdoEx);
                        throw new AspitException($pdoEx->getMessage(), $pdoEx->getCode());
                    }

                    // リトライカウンターをインクリメントしログを出力
                    $retryCount++;
                    $this->logger->error("Tjf060Dao->executePWTaxCalculate：タイムアウトまたはデッドロック発生。{$retryCount}回目のリトライを実行", $pdoEx);
                } // リトライ不可エラーの場合はリトライを実行せず、ログを出力し例外をスロー
                else {
                    $this->logger->error('Tjf060Dao->executePWTaxCalculate：リトライ不可例外発生', $pdoEx);
                    throw new AspitException($pdoEx->getMessage(), $pdoEx->getCode());
                }
            }
        }

        //計算の結果、店舗伝票合計金額がNULLのレコードが存在すればエラー扱いとする
        if ($this->selectExistsIsNullOutTenpoDenpyoSummaryKingaku($createDateTime)) {
            throw new AspitDatabaseException('店舗伝票合計金額が正しくないため登録できません', CODE_COMMAND_ERROR);
        }
    }

    /**
     * 画面入力値チェック
     *
     * resultTypeについて
     * 'success'：処理続行可能。
     * 'alert'  ：処理を続行するかユーザ判断が必要。一旦画面に戻してアラート表示後、必要ならば再処理。
     * 'back'   ：処理を中断。画面表示はそのままエラーメッセージを表示し、続けての操作が可能。
     * 'error'  ：処理を中断。画面操作ではエラーを解決できないため、明細やコマンドを非表示化して続けての操作も不可能。
     *
     * @param Tjf060RequestData $requestData    画面引継値
     * @param array             $validateResult 処理前チェック結果
     * @return array                            [
     *                                          'resultType'    => 'success' or 'alert' or 'back' or 'error',
     *                                          'resultMessage' => メッセージ,
     *                                          ]
     * @throws AspitDatabaseException DBエラー時
     */
    public function validateInputData(Tjf060RequestData $requestData, array $validateResult): array
    {
        $resultType = $validateResult['resultType'];
        $resultMessage = $validateResult['resultMessage'];
        if ($requestData->denpyoNumber() !== '0') {
            //違算チェック
            if ($this->selectExistsIsan($requestData)) {
                $resultType = 'error';
                $uriageDateLabel = $requestData->uriageDateLabel();
                $resultMessage = "この伝票は違算が発生する為確定できません。\n金額、{$uriageDateLabel}を確認してください。";
            }
        }

        //買掛締済みチェック
        $tempMessage = $this->selectValidateKaikakeShime($requestData);
        if ($tempMessage !== '') {
            $resultType = 'error';
            $resultMessage = $tempMessage;
        }

        if ($requestData->bumonCode() === '0' && !$requestData->isModify()) {
            //伝票登録時、部門が存在すれば部門指定必須
            if ($this->selectExistsBumon($requestData)) {
                $resultType = 'back';
                $resultMessage = $this->getMessage(CODE_VALIDATE_SELECTION_REQUIRED, '部門');
            }
        }

        if ($requestData->isModify() && !$requestData->isReturnOrDiffer()) {
            //伝票更新時、更新日付チェック
            $tempMessage = $this->validateUpdateDateTime($requestData);
            if ($tempMessage !== '') {
                $resultType = 'error';
                $resultMessage = $tempMessage;
            }
        }
        return [
            'resultType'    => $resultType,
            'resultMessage' => $resultMessage,
        ];
    }

    /**
     * 違算チェック
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return bool 違算が存在するときTrue
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectExistsIsan(Tjf060RequestData $requestData): bool
    {
        //SQL構築（伝票制御区分のチェック）
        $sql = <<<SQL
SELECT *
FROM [S_売上伝票HF] AS [伝票HF] WITH(NOLOCK)
INNER JOIN [S_仕入伝票HF] WITH(NOLOCK)
  ON [S_仕入伝票HF].[企業CD] = [伝票HF].[企業CD]
  AND [S_仕入伝票HF].[企業伝票番号] = [伝票HF].[企業伝票番号]
INNER JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [M_企業仕入先].[企業CD] = [伝票HF].[企業CD]
  AND [M_企業仕入先].[仕入先CD] = [伝票HF].[仕入先CD]
WHERE [伝票HF].[企業CD] = :kigyoCode
  AND [伝票HF].[企業伝票番号] = :denpyoNumber
  AND (
    [M_企業仕入先].[伝票制御区分] = 1 AND [伝票HF].[発注日] <> ''
    OR [M_企業仕入先].[伝票制御区分] = 2 AND ([伝票HF].[発注日] <> '' OR [S_仕入伝票HF].[企業CD] > 0)
    OR [M_企業仕入先].[伝票制御区分] = 3 AND [S_仕入伝票HF].[企業CD] > 0
  )
SQL;
        if ($requestData->fromTjf040()) {
            $sql = str_replace('S_売上伝票HF', 'S_入出荷予定伝票HF', $sql);
        }
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        if (!$stmt->selectExistData()) {
            //伝票制御区分が双方伝票確定時でなければ違算なしとして扱う
            return false;
        }

        //SQL構築（決算日と月度ﾌﾗｸﾞの取得）
        $sql = <<<SQL
SELECT [決算日]
      ,[月度ﾌﾗｸﾞ]
  FROM [M_企業] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        try {
            $kigyoData = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException($e->getMessage());
        }

        //SQL構築（伝票データの取得）
        $sql = <<<SQL
SELECT CASE WHEN [M_ｺﾝﾄﾛｰﾙ].[新消費税開始日] > :uriageDate
            THEN CASE WHEN     ([S_仕入伝票HF].[伝票合計金額]     + [S_仕入伝票HF].[伝票外税消費税金額])     = ([W_消費税計算_伝票単位HF].[OUT_伝票合計金額]     + [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額])
                           AND ([S_仕入伝票HF].[店舗伝票合計金額] + [S_仕入伝票HF].[店舗伝票外税消費税金額]) = ([W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額] + [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額])
                      THEN 0
                      ELSE 1
                 END
            ELSE CASE WHEN     ([S_仕入伝票HF].[伝票合計金額]           - [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額])     = ([W_消費税計算_伝票単位HF].[OUT_伝票合計金額]           - [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額])
                           AND ([S_仕入伝票HF].[店舗伝票合計金額]       - [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額]) = ([W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額]       - [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額])
                           AND ([S_仕入伝票HF].[伝票外税消費税金額]     + [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額])     = ([W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額]     + [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額])
                           AND ([S_仕入伝票HF].[店舗伝票外税消費税金額] + [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額]) = ([W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額] + [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額])
                           AND [S_仕入伝票ｻﾌﾞHF].[伝票非課税対象金額]                                                 = [W_消費税計算_伝票単位HF].[OUT_伝票非課税対象金額]
                           AND [S_仕入伝票HF].[旧税率ﾌﾗｸﾞ]                                                            = [W_消費税計算_伝票単位HF].[OUT_旧税率フラグ]
                      THEN 0
                      ELSE 1
                 END
       END AS [違算フラグ]
      ,[S_仕入伝票HF].[精算仕入日]
  FROM [S_仕入伝票HF]
 INNER JOIN [S_仕入伝票ｻﾌﾞHF]
    ON [S_仕入伝票ｻﾌﾞHF].[企業CD]       = [S_仕入伝票HF].[企業CD]
   AND [S_仕入伝票ｻﾌﾞHF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
 INNER JOIN [W_消費税計算_伝票単位HF] WITH(NOLOCK)
    ON [W_消費税計算_伝票単位HF].[IN_企業CD]       = [S_仕入伝票HF].[企業CD]
   AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
   AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = 2
 INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
    ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 WHERE [W_消費税計算_伝票単位HF].[作成日時] = :createDateTime
   AND [W_消費税計算_伝票単位HF].[AspitID]  = :aspitID
   AND [S_仕入伝票HF].[企業CD]              = :kigyoCode
   AND [S_仕入伝票HF].[企業伝票番号]        = :denpyoNumber
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('uriageDate', $requestData->uriageDate());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        try {
            $denpyoData = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //違算なしとして扱う
            return false;
        }

        //画面引継値と取得した明細データからそれぞれ月度開始日を取得
        $seisanGetsudo = $this->getGetsudo($requestData->uriageDate(), $kigyoData['決算日'], $kigyoData['月度ﾌﾗｸﾞ']);
        $uriageGetsudo = $this->getGetsudo($denpyoData['精算仕入日'], $kigyoData['決算日'], $kigyoData['月度ﾌﾗｸﾞ']);

        //違算チェック
        if ($denpyoData['違算フラグ'] === '1' || $seisanGetsudo !== $uriageGetsudo) {
            //違算あり
            return true;
        }
        //違算なし
        return false;
    }

    /**
     * 買掛締済みチェック
     *
     * @param Tjf060RequestData $requestMode 動作モード
     * @return string エラーメッセージ（チェックＯＫの場合は空文字）
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectValidateKaikakeShime(Tjf060RequestData $requestMode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
       [買掛締年月日]
  FROM [VJ_買掛締]
 WHERE [企業CD]       =  :kigyoCode
   AND [仕入先CD]     =  :shiiresakiCode
   AND [買掛締年月日] >= :uriageDate
 ORDER BY [買掛締年月日] DESC
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestMode->kigyoCode());
        $stmt->bindIntValue('shiiresakiCode', $requestMode->shiiresakiCode());
        $stmt->bindStrValue('uriageDate', $requestMode->uriageDate());
        try {
            $kaikakeShimeYMD = $stmt->selectFirstData();
            //チェックＮＧ
            return "買掛済です。\n{$kaikakeShimeYMD}以前の{$requestMode->uriageDateLabel()}の入力および修正はできません。";
        } catch (AspitNoRecordException $e) {
            //チェックＯＫ
            return '';
        }
    }

    /**
     * 部門存在チェック
     *
     * @param Tjf060RequestData $requestMode 動作モード
     * @return bool 有効な部門が存在すればTrue
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectExistsBumon(Tjf060RequestData $requestMode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_部門] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [終了日付] >= :baseDate
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestMode->kigyoCode());
        $stmt->bindIntValue('tenpoCode', $requestMode->tenpoCode());
        $stmt->bindStrValue('baseDate', date_create_immutable('today')->format(DateTimeUtility::DATE));
        if ($stmt->selectExistData()) {
            //チェックＮＧ
            return true;
        } else {
            //チェックＯＫ
            return false;
        }
    }

    /**
     * 伝票更新チェック
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return string エラーメッセージ（チェックＯＫの場合は空文字）
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function validateUpdateDateTime(Tjf060RequestData $requestData): string
    {
        if ($requestData->fromTjf040()) {
            //SQL構築
            $sql = <<<SQL
SELECT [更新日付]
      ,[出荷確定ﾌﾗｸﾞ]
  FROM [S_入出荷予定伝票HF]
 WHERE [企業CD]       = :kigyoCode
   AND [企業伝票番号] = :denpyoNumber
SQL;

            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
            $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
            try {
                $data = $stmt->selectFirstRow();
                if ($data['出荷確定ﾌﾗｸﾞ'] === '1') {
                    return '他の処理により出荷確定されています。再度、やり直してください。';
                }
                if ($data['更新日付'] !== $requestData->updateDateTime_backup()) {
                    return '他の処理によりデータが変更されています。再度、やり直してください。';
                }
            } catch (AspitNoRecordException $e) {
                return '他の処理によりデータが変更されています。再度、やり直してください。';
            }
        } else {
            //SQL構築（それ以外(tjf050, guf020)からの遷移時）
            $sql = <<<SQL
SELECT [更新日付]
  FROM [S_売上伝票HF]
 WHERE [企業CD]       = :kigyoCode
   AND [企業伝票番号] = :denpyoNumber
SQL;

            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
            $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
            try {
                $updateDateTime = $stmt->selectFirstData();
                if ($updateDateTime !== $requestData->updateDateTime_backup()) {
                    return '他の処理によりデータが変更されています。再度、やり直してください。';
                }
            } catch (AspitNoRecordException $e) {
                return '他の処理によりデータが変更されています。再度、やり直してください。';
            }
        }
        //チェックＯＫ
        return '';
    }

    /**
     * 自動検品区分の取得
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return string 自動検品区分
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectAutoKenpinKubun(Tjf060RequestData $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [自動検品区分]
  FROM [M_店舗仕入先選択] WITH(NOLOCK)
 WHERE [企業CD]   = :kigyoCode
   AND [店舗CD]   = :tenpoCode
   AND [仕入先CD] = :shiiresakiCode
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('tenpoCode', $requestData->tenpoCode());
        $stmt->bindIntValue('shiiresakiCode', $requestData->shiiresakiCode());
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException($e->getMessage());
        }
    }

    /**
     * W_違算チェック_対象伝票の登録処理
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertIsanCheckTargetDenpyo(Tjf060RequestData $requestData): int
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
,:denpyoNumber
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * 新規伝票登録時、一旦 0 で登録した企業伝票番号を実際に登録する値に更新する
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateDenpyoNumberForCalculateTax(Tjf060RequestData $requestData): int
    {
        $return = 0;
        $aspitSession = $this->getAspitSession();
        //SQL構築(HF)
        $sql = <<<SQL
UPDATE [W_消費税計算_伝票単位HF]
   SET [IN_企業伝票番号] = :denpyoNumber
 WHERE [作成日時]        = :createDateTime
   AND [AspitID]         = :aspitId
   AND [IN_企業CD]       = :kigyoCode
   AND [IN_企業伝票番号] = 0
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $return += $stmt->executeSql();

        //SQL構築(MF)
        $sql = <<<SQL
UPDATE [W_消費税計算_伝票単位MF]
   SET [IN_企業伝票番号] = :denpyoNumber
 WHERE [作成日時]        = :createDateTime
   AND [AspitID]         = :aspitId
   AND [IN_企業CD]       = :kigyoCode
   AND [IN_企業伝票番号] = 0
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $return += $stmt->executeSql();

        return $return;
    }

    /**
     * 更新処理
     *
     * @param Tjf060RequestData $requestData      画面引継値
     * @param string            $autoKenpinKubun  自動検品区分
     * @param string            $motoDenpyoNumber 元企業伝票番号
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitException         DBエラー発生時
     */
    public function executeTransactionSql(Tjf060RequestData $requestData, string $autoKenpinKubun, string $motoDenpyoNumber)
    {
        //売上伝票
        if ($requestData->fromTjf040() || !$requestData->isModify() || $requestData->isReturnOrDiffer()) {
            //未出荷伝票一覧(tjf040)から遷移時、または伝票登録時：登録（出荷確定）
            $this->insertUriageDenpyo($requestData, $autoKenpinKubun);
        } else {
            //上記以外の場合：更新
            $this->updateUriageDenpyo($requestData);
        }
        if ($motoDenpyoNumber <> '0' && $motoDenpyoNumber <> '' && $requestData->softMeritUseFlag()) {
            //差分・返品伝票 かつ ソフメリ使用の場合、元伝票からいくつか値を引き継ぐ
            $this->updateUriageDenpyoForReturnDenpyo($requestData, $motoDenpyoNumber);
        }
        //入出荷予定伝票
        if (!$requestData->isModify() || $requestData->isReturnOrDiffer()) {
            //伝票登録時：登録
            $this->insertNyushukkaYoteiDenpyo($requestData, $autoKenpinKubun);
        } else {
            //上記以外の場合：更新
            $this->updateNyushukkaYoteiDenpyo($requestData);
        }
        if ($requestData->requireTohoAdditionalInformation()) {
            //S_ﾄｰﾎｰ発注伝票付加情報HFの登録/更新
            $this->mergeTohoAdditionalInformation($requestData);
        }
        if ($requestData->eigyoshoCode() > -1 && $requestData->eigyoshoCode() < 9999) {
            //画面から営業所CDを指定している場合
            $this->updateDenpyoEigyoshoCode($requestData->kigyoCode(), $requestData->denpyoNumber(), $requestData->eigyoshoCode());
        }
        //明細備考の登録/更新
        $this->mergeMeisaiRemarks($requestData);
        //在庫引当処理のための情報登録
        $this->insertWGZaikoPicking($requestData);
        //在庫引当処理（ストアド）
        $this->executePGZaikoPicking($requestData->nowDateTime());

        //W_違算チェック_対象伝票への登録
        $this->insertIsanCheckTargetDenpyo($requestData);
        //PW_違算チェック_複数伝票（ストアド実行）
        $this->executePWIsanCheckMultipleDenpyo($requestData->nowDateTime());

        if ($this->selectDenshiChobo()) {
            //売上伝票更新処理（ストアド）
            $this->executePJUriageDenpyoUpdate($requestData);
        }
    }

    /**
     * 売上伝票の登録処理
     *
     * @param Tjf060RequestData $requestData     画面引継値
     * @param string            $autoKenpinKubun 自動検品区分
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function insertUriageDenpyo(Tjf060RequestData $requestData, string $autoKenpinKubun): int
    {
        $return = 0;
        //SQL構築（MF）
        $sql = <<<SQL
INSERT INTO [S_売上伝票MF]
       (
        [企業CD]
       ,[企業伝票番号]
       ,[行番号]
       ,[企業食材CD]
       ,[業者食材CD]
       ,[発注数量]
       ,[出荷数量]
       ,[売上数量]
       ,[店舗売上単価]
       ,[店舗売上金額]
       ,[売上単価]
       ,[売上金額]
       ,[摘要CD]
       ,[摘要文言]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
       ,[消費税区分]
       ,[消費税率区分]
       ,[税抜単価]
       ,[店舗税抜単価]
       ,[単価消費税]
       ,[店舗単価消費税]
       )
SELECT [W_消費税計算_伝票単位MF].[IN_企業CD]
      ,[W_消費税計算_伝票単位MF].[IN_企業伝票番号]
      ,[W_消費税計算_伝票単位MF].[IN_行番号]
      ,[W_消費税計算_伝票単位MF].[IN_企業食材CD]
      ,[W_消費税計算_伝票単位MF].[IN_業者食材CD]
      ,ISNULL([S_入出荷予定伝票MF].[発注数量], 0)
      ,[W_消費税計算_伝票単位MF].[IN_仕入数量]
      ,[W_消費税計算_伝票単位MF].[IN_仕入数量]
      ,[W_消費税計算_伝票単位MF].[IN_店舗単価]
      ,[W_消費税計算_伝票単位MF].[OUT_店舗仕入金額]
      ,[W_消費税計算_伝票単位MF].[IN_単価]
      ,[W_消費税計算_伝票単位MF].[OUT_仕入金額]
      ,ISNULL([S_入出荷予定伝票MF].[摘要CD], 0)
      ,ISNULL([S_入出荷予定伝票MF].[摘要文言], '')
      ,:userID
      ,:updateDateTime
      ,[W_消費税計算_伝票単位MF].[IN_消費税区分]
      ,[W_消費税計算_伝票単位MF].[IN_消費税率区分]
      ,[W_消費税計算_伝票単位MF].[OUT_税抜単価]
      ,[W_消費税計算_伝票単位MF].[OUT_店舗税抜単価]
      ,[W_消費税計算_伝票単位MF].[OUT_単価消費税]
      ,[W_消費税計算_伝票単位MF].[OUT_店舗単価消費税]
  FROM [W_消費税計算_伝票単位MF] WITH(NOLOCK)
  LEFT JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
    ON [S_入出荷予定伝票MF].[企業CD]       = [W_消費税計算_伝票単位MF].[IN_企業CD]
   AND [S_入出荷予定伝票MF].[企業伝票番号] = [W_消費税計算_伝票単位MF].[IN_企業伝票番号]
   AND [S_入出荷予定伝票MF].[行番号]       = [W_消費税計算_伝票単位MF].[IN_行番号]
 WHERE [作成日時]        = :createDateTime
   AND [AspitID]         = :aspitID
   AND [IN_企業CD]       = :kigyoCode
   AND [IN_企業伝票番号] = :denpyoNumber
   AND [IN_伝票種類区分] = :denpyoTypeKubun
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::URIAGE);
        $return += $stmt->executeSql();

        if ($requestData->softMeritUseFlag() !== '0' ||
            $requestData->useDateUseKubun() !== '0' ||
            $requestData->kowakeInputUseKubun() !== '0') {
            //ソフメリ対象企業 または 使用日利用企業 または 小分け入力利用企業 の場合、ｻﾌﾞMFの登録
            $return += $this->insertUriageDenpyoSubMF($requestData, 'insert');
        }
        //SQL構築（HF）
        $sql = <<<PARTS
INSERT INTO [S_売上伝票HF]
       (
        [企業CD]
       ,[企業伝票番号]
       ,[元企業伝票番号]
       ,[仕入先企業伝票番号]
       ,[店舗CD]
       ,[部門CD]
       ,[仕入先CD]
       ,[仕入先営業所CD]
       ,[科目CD]
       ,[発注日]
       ,[出荷日]
       ,[売上日]
       ,[検品区分]
       ,[伝票区分]
       ,[支払区分]
       ,[店舗伝票合計金額]
       ,[店舗伝票外税対象金額]
       ,[店舗伝票外税消費税金額]
       ,[伝票合計金額]
       ,[伝票外税対象金額]
       ,[伝票外税消費税金額]
       ,[確定日時]
       ,[伝票発行区分]
       ,[更新ﾌﾗｸﾞ]
       ,[備考]
       ,[摘要設定]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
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
       )
SELECT [W_消費税計算_伝票単位HF].[IN_企業CD]
      ,[W_消費税計算_伝票単位HF].[IN_企業伝票番号]
      ,ISNULL([S_入出荷予定伝票HF].[元企業伝票番号], :motoDenpyoNumber)
      ,ISNULL([S_入出荷予定伝票HF].[仕入先伝票番号], 0)
      ,[W_消費税計算_伝票単位HF].[IN_店舗CD]
      ,ISNULL([S_入出荷予定伝票HF].[部門CD], :bumonCode)
      ,[W_消費税計算_伝票単位HF].[IN_仕入先CD]
      ,[W_消費税計算_伝票単位HF].[IN_仕入先営業所CD]
      ,:kamokuCode
      ,ISNULL([S_入出荷予定伝票HF].[発注日], '')
      ,ISNULL([S_入出荷予定伝票HF].[仕入日], :nouhinDate)
      ,:uriageDate
      ,ISNULL([S_入出荷予定伝票HF].[検品区分], :kenpinKubun)
      ,ISNULL([S_入出荷予定伝票HF].[伝票区分], :denpyoKubun)
      ,ISNULL([S_入出荷予定伝票HF].[支払区分], :paymentKubun)
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額]
      ,[W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票合計金額]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額]
      ,[W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額]
      ,:fixedDateTime
      ,CASE WHEN [S_入出荷予定伝票HF].[更新ﾌﾗｸﾞ] IS NULL THEN 0
            WHEN [S_入出荷予定伝票HF].[更新ﾌﾗｸﾞ] = 9     THEN 1
            ELSE [S_入出荷予定伝票HF].[伝票発行区分]
       END
      ,ISNULL([S_入出荷予定伝票HF].[更新ﾌﾗｸﾞ], 0)
      ,:headerRemarks
      ,ISNULL([S_入出荷予定伝票HF].[摘要設定], 0)
      ,:userID
      ,:updateDateTime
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
  FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
  LEFT JOIN [S_入出荷予定伝票HF]
    ON [W_消費税計算_伝票単位HF].[IN_企業CD]       = [S_入出荷予定伝票HF].[企業CD]
   AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
 WHERE [W_消費税計算_伝票単位HF].[作成日時]        = :createDateTime
   AND [W_消費税計算_伝票単位HF].[AspitID]         = :aspitID
   AND [W_消費税計算_伝票単位HF].[IN_企業CD]          = :kigyoCode
   AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号]    = :denpyoNumber
   AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = :denpyoTypeKubun
PARTS;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('motoDenpyoNumber', $requestData->motoDenpyoNumber());
        $stmt->bindIntValue('bumonCode', $requestData->bumonCode());
        $stmt->bindIntValue('kamokuCode', $requestData->kamokuCode());
        $stmt->bindStrValue('nouhinDate', $requestData->nouhinDate());
        $stmt->bindStrValue('uriageDate', $requestData->uriageDate());
        $stmt->bindStrValue('kenpinKubun', $autoKenpinKubun);
        $stmt->bindIntValue('denpyoKubun', $requestData->denpyoKubun());
        $stmt->bindStrValue('paymentKubun', $requestData->paymentKubun());
        $stmt->bindStrValue('fixedDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('headerRemarks', $requestData->headerRemarks());
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::URIAGE);
        $return += $stmt->executeSql();

        //SQL構築（ｻﾌﾞHF）
        $sql = <<<SQL
INSERT INTO [S_売上伝票ｻﾌﾞHF]
       (
        [企業CD]
       ,[企業伝票番号]
       ,[配送ﾊﾟﾀｰﾝCD]
       ,[消費税率]
       ,[ﾋﾟｯｷﾝｸﾞ日]
       ,[伝票内税消費税金額]
       ,[店舗伝票内税消費税金額]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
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
SELECT [IN_企業CD]
      ,[IN_企業伝票番号]
      ,:deliveryPatternCode
      ,[OUT_消費税率]
      ,:pickingDate
      ,[OUT_伝票内税消費税金額]
      ,[OUT_店舗伝票内税消費税金額]
      ,:userID
      ,:updateDateTime
      ,[OUT_消費税率_軽減]
      ,[OUT_店舗伝票内税対象金額]
      ,[OUT_店舗伝票内税対象金額_標準税率対象]
      ,[OUT_店舗伝票内税対象金額_軽減税率対象]
      ,[OUT_店舗伝票内税消費税金額_標準税率対象]
      ,[OUT_店舗伝票内税消費税金額_軽減税率対象]
      ,[OUT_伝票内税対象金額]
      ,[OUT_伝票内税対象金額_標準税率対象]
      ,[OUT_伝票内税対象金額_軽減税率対象]
      ,[OUT_伝票内税消費税金額_標準税率対象]
      ,[OUT_伝票内税消費税金額_軽減税率対象]
      ,[OUT_伝票非課税対象金額]
      ,[OUT_店舗伝票非課税対象金額]
  FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
 WHERE [W_消費税計算_伝票単位HF].[作成日時]        = :createDateTime
   AND [W_消費税計算_伝票単位HF].[AspitID]         = :aspitID
   AND [W_消費税計算_伝票単位HF].[IN_企業CD]       = :kigyoCode
   AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = :denpyoNumber
   AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('deliveryPatternCode', $requestData->shiiresakiDeliveryPatternCode());
        $stmt->bindStrValue('pickingDate', $requestData->pickingDate());
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::URIAGE);
        $return += $stmt->executeSql();

        return $return;
    }

    /**
     * 売上伝票の更新処理
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時。
     * @noinspection SqlConstantExpression 定数の比較に対する警告の抑止
     */
    private function updateUriageDenpyo(Tjf060RequestData $requestData): int
    {
        $return = 0;
        //SQL構築（売上伝票の存在チェック）
        $sql = <<<PARTS
SELECT TOP 1
       CASE WHEN [S_売上伝票ｻﾌﾞMF].[企業CD] IS NULL
            THEN 0 ELSE 1
       END AS ｻﾌﾞMF存在ﾌﾗｸﾞ
  FROM [S_売上伝票HF] WITH(NOLOCK)
  LEFT JOIN [S_売上伝票ｻﾌﾞMF] WITH(NOLOCK)
    ON [S_売上伝票ｻﾌﾞMF].[企業CD]       = [S_売上伝票HF].[企業CD]
   AND [S_売上伝票ｻﾌﾞMF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
 WHERE [S_売上伝票HF].[企業CD]       = :kigyoCode
   AND [S_売上伝票HF].[企業伝票番号] = :denpyoNumber
PARTS;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        try {
            $existsUriageDenpyoSubMF = $stmt->selectFirstData() === '1';
        } catch (AspitNoRecordException $e) {
            //売上伝票が存在しなければ処理中断
            return $return;
        }

        if ($requestData->useDateUseKubun() !== '0' || $requestData->kowakeInputUseKubun() !== '0') {
            //使用日利用企業 または 小分け入力利用企業 の場合
            if ($existsUriageDenpyoSubMF) {
                //S_売上伝票ｻﾌﾞMFが存在すれば更新
                $sql = <<<SQL
UPDATE [S_売上伝票ｻﾌﾞMF]
   SET [S_売上伝票ｻﾌﾞMF].[実施日]   = :conductDate
      ,[S_売上伝票ｻﾌﾞMF].[ﾕｰｻﾞID]   = :userID
      ,[S_売上伝票ｻﾌﾞMF].[更新日付] = :updateDateTime
 WHERE [S_売上伝票ｻﾌﾞMF].[企業CD]       = :kigyoCode
   AND [S_売上伝票ｻﾌﾞMF].[企業伝票番号] = :denpyoNumber
SQL;
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('conductDate', $requestData->usefulDate());
                $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
                $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
                $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
                $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
                $return += $stmt->executeSql();
            } else {
                //S_売上伝票ｻﾌﾞMFが存在しなければ新規登録
                $return += $this->insertUriageDenpyoSubMF($requestData, 'update');
            }
        }
        //SQL作成（MF）
        $sql = <<<SQL
UPDATE [S_売上伝票MF]
   SET [S_売上伝票MF].[出荷数量]       = [W_消費税計算_伝票単位MF].[IN_仕入数量]
      ,[S_売上伝票MF].[売上数量]       = [W_消費税計算_伝票単位MF].[IN_仕入数量]
      ,[S_売上伝票MF].[店舗売上単価]   = [W_消費税計算_伝票単位MF].[IN_店舗単価]
      ,[S_売上伝票MF].[店舗売上金額]   = [W_消費税計算_伝票単位MF].[OUT_店舗仕入金額]
      ,[S_売上伝票MF].[売上単価]       = [W_消費税計算_伝票単位MF].[IN_単価]
      ,[S_売上伝票MF].[売上金額]       = [W_消費税計算_伝票単位MF].[OUT_仕入金額]
      ,[S_売上伝票MF].[ﾕｰｻﾞID]         = :userID
      ,[S_売上伝票MF].[更新日付]       = :updateDateTime
      ,[S_売上伝票MF].[消費税区分]     = [W_消費税計算_伝票単位MF].[IN_消費税区分]
      ,[S_売上伝票MF].[消費税率区分]   = [W_消費税計算_伝票単位MF].[IN_消費税率区分]
      ,[S_売上伝票MF].[税抜単価]       = [W_消費税計算_伝票単位MF].[OUT_税抜単価]
      ,[S_売上伝票MF].[店舗税抜単価]   = [W_消費税計算_伝票単位MF].[OUT_店舗税抜単価]
      ,[S_売上伝票MF].[単価消費税]     = [W_消費税計算_伝票単位MF].[OUT_単価消費税]
      ,[S_売上伝票MF].[店舗単価消費税] = [W_消費税計算_伝票単位MF].[OUT_店舗単価消費税]
  FROM [S_売上伝票MF]
 INNER JOIN [W_消費税計算_伝票単位MF] WITH(NOLOCK)
    ON [W_消費税計算_伝票単位MF].[作成日時]        = :createDateTime
   AND [W_消費税計算_伝票単位MF].[AspitID]         = :aspitID
   AND [W_消費税計算_伝票単位MF].[IN_企業CD]       = [S_売上伝票MF].[企業CD]
   AND [W_消費税計算_伝票単位MF].[IN_企業伝票番号] = [S_売上伝票MF].[企業伝票番号]
   AND [W_消費税計算_伝票単位MF].[IN_行番号]       = [S_売上伝票MF].[行番号]
 WHERE [S_売上伝票MF].[企業CD]                     = :kigyoCode
   AND [S_売上伝票MF].[企業伝票番号]               = :denpyoNumber
   AND [W_消費税計算_伝票単位MF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::URIAGE);
        $return += $stmt->executeSql();
        //SQL作成（HF）
        $sql = <<<SQL
UPDATE [S_売上伝票HF]
   SET [科目CD]                              = :kamokuCode
      ,[売上日]                              = :uriageDate
      ,[店舗伝票合計金額]                    = [W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額]
      ,[店舗伝票外税対象金額]                = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額]
      ,[店舗伝票外税消費税金額]              = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額]
      ,[伝票合計金額]                        = [W_消費税計算_伝票単位HF].[OUT_伝票合計金額]
      ,[伝票外税対象金額]                    = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額]
      ,[伝票外税消費税金額]                  = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額]
      ,[備考]                                = :header_remarks
      ,[ﾕｰｻﾞID]                              = :userID
      ,[更新日付]                            = :updateDateTime
      ,[旧税率ﾌﾗｸﾞ]                          = [W_消費税計算_伝票単位HF].[OUT_旧税率フラグ]
      ,[返品元年月]                          = [W_消費税計算_伝票単位HF].[IN_返品元年月]
      ,[店舗伝票外税対象金額_標準税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_標準税率対象]
      ,[店舗伝票外税対象金額_軽減税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_軽減税率対象]
      ,[店舗伝票外税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_標準税率対象]
      ,[店舗伝票外税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_軽減税率対象]
      ,[伝票外税対象金額_標準税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_標準税率対象]
      ,[伝票外税対象金額_軽減税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_軽減税率対象]
      ,[伝票外税消費税金額_標準税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_標準税率対象]
      ,[伝票外税消費税金額_軽減税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_軽減税率対象]
  FROM [S_売上伝票HF]
 INNER JOIN [W_消費税計算_伝票単位HF] WITH(NOLOCK)
    ON [W_消費税計算_伝票単位HF].[作成日時]        = :createDateTime
   AND [W_消費税計算_伝票単位HF].[AspitID]         = :aspitID
   AND [W_消費税計算_伝票単位HF].[IN_企業CD]       = [S_売上伝票HF].[企業CD]
   AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
 WHERE [S_売上伝票HF].[企業CD]                     = :kigyoCode
   AND [S_売上伝票HF].[企業伝票番号]               = :denpyoNumber
   AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kamokuCode', $requestData->kamokuCode());
        $stmt->bindStrValue('uriageDate', $requestData->uriageDate());
        $stmt->bindStrValue('header_remarks', $requestData->headerRemarks());
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::URIAGE);
        $return += $stmt->executeSql();

        //SQL作成（ｻﾌﾞHF）
        $sql = <<<SQL
UPDATE [S_売上伝票ｻﾌﾞHF]
   SET [配送ﾊﾟﾀｰﾝCD]                         = :deliveryPatternCode
      ,[消費税率]                            = [W_消費税計算_伝票単位HF].[OUT_消費税率]
      ,[ﾋﾟｯｷﾝｸﾞ日]                           = :pickingDate
      ,[伝票内税消費税金額]                  = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額]
      ,[店舗伝票内税消費税金額]              = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額]
      ,[ﾕｰｻﾞID]                              = :userID
      ,[更新日付]                            = :updateDateTime
      ,[消費税率_軽減]                       = [W_消費税計算_伝票単位HF].[OUT_消費税率_軽減]
      ,[店舗伝票内税対象金額]                = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額]
      ,[店舗伝票内税対象金額_標準税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_標準税率対象]
      ,[店舗伝票内税対象金額_軽減税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_軽減税率対象]
      ,[店舗伝票内税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_標準税率対象]
      ,[店舗伝票内税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_軽減税率対象]
      ,[伝票内税対象金額]                    = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額]
      ,[伝票内税対象金額_標準税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_標準税率対象]
      ,[伝票内税対象金額_軽減税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_軽減税率対象]
      ,[伝票内税消費税金額_標準税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_標準税率対象]
      ,[伝票内税消費税金額_軽減税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_軽減税率対象]
      ,[伝票非課税対象金額]                  = [W_消費税計算_伝票単位HF].[OUT_伝票非課税対象金額]
      ,[店舗伝票非課税対象金額]              = [W_消費税計算_伝票単位HF].[OUT_店舗伝票非課税対象金額]
  FROM [S_売上伝票ｻﾌﾞHF]
 INNER JOIN [W_消費税計算_伝票単位HF] WITH(NOLOCK)
    ON [W_消費税計算_伝票単位HF].[作成日時]        = :createDateTime
   AND [W_消費税計算_伝票単位HF].[AspitID]         = :aspitID
   AND [W_消費税計算_伝票単位HF].[IN_企業CD]       = [S_売上伝票ｻﾌﾞHF].[企業CD]
   AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = [S_売上伝票ｻﾌﾞHF].[企業伝票番号]
 WHERE [S_売上伝票ｻﾌﾞHF].[企業CD]                  = :kigyoCode
   AND [S_売上伝票ｻﾌﾞHF].[企業伝票番号]            = :denpyoNumber
   AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('deliveryPatternCode', $requestData->shiiresakiDeliveryPatternCode());
        $stmt->bindStrValue('pickingDate', $requestData->pickingDate());
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::URIAGE);
        $return += $stmt->executeSql();

        return $return;
    }

    /**
     * ソフメリ使用 かつ 差分・返品伝票の場合における売上伝票の更新処理
     *
     * @param Tjf060RequestData $requestData      画面引継値
     * @param string            $motoDenpyoNumber 元企業伝票番号
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function updateUriageDenpyoForReturnDenpyo(Tjf060RequestData $requestData, string $motoDenpyoNumber): int
    {
        //SQL構築（MF）
        $sql = <<<SQL
UPDATE [S_売上伝票MF]
   SET [摘要CD]   = 元伝票.[摘要CD]
      ,[摘要文言] = 元伝票.[摘要文言]
      ,[発注数量] = 元伝票.[発注数量]
  FROM [S_売上伝票MF]
 INNER JOIN [S_売上伝票MF] AS 元伝票
    ON 元伝票.[企業CD]       = [S_売上伝票MF].[企業CD]
   AND 元伝票.[企業伝票番号] = :motoDenpyoNumber
   AND 元伝票.[行番号]       = [S_売上伝票MF].[行番号]
 WHERE [S_売上伝票MF].[企業CD]       = :kigyoCode
   AND [S_売上伝票MF].[企業伝票番号] = :denpyoNumber
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('motoDenpyoNumber', $motoDenpyoNumber);
        $return = $stmt->executeSql();

        //SQL構築（ｻﾌﾞMF）
        $sql = <<<SQL
UPDATE [S_売上伝票ｻﾌﾞMF]
   SET [発注書兼納品書番号] = 元伝票.[発注書兼納品書番号]
      ,[責任者]             = 元伝票.[責任者]
  FROM [S_売上伝票ｻﾌﾞMF]
 INNER JOIN [S_売上伝票ｻﾌﾞMF] AS 元伝票
    ON 元伝票.[企業CD]       = [S_売上伝票ｻﾌﾞMF].[企業CD]
   AND 元伝票.[企業伝票番号] = :motoDenpyoNumber
   AND 元伝票.[行番号]       = [S_売上伝票ｻﾌﾞMF].[行番号]
 WHERE [S_売上伝票ｻﾌﾞMF].[企業CD]       = :kigyoCode
   AND [S_売上伝票ｻﾌﾞMF].[企業伝票番号] = :denpyoNumber
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('motoDenpyoNumber', $motoDenpyoNumber);
        $return += $stmt->executeSql();

        return $return;
    }

    /**
     * [S_売上伝票ｻﾌﾞMF] の登録処理
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @param string            $shoriMode   処理モード（'insert' or 'update'）
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function insertUriageDenpyoSubMF(Tjf060RequestData $requestData, string $shoriMode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [S_売上伝票ｻﾌﾞMF]
       (
        [企業CD]
       ,[企業伝票番号]
       ,[行番号]
       ,[発注書兼納品書番号]
       ,[実施日]
       ,[食種名]
       ,[提供時間CD]
       ,[料理名]
       ,[発注者]
       ,[責任者]
       ,[小分け行番号]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
       )
VALUES
(:kigyoCode, :denpyoNumber, :rowNumber, 0, :conductDate, :foodTypeName, :provideTime, :cookingName, '', '', 1, :userID, :updateDateTime)
SQL;
        //ｿﾌﾒﾘ項目を登録するかの判定
        $isSoftMeritUseful = ($shoriMode === 'insert' && $requestData->softMeritUseFlag() !== '0');

        //SQLのVALUE部は置き換えを行う
        $parameterInfoList = new ParameterInfoList();
        $sqlValueList = [];
        foreach ($requestData->meisaiDataList() as $index => $meisaiData) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $sqlValueList[] = "(:kigyoCode_{$suffix}, :denpyoNumber_{$suffix}, :rowNumber_{$suffix}, 0, :conductDate_{$suffix}, :foodTypeName_{$suffix}, :provideTime_{$suffix}, :cookingName_{$suffix}, '', '', 1, :userID_{$suffix}, :updateDateTime_{$suffix})";

            $parameterInfoList->addIntValue('kigyoCode_' . $suffix, $requestData->kigyoCode());
            $parameterInfoList->addIntValue('denpyoNumber_' . $suffix, $requestData->denpyoNumber());
            $parameterInfoList->addIntValue('rowNumber_' . $suffix, $index);
            if ($isSoftMeritUseful) {
                $parameterInfoList->addStrValue('conductDate_' . $suffix, $meisaiData['conductDate']);
                $parameterInfoList->addStrValue('foodTypeName_' . $suffix, $meisaiData['foodTypeName']);
                $parameterInfoList->addIntValue('provideTime_' . $suffix, $meisaiData['provideTime']);
                $parameterInfoList->addStrValue('cookingName_' . $suffix, $meisaiData['cookingName']);
            } else {
                $parameterInfoList->addStrValue('conductDate_' . $suffix, $requestData->usefulDate());
                $parameterInfoList->addStrValue('foodTypeName_' . $suffix, '');
                $parameterInfoList->addIntValue('provideTime_' . $suffix, '0');
                $parameterInfoList->addStrValue('cookingName_' . $suffix, '');
            }
            $parameterInfoList->addStrValue('userID_' . $suffix, $this->getAspitSession()->logonUserId());
            $parameterInfoList->addStrValue('updateDateTime_' . $suffix, $requestData->nowDateTime());
        }
        $sql = str_replace("(:kigyoCode, :denpyoNumber, :rowNumber, 0, :conductDate, :foodTypeName, :provideTime, :cookingName, '', '', 1, :userID, :updateDateTime)", implode(',', $sqlValueList), $sql);

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $return = $stmt->executeSql();

        if ($requestData->isModify() && $requestData->fromTjf040()) {
            //SQL構築（入出荷予定伝票からの値引継）
            $sql = <<<SQL
UPDATE [S_売上伝票ｻﾌﾞMF]
   SET [発注書兼納品書番号] = [S_入出荷予定伝票ｻﾌﾞMF].[発注書兼納品書番号]
      ,[発注者]             = [S_入出荷予定伝票ｻﾌﾞMF].[発注者]
      ,[責任者]             = [S_入出荷予定伝票ｻﾌﾞMF].[責任者]
      ,[小分け行番号]       = [S_入出荷予定伝票ｻﾌﾞMF].[小分け行番号]
  FROM [S_売上伝票ｻﾌﾞMF]
 INNER JOIN [S_入出荷予定伝票ｻﾌﾞMF]
    ON [S_入出荷予定伝票ｻﾌﾞMF].[企業CD]       = [S_売上伝票ｻﾌﾞMF].[企業CD]
   AND [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号] = [S_売上伝票ｻﾌﾞMF].[企業伝票番号]
   AND [S_入出荷予定伝票ｻﾌﾞMF].[行番号]       = [S_売上伝票ｻﾌﾞMF].[行番号]
 WHERE [S_売上伝票ｻﾌﾞMF].[企業CD]       = :kigyoCode
   AND [S_売上伝票ｻﾌﾞMF].[企業伝票番号] = :denpyoNumber
SQL;
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
            $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
            $return += $stmt->executeSql();
        }
        return $return;
    }

    /**
     * 入出荷予定伝票の登録処理
     *
     * @param Tjf060RequestData $requestData     画面引継値
     * @param string            $autoKenpinKubun 自動検品区分
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function insertNyushukkaYoteiDenpyo(Tjf060RequestData $requestData, string $autoKenpinKubun): int
    {
        $return = 0;
        //SQL構築（MF）
        $sql = <<<SQL
INSERT INTO [S_入出荷予定伝票MF]
       (
        [企業CD]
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
       ,[ﾕｰｻﾞID]
       ,[更新日付]
       ,[消費税区分]
       ,[消費税率区分]
       ,[税抜単価]
       ,[店舗税抜単価]
       ,[単価消費税]
       ,[店舗単価消費税]
       ,[明細出荷確定ﾌﾗｸﾞ]
       )
SELECT [IN_企業CD]
      ,[IN_企業伝票番号]
      ,[IN_行番号]
      ,[IN_企業食材CD]
      ,[IN_業者食材CD]
      ,0
      ,[IN_仕入数量]
      ,[IN_仕入数量]
      ,[IN_店舗単価]
      ,[OUT_店舗仕入金額]
      ,[IN_単価]
      ,[OUT_仕入金額]
      ,0
      ,''
      ,:userID
      ,:updateDateTime
      ,[IN_消費税区分]
      ,[IN_消費税率区分]
      ,[OUT_税抜単価]
      ,[OUT_店舗税抜単価]
      ,[OUT_単価消費税]
      ,[OUT_店舗単価消費税]
      ,1
  FROM [W_消費税計算_伝票単位MF] WITH(NOLOCK)
 WHERE [作成日時]        = :createDateTime
   AND [AspitID]         = :aspitID
   AND [IN_企業CD]       = :kigyoCode
   AND [IN_企業伝票番号] = :denpyoNumber
   AND [IN_伝票種類区分] = :denpyoTypeKubun
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::NYUSHUKKA);
        $return += $stmt->executeSql();

        if ($requestData->softMeritUseFlag() !== '0' ||
            $requestData->useDateUseKubun() !== '0' ||
            $requestData->kowakeInputUseKubun() !== '0') {
            //ソフメリ対象企業 または 使用日利用企業 または 小分け入力利用企業 の場合、ｻﾌﾞMFの登録
            $return += $this->insertNyushukkaYoteiDenpyoSubMF($requestData, 'insert');
        }
        //SQL構築（HF）
        $sql = <<<SQL
INSERT INTO [S_入出荷予定伝票HF]
       (
        [企業CD]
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
       ,[出荷確定ﾌﾗｸﾞ]
       ,[出荷修正ﾌﾗｸﾞ]
       ,[明細件数]
       ,[検品ﾌﾗｸﾞ]
       ,[店舗伝票合計金額]
       ,[店舗伝票外税対象金額]
       ,[店舗伝票外税消費税金額]
       ,[伝票合計金額]
       ,[伝票外税対象金額]
       ,[伝票外税消費税金額]
       ,[検品日時]
       ,[伝票発行区分]
       ,[更新ﾌﾗｸﾞ]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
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
       )
SELECT [IN_企業CD]
      ,[IN_企業伝票番号]
      ,:motoDenpyoNumber
      ,0
      ,[IN_店舗CD]
      ,:bumonCode
      ,[IN_仕入先CD]
      ,[IN_仕入先営業所CD]
      ,:kamokuCode
      ,''
      ,:shiireDate
      ,:seisanShiireDate
      ,:kenpinKubun
      ,:denpyoKubun
      ,:paymentKubun
      ,1
      ,1
      ,:meisaiCount
      ,0
      ,[OUT_店舗伝票合計金額]
      ,[OUT_店舗伝票外税対象金額]
      ,[OUT_店舗伝票外税消費税金額]
      ,[OUT_伝票合計金額]
      ,[OUT_伝票外税対象金額]
      ,[OUT_伝票外税消費税金額]
      ,''
      ,0
      ,0
      ,:userID
      ,:updateDateTime
      ,[IN_返品元年月]
      ,[OUT_旧税率フラグ]
      ,[OUT_店舗伝票外税対象金額_標準税率対象]
      ,[OUT_店舗伝票外税対象金額_軽減税率対象]
      ,[OUT_店舗伝票外税消費税金額_標準税率対象]
      ,[OUT_店舗伝票外税消費税金額_軽減税率対象]
      ,[OUT_伝票外税対象金額_標準税率対象]
      ,[OUT_伝票外税対象金額_軽減税率対象]
      ,[OUT_伝票外税消費税金額_標準税率対象]
      ,[OUT_伝票外税消費税金額_軽減税率対象]
  FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
 WHERE [W_消費税計算_伝票単位HF].[作成日時]        = :createDateTime
   AND [W_消費税計算_伝票単位HF].[AspitID]         = :aspitID
   AND [W_消費税計算_伝票単位HF].[IN_企業CD]       = :kigyoCode
   AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = :denpyoNumber
   AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('motoDenpyoNumber', $requestData->motoDenpyoNumber());
        $stmt->bindIntValue('bumonCode', $requestData->bumonCode());
        $stmt->bindIntValue('kamokuCode', $requestData->kamokuCode());
        $stmt->bindStrValue('shiireDate', $requestData->nouhinDate());
        $stmt->bindStrValue('seisanShiireDate', $requestData->uriageDate());
        $stmt->bindStrValue('kenpinKubun', $autoKenpinKubun);
        $stmt->bindIntValue('denpyoKubun', $requestData->denpyoKubun());
        $stmt->bindStrValue('paymentKubun', $requestData->paymentKubun());
        $stmt->bindIntValue('meisaiCount', count($requestData->meisaiDataList()));
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::NYUSHUKKA);
        $return += $stmt->executeSql();

        //SQL構築（ｻﾌﾞHF）
        $sql = <<<SQL
INSERT INTO [S_入出荷予定伝票ｻﾌﾞHF]
       (
        [企業CD]
       ,[企業伝票番号]
       ,[配送ﾊﾟﾀｰﾝCD]
       ,[消費税率]
       ,[ﾋﾟｯｷﾝｸﾞ日]
       ,[伝票内税消費税金額]
       ,[店舗伝票内税消費税金額]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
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
SELECT [IN_企業CD]
      ,[IN_企業伝票番号]
      ,:deliveryPatternCode
      ,[OUT_消費税率]
      ,:pickingDate
      ,[OUT_伝票内税消費税金額]
      ,[OUT_店舗伝票内税消費税金額]
      ,:userID
      ,:updateDateTime
      ,[OUT_消費税率_軽減]
      ,[OUT_店舗伝票内税対象金額]
      ,[OUT_店舗伝票内税対象金額_標準税率対象]
      ,[OUT_店舗伝票内税対象金額_軽減税率対象]
      ,[OUT_店舗伝票内税消費税金額_標準税率対象]
      ,[OUT_店舗伝票内税消費税金額_軽減税率対象]
      ,[OUT_伝票内税対象金額]
      ,[OUT_伝票内税対象金額_標準税率対象]
      ,[OUT_伝票内税対象金額_軽減税率対象]
      ,[OUT_伝票内税消費税金額_標準税率対象]
      ,[OUT_伝票内税消費税金額_軽減税率対象]
      ,[OUT_伝票非課税対象金額]
      ,[OUT_店舗伝票非課税対象金額]
  FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
 WHERE [W_消費税計算_伝票単位HF].[作成日時]        = :createDateTime
   AND [W_消費税計算_伝票単位HF].[AspitID]         = :aspitID
   AND [W_消費税計算_伝票単位HF].[IN_企業CD]       = :kigyoCode
   AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = :denpyoNumber
   AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('deliveryPatternCode', $requestData->shiiresakiDeliveryPatternCode());
        $stmt->bindStrValue('pickingDate', $requestData->pickingDate());
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::NYUSHUKKA);
        $return += $stmt->executeSql();

        return $return;
    }

    /**
     * 入出荷予定伝票の更新処理
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時。
     * @noinspection SqlConstantExpression 定数の警告に対する抑止
     */
    private function updateNyushukkaYoteiDenpyo(Tjf060RequestData $requestData): int
    {
        $return = 0;
        //SQL構築（入出荷予定伝票の存在チェック）
        $sql = <<<PARTS
SELECT TOP 1
       CASE WHEN [S_入出荷予定伝票ｻﾌﾞMF].[企業CD] IS NULL
            THEN 0 ELSE 1
       END AS ｻﾌﾞMF存在ﾌﾗｸﾞ
  FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
  LEFT JOIN [S_入出荷予定伝票ｻﾌﾞMF] WITH(NOLOCK)
    ON [S_入出荷予定伝票ｻﾌﾞMF].[企業CD]       = [S_入出荷予定伝票HF].[企業CD]
   AND [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
 WHERE [S_入出荷予定伝票HF].[企業CD]       = :kigyoCode
   AND [S_入出荷予定伝票HF].[企業伝票番号] = :denpyoNumber
PARTS;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        try {
            $existsUriageDenpyoSubMF = $stmt->selectFirstData() === '1';
        } catch (AspitNoRecordException $e) {
            //入出荷予定伝票が存在しなければ処理中断
            return $return;
        }

        if ($requestData->useDateUseKubun() !== '0' || $requestData->kowakeInputUseKubun() !== '0') {
            //使用日利用企業 または 小分け入力利用企業 の場合
            if ($existsUriageDenpyoSubMF) {
                //S_入出荷予定伝票ｻﾌﾞMFが存在すれば更新
                $sql = <<<SQL
UPDATE [S_入出荷予定伝票ｻﾌﾞMF]
   SET [S_入出荷予定伝票ｻﾌﾞMF].[実施日]   = :conductDate
      ,[S_入出荷予定伝票ｻﾌﾞMF].[ﾕｰｻﾞID]   = :userID
      ,[S_入出荷予定伝票ｻﾌﾞMF].[更新日付] = :updateDateTime
 WHERE [S_入出荷予定伝票ｻﾌﾞMF].[企業CD]       = :kigyoCode
   AND [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号] = :denpyoNumber
SQL;
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('conductDate', $requestData->usefulDate());
                $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
                $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
                $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
                $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
                $return += $stmt->executeSql();
            } else {
                //S_入出荷予定伝票ｻﾌﾞMFが存在しなければ新規登録
                $return += $this->insertNyushukkaYoteiDenpyoSubMF($requestData, 'update');
            }
        }
        //SQL作成（MF）
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票MF]
   SET [S_入出荷予定伝票MF].[出荷数量]         = [W_消費税計算_伝票単位MF].[IN_仕入数量]
      ,[S_入出荷予定伝票MF].[仕入数量]         = [W_消費税計算_伝票単位MF].[IN_仕入数量]
      ,[S_入出荷予定伝票MF].[店舗仕入単価]     = [W_消費税計算_伝票単位MF].[IN_店舗単価]
      ,[S_入出荷予定伝票MF].[店舗仕入金額]     = [W_消費税計算_伝票単位MF].[OUT_店舗仕入金額]
      ,[S_入出荷予定伝票MF].[仕入単価]         = [W_消費税計算_伝票単位MF].[IN_単価]
      ,[S_入出荷予定伝票MF].[仕入金額]         = [W_消費税計算_伝票単位MF].[OUT_仕入金額]
      ,[S_入出荷予定伝票MF].[ﾕｰｻﾞID]           = :userID
      ,[S_入出荷予定伝票MF].[更新日付]         = :updateDateTime
      ,[S_入出荷予定伝票MF].[消費税区分]       = [W_消費税計算_伝票単位MF].[IN_消費税区分]
      ,[S_入出荷予定伝票MF].[消費税率区分]     = [W_消費税計算_伝票単位MF].[IN_消費税率区分]
      ,[S_入出荷予定伝票MF].[税抜単価]         = [W_消費税計算_伝票単位MF].[OUT_税抜単価]
      ,[S_入出荷予定伝票MF].[店舗税抜単価]     = [W_消費税計算_伝票単位MF].[OUT_店舗税抜単価]
      ,[S_入出荷予定伝票MF].[単価消費税]       = [W_消費税計算_伝票単位MF].[OUT_単価消費税]
      ,[S_入出荷予定伝票MF].[店舗単価消費税]   = [W_消費税計算_伝票単位MF].[OUT_店舗単価消費税]
      ,[S_入出荷予定伝票MF].[明細出荷確定ﾌﾗｸﾞ] = 1
  FROM [S_入出荷予定伝票MF]
 INNER JOIN [W_消費税計算_伝票単位MF] WITH(NOLOCK)
    ON [W_消費税計算_伝票単位MF].[作成日時]        = :createDateTime
   AND [W_消費税計算_伝票単位MF].[AspitID]         = :aspitID
   AND [W_消費税計算_伝票単位MF].[IN_企業CD]       = [S_入出荷予定伝票MF].[企業CD]
   AND [W_消費税計算_伝票単位MF].[IN_企業伝票番号] = [S_入出荷予定伝票MF].[企業伝票番号]
   AND [W_消費税計算_伝票単位MF].[IN_行番号]       = [S_入出荷予定伝票MF].[行番号]
 WHERE [S_入出荷予定伝票MF].[企業CD]               = :kigyoCode
   AND [S_入出荷予定伝票MF].[企業伝票番号]         = :denpyoNumber
   AND [W_消費税計算_伝票単位MF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::NYUSHUKKA);
        $return += $stmt->executeSql();
        //SQL作成（HF）
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票HF]
   SET [科目CD]                              = :kamokuCode
      ,[精算仕入日]                          = :uriageDate
      ,[出荷確定ﾌﾗｸﾞ]                        = 1
      ,[出荷修正ﾌﾗｸﾞ]                        = 1
      ,[店舗伝票合計金額]                    = [W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額]
      ,[店舗伝票外税対象金額]                = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額]
      ,[店舗伝票外税消費税金額]              = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額]
      ,[伝票合計金額]                        = [W_消費税計算_伝票単位HF].[OUT_伝票合計金額]
      ,[伝票外税対象金額]                    = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額]
      ,[伝票外税消費税金額]                  = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額]
      ,[ﾕｰｻﾞID]                              = :userID
      ,[更新日付]                            = :updateDateTime
      ,[旧税率ﾌﾗｸﾞ]                          = [W_消費税計算_伝票単位HF].[OUT_旧税率フラグ]
      ,[返品元年月]                          = [W_消費税計算_伝票単位HF].[IN_返品元年月]
      ,[店舗伝票外税対象金額_標準税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_標準税率対象]
      ,[店舗伝票外税対象金額_軽減税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_軽減税率対象]
      ,[店舗伝票外税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_標準税率対象]
      ,[店舗伝票外税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_軽減税率対象]
      ,[伝票外税対象金額_標準税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_標準税率対象]
      ,[伝票外税対象金額_軽減税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_軽減税率対象]
      ,[伝票外税消費税金額_標準税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_標準税率対象]
      ,[伝票外税消費税金額_軽減税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_軽減税率対象]
  FROM [S_入出荷予定伝票HF]
 INNER JOIN [W_消費税計算_伝票単位HF] WITH(NOLOCK)
    ON [W_消費税計算_伝票単位HF].[作成日時]        = :createDateTime
   AND [W_消費税計算_伝票単位HF].[AspitID]         = :aspitID
   AND [W_消費税計算_伝票単位HF].[IN_企業CD]       = [S_入出荷予定伝票HF].[企業CD]
   AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
 WHERE [S_入出荷予定伝票HF].[企業CD]               = :kigyoCode
   AND [S_入出荷予定伝票HF].[企業伝票番号]         = :denpyoNumber
   AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kamokuCode', $requestData->kamokuCode());
        $stmt->bindStrValue('uriageDate', $requestData->uriageDate());
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::NYUSHUKKA);
        $return += $stmt->executeSql();

        //SQL作成（ｻﾌﾞHF）
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票ｻﾌﾞHF]
   SET [配送ﾊﾟﾀｰﾝCD]                         = :deliveryPatternCode
      ,[消費税率]                            = [W_消費税計算_伝票単位HF].[OUT_消費税率]
      ,[ﾋﾟｯｷﾝｸﾞ日]                           = :pickingDate
      ,[伝票内税消費税金額]                  = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額]
      ,[店舗伝票内税消費税金額]              = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額]
      ,[ﾕｰｻﾞID]                              = :userID
      ,[更新日付]                            = :updateDateTime
      ,[消費税率_軽減]                       = [W_消費税計算_伝票単位HF].[OUT_消費税率_軽減]
      ,[店舗伝票内税対象金額]                = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額]
      ,[店舗伝票内税対象金額_標準税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_標準税率対象]
      ,[店舗伝票内税対象金額_軽減税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_軽減税率対象]
      ,[店舗伝票内税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_標準税率対象]
      ,[店舗伝票内税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_軽減税率対象]
      ,[伝票内税対象金額]                    = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額]
      ,[伝票内税対象金額_標準税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_標準税率対象]
      ,[伝票内税対象金額_軽減税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_軽減税率対象]
      ,[伝票内税消費税金額_標準税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_標準税率対象]
      ,[伝票内税消費税金額_軽減税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_軽減税率対象]
      ,[伝票非課税対象金額]                  = [W_消費税計算_伝票単位HF].[OUT_伝票非課税対象金額]
      ,[店舗伝票非課税対象金額]              = [W_消費税計算_伝票単位HF].[OUT_店舗伝票非課税対象金額]
  FROM [S_入出荷予定伝票ｻﾌﾞHF]
 INNER JOIN [W_消費税計算_伝票単位HF] WITH(NOLOCK)
    ON [W_消費税計算_伝票単位HF].[作成日時]        = :createDateTime
   AND [W_消費税計算_伝票単位HF].[AspitID]         = :aspitID
   AND [W_消費税計算_伝票単位HF].[IN_企業CD]       = [S_入出荷予定伝票ｻﾌﾞHF].[企業CD]
   AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号]
 WHERE [S_入出荷予定伝票ｻﾌﾞHF].[企業CD]            = :kigyoCode
   AND [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号]      = :denpyoNumber
   AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('deliveryPatternCode', $requestData->shiiresakiDeliveryPatternCode());
        $stmt->bindStrValue('pickingDate', $requestData->pickingDate());
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::NYUSHUKKA);
        $return += $stmt->executeSql();

        return $return;
    }

    /**
     * [S_入出荷予定伝票ｻﾌﾞMF] の登録処理
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @param string            $shoriMode   処理モード（'insert' ot 'update'）
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function insertNyushukkaYoteiDenpyoSubMF(Tjf060RequestData $requestData, string $shoriMode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [S_入出荷予定伝票ｻﾌﾞMF]
       (
        [企業CD]
       ,[企業伝票番号]
       ,[行番号]
       ,[実施日]
       ,[食種名]
       ,[提供時間CD]
       ,[料理名]
       ,[小分け行番号]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
       )
VALUES
(:kigyoCode, :denpyoNumber, :rowNumber, :conductDate, :foodTypeName, :provideTime, :cookingName, 1, :userID, :updateDateTime)
SQL;
        //ｿﾌﾒﾘ項目を登録するかの判定
        $isSoftMeritUseful = ($shoriMode === 'insert' && $requestData->softMeritUseFlag() !== '0');

        //SQLのVALUE部は置き換えを行う
        $parameterInfoList = new ParameterInfoList();
        $sqlValueList = [];
        foreach ($requestData->meisaiDataList() as $index => $meisaiData) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $sqlValueList[] = "(:kigyoCode_{$suffix}, :denpyoNumber_{$suffix}, :rowNumber_{$suffix}, :conductDate_{$suffix}, :foodTypeName_{$suffix}, :provideTime_{$suffix}, :cookingName_{$suffix}, 1, :userID_{$suffix}, :updateDateTime_{$suffix})";

            $parameterInfoList->addIntValue('kigyoCode_' . $suffix, $requestData->kigyoCode());
            $parameterInfoList->addIntValue('denpyoNumber_' . $suffix, $requestData->denpyoNumber());
            $parameterInfoList->addIntValue('rowNumber_' . $suffix, $index);
            if ($isSoftMeritUseful) {
                $parameterInfoList->addStrValue('conductDate_' . $suffix, $meisaiData['conductDate']);
                $parameterInfoList->addStrValue('foodTypeName_' . $suffix, $meisaiData['foodTypeName']);
                $parameterInfoList->addIntValue('provideTime_' . $suffix, $meisaiData['provideTime']);
                $parameterInfoList->addStrValue('cookingName_' . $suffix, $meisaiData['cookingName']);
            } else {
                $parameterInfoList->addStrValue('conductDate_' . $suffix, $requestData->usefulDate());
                $parameterInfoList->addStrValue('foodTypeName_' . $suffix, '');
                $parameterInfoList->addIntValue('provideTime_' . $suffix, '0');
                $parameterInfoList->addStrValue('cookingName_' . $suffix, '');
            }
            $parameterInfoList->addStrValue('userID_' . $suffix, $this->getAspitSession()->logonUserId());
            $parameterInfoList->addStrValue('updateDateTime_' . $suffix, $requestData->nowDateTime());
        }
        $sql = str_replace("(:kigyoCode, :denpyoNumber, :rowNumber, :conductDate, :foodTypeName, :provideTime, :cookingName, 1, :userID, :updateDateTime)", implode(',', $sqlValueList), $sql);

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * [S_ﾄｰﾎｰ発注伝票付加情報HF]への登録/更新処理
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function mergeTohoAdditionalInformation(Tjf060RequestData $requestData): int
    {
        $DIRECT_SHIIRESAKI = DenpyoShubetsu::DIRECT_SHIIRESAKI;
        $sql = <<<SQL
MERGE INTO [S_ﾄｰﾎｰ発注伝票付加情報HF] USING
(SELECT
 :kigyoCode AS [企業CD]
,:denpyoNumber AS [企業伝票番号]
,:denpyoType AS [伝票種別]
,:directDeliveryName AS [直送先名称]
,:choaiSakiCode AS [帳合仕入先CD]
,:userId AS [ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
) AS TMP
  ON [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD] = TMP.[企業CD]
 AND [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号] = TMP.[企業伝票番号]
 WHEN MATCHED THEN
 UPDATE SET
 [直送先名称] = CASE WHEN [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票種別] = {$DIRECT_SHIIRESAKI} THEN TMP.[直送先名称] ELSE [S_ﾄｰﾎｰ発注伝票付加情報HF].[直送先名称] END
,[ﾕｰｻﾞID] = TMP.[ﾕｰｻﾞID]
,[更新日付] = TMP.[更新日付]
 WHEN NOT MATCHED THEN
 INSERT
([企業CD]
,[企業伝票番号]
,[伝票種別]
,[直送先名称]
,[帳合仕入先CD]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 TMP.[企業CD]
,TMP.[企業伝票番号]
,TMP.[伝票種別]
,TMP.[直送先名称]
,TMP.[帳合仕入先CD]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
);
SQL;
        if ($requestData->denpyoType() !== DenpyoShubetsu::DIRECT_SHIIRESAKI) {
            $sql = str_replace(':directDeliveryName', 'NULL', $sql);
        }
        if (!$requestData->choaiSakiCode()) {
            $sql = str_replace(':choaiSakiCode', 'NULL', $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindIntValue('denpyoType', $requestData->denpyoType());
        if ($requestData->denpyoType() == DenpyoShubetsu::DIRECT_SHIIRESAKI) {
            $stmt->bindStrValue('directDeliveryName', $requestData->directDelivery());
        }
        if ($requestData->choaiSakiCode()) {
            $stmt->bindIntValue('choaiSakiCode', $requestData->choaiSakiCode());
        }
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
        return $stmt->executeSql();
    }

    /**
     * 売上伝票、入出荷予定伝票、仕入伝票の[仕入先営業所CD]更新処理。
     *
     * @param string $kigyoCode    企業CD
     * @param string $denpyoNumber 企業伝票番号
     * @param string $eigyoshoCode 営業所CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateDenpyoEigyoshoCode(string $kigyoCode, string $denpyoNumber, string $eigyoshoCode)
    {
        $sqlList = [
            'UPDATE [S_売上伝票HF] SET [仕入先営業所CD] = :eigyoshoCode WHERE [企業CD] = :kigyoCode AND [企業伝票番号] = :denpyoNumber',
            'UPDATE [S_入出荷予定伝票HF] SET [仕入先営業所CD] = :eigyoshoCode WHERE [企業CD] = :kigyoCode AND [企業伝票番号] = :denpyoNumber',
            'UPDATE [S_仕入伝票HF] SET [仕入先営業所CD] = :eigyoshoCode WHERE [企業CD] = :kigyoCode AND [企業伝票番号] = :denpyoNumber',
        ];
        foreach ($sqlList as $sql) {
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
            $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
            $stmt->executeSql();
        }
    }

    /**
     * 明細備考のマージ処理
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function mergeMeisaiRemarks(Tjf060RequestData $requestData): int
    {
        $sql = <<<SQL
MERGE INTO [S_伝票明細備考]
USING (SELECT :kigyoCode AS 企業CD
             ,:denpyoNumber AS 企業伝票番号
             ,:rowNumber AS 行番号
             ,:meisaiRemarks AS 明細備考
             ,:userId AS ﾕｰｻﾞID
             ,:updateDateTime AS 更新日付
      ) AS WORK
    ON [S_伝票明細備考].[企業CD] = WORK.[企業CD]
   AND [S_伝票明細備考].[企業伝票番号] = WORK.[企業伝票番号]
   AND [S_伝票明細備考].[行番号] = WORK.[行番号]
  WHEN MATCHED AND WORK.[明細備考] <> [S_伝票明細備考].[明細備考] THEN
       UPDATE SET
              [明細備考] = WORK.[明細備考]
             ,[ﾕｰｻﾞID]   = WORK.[ﾕｰｻﾞID]
             ,[更新日付] = WORK.[更新日付]
  WHEN NOT MATCHED AND WORK.[明細備考] <> '' THEN
       INSERT (
               [企業CD]
              ,[企業伝票番号]
              ,[行番号]
              ,[明細備考]
              ,[ﾕｰｻﾞID]
              ,[更新日付]
              )
       VALUES (
               WORK.[企業CD]
              ,WORK.[企業伝票番号]
              ,WORK.[行番号]
              ,WORK.[明細備考]
              ,WORK.[ﾕｰｻﾞID]
              ,WORK.[更新日付]
              );
SQL;

        $return = 0;
        foreach ($requestData->meisaiDataList() as $rowNumber => $meisaiData) {
            //SQL実行
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('meisaiRemarks', $meisaiData['meisaiRemarks']);
            $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
            $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
            $stmt->bindIntValue('rowNumber', $rowNumber);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $requestData->nowDateTime());
            $return += $stmt->executeSql();
        }
        return $return;
    }

    /**
     * [WG_卸在庫引当食材] の登録処理
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function insertWGZaikoPicking(Tjf060RequestData $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WG_卸在庫引当食材]
       (
        [SESSIONID]
       ,[作成日時]
       ,[仕入先CD]
       ,[業者食材CD]
       ,[賞味期限]
       ,[ロット番号]
       ,[営業所CD]
       ,[企業CD]
       ,[店舗CD]
       ,[データ種別]
       ,[データ区分]
       ,[数量]
       ,[企業伝票番号]
       ,[行番号]
       ,[年月日]
       ,[在庫管理区分1]
       ,[在庫管理区分2]
       ,[在庫管理単位]
       ,[出荷可能期限]
       ,[ﾕｰｻﾞID]
       )
SELECT :aspitID
      ,:createDateTime
      ,[S_入出荷予定伝票HF].[仕入先CD]
      ,[S_入出荷予定伝票MF].[業者食材CD]
      ,''
      ,''
      ,[S_入出荷予定伝票HF].[仕入先営業所CD]
      ,[S_入出荷予定伝票HF].[企業CD]
      ,[S_入出荷予定伝票HF].[店舗CD]
      ,CASE WHEN [S_入出荷予定伝票HF].[伝票区分] = 0
            THEN 'S'
            ELSE 'N'
       END
      ,CASE WHEN [S_入出荷予定伝票HF].[伝票区分] = 0
            THEN '0'
            ELSE '2'
       END
      ,CASE WHEN [M_食材在庫情報_卸].[在庫管理単位] = 0
            THEN [S_入出荷予定伝票MF].[出荷数量] / [M_業者企業食材].[発注入数]
            ELSE [S_入出荷予定伝票MF].[出荷数量]
       END
      ,[S_入出荷予定伝票HF].[企業伝票番号]
      ,[S_入出荷予定伝票MF].[行番号]
      ,[S_入出荷予定伝票HF].[仕入日]
      ,[M_食材在庫情報_卸].[在庫管理区分1]
      ,[M_食材在庫情報_卸].[在庫管理区分2]
      ,[M_食材在庫情報_卸].[在庫管理単位]
      ,[M_食材在庫情報_卸].[出荷可能期限]
      ,:userID
  FROM [S_入出荷予定伝票HF]
 INNER JOIN [S_入出荷予定伝票MF]
    ON [S_入出荷予定伝票MF].[企業CD]       = [S_入出荷予定伝票HF].[企業CD]
   AND [S_入出荷予定伝票MF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
 INNER JOIN [M_食材在庫情報_卸]
    ON [M_食材在庫情報_卸].[業者CD]     = [S_入出荷予定伝票HF].[仕入先CD]
   AND [M_食材在庫情報_卸].[企業CD]     = [S_入出荷予定伝票HF].[企業CD]
   AND [M_食材在庫情報_卸].[業者食材CD] = [S_入出荷予定伝票MF].[業者食材CD]
  LEFT JOIN [M_業者企業食材]
    ON [M_業者企業食材].[業者CD]     = [S_入出荷予定伝票HF].[仕入先CD]
   AND [M_業者企業食材].[企業CD]     = [S_入出荷予定伝票HF].[企業CD]
   AND [M_業者企業食材].[業者食材CD] = [S_入出荷予定伝票MF].[業者食材CD]
 WHERE [S_入出荷予定伝票HF].[企業CD] = :kigyoCode
   AND [S_入出荷予定伝票HF].[企業伝票番号] = :denpyoNumber
   AND ISNULL([M_食材在庫情報_卸].[業者食材CD], '') <> ''
   AND [M_食材在庫情報_卸].[在庫管理区分1] <> 0
   AND [M_食材在庫情報_卸].[在庫管理期間開始日] <= :nouhinDate_01
   AND [M_食材在庫情報_卸].[在庫管理期間終了日] >= :nouhinDate_02
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('createDateTime', $requestData->nowDateTime());
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $stmt->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        $stmt->bindStrValue('nouhinDate_01', $requestData->nouhinDate());
        $stmt->bindStrValue('nouhinDate_02', $requestData->nouhinDate());
        return $stmt->executeSql();
    }

    /**
     * ストアド [PG_在庫引当] の実行処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePGZaikoPicking(string $createDateTime)
    {
        //[PG_在庫引当] 作成日時, AspitID
        $sql = 'EXECUTE [dbo].[PG_在庫引当] :SessionID, :CreateDate';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('SessionID', $this->getAspitID());
        $stmt->bindStrValue('CreateDate', $createDateTime);
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PG_在庫引当');
    }

    /**
     * ストアド [PW_違算チェック_複数伝票] の実行処理
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePWIsanCheckMultipleDenpyo(string $createDateTime)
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
     * 更新（登録）した伝票の旧税率ﾌﾗｸﾞが 1 かつ 売上日が軽減税率開始日以降であるかどうか
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @return bool 旧税率ﾌﾗｸﾞ = 1 かつ 売上日 >= 軽減税率開始日 のとき true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectOldTaxRateDenpyo(Tjf060RequestData $requestData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [S_売上伝票HF] WITH(NOLOCK)
 INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
    ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 WHERE [S_売上伝票HF].[企業CD]       = :kigyoCode
   AND [S_売上伝票HF].[企業伝票番号] = :denpyoNumber
   AND [S_売上伝票HF].[旧税率ﾌﾗｸﾞ]   = 1
   AND [S_売上伝票HF].[売上日]      >= [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
SQL;
        //SQL実行
        $prepare = $this->prepare($sql);
        $prepare->bindIntValue('kigyoCode', $requestData->kigyoCode());
        $prepare->bindIntValue('denpyoNumber', $requestData->denpyoNumber());
        return $prepare->selectExistData();
    }

    /**
     * ストアド [PJ_売上伝票更新] の実行処理
     *
     * @param Tjf060RequestData $requestData 画面引継値
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePJUriageDenpyoUpdate(Tjf060RequestData $requestData)
    {
        //[PJ_売上伝票更新] 企業CD, 企業伝票番号
        $sql = 'EXECUTE [dbo].[PJ_売上伝票更新] :kigyoCD, :kigyoDenpyoNo';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCD', $requestData->kigyoCode());
        $stmt->bindIntValue('kigyoDenpyoNo', $requestData->denpyoNumber());
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PJ_売上伝票更新');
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
 FROM [M_仕入先]
 WHERE [仕入先CD] = :shiiresakiCode

SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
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
 FROM [J_電子帳簿データHF_納品明細書_仕入先]
 WHERE [企業CD] = :kigyoCode
   AND [企業伝票番号] = :denpyoNumber

SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('denpyoNumber', $requestData['denpyoNumber']);
        return $stmt->selectExistData();
    }

    /**
     * [SVJ_納品明細書_通常伝票]（[SVJ_納品明細書k_通常伝票]） の登録処理
     * S_売上伝票から取得（[SVJ_納品明細書_通常伝票]）
     * J_電子帳簿データ_納品明細書_仕入先から取得（[SVJ_納品明細書k_通常伝票]）
     *
     * @param string $createDateTime          作成日時
     * @param array  $requestData             画面引継値
     * @param bool   $reducedTaxRateStartFlag 軽減税率開始フラグ（売上日 >= 軽減税率開始日のときTrue）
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
     * [SVJ_納品明細書k_通常伝票] の登録処理（軽減税率開始日以降）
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
DELETE FROM dbo.[SVJ_納品明細書k_通常伝票]
 WHERE dbo.[SVJ_納品明細書k_通常伝票].[作成日時]   = :createDateTime
   AND dbo.[SVJ_納品明細書k_通常伝票].[SESSIONID]  = :aspitId
   AND dbo.[SVJ_納品明細書k_通常伝票].[サーバー名] = :serverName
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->executeSql();

        //SQL構築（INSERT）
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k_通常伝票]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[消費税]
,[合計金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[伝票金額]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[摘要文言]
,[税率]
,[出荷明細備考]
,[単価ラベル]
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
,[適格請求書発行事業者番号]
,[返品元年月]
,[旧税率ﾌﾗｸﾞ]
)
SELECT
 :aspitId
,:createDateTime
,:serverName
,[V_電子データHF].[企業CD]
,[V_電子データHF].[MST_企業名] AS [企業名称]
,ISNULL([V_電子データHF].[MST_FCｵｰﾅｰ企業優先ﾌﾗｸﾞ], 0) AS FCオーナー企業名優先ﾌﾗｸﾞ
,[V_電子データHF].[MST_FCｵｰﾅｰ企業CD] AS [FCｵｰﾅｰ企業CD]
,[V_電子データHF].[MST_FCｵｰﾅｰ企業名] AS FCｵｰﾅｰ企業名
,[V_電子データHF].[店舗CD]
,[V_電子データHF].[MST_店舗名] AS [店舗名称]
,[V_電子データHF].[部門CD]
,[V_電子データHF].[MST_部門名] AS [部門名称]
,[V_電子データHF].[企業伝票番号] AS 伝票番号
,[V_電子データHF].[伝票区分]
,[V_電子データHF].[仕入先CD]
,[V_電子データHF].[MST_仕入先名] AS [仕入先名称]
,[V_電子データHF].[営業所CD]
,[V_電子データHF].[MST_営業所名] AS 営業所名
,[V_電子データHF].[売上日]
,[V_電子データHF].[発注日]
,[V_電子データHF].[出荷日] AS 納品日
,[電子帳簿データMF].[行番号]
,[電子帳簿データMF].[企業食材CD]
,[電子帳簿データMF].[MST_企業食材名称] AS [企業食材名称]
,[電子帳簿データMF].[業者食材CD]
,[電子帳簿データMF].[MST_業者食材名称] AS [業者食材名称]
,[電子帳簿データMF].[MST_規格] AS [規格]
,[電子帳簿データMF].[MST_入数] AS 入数
,[電子帳簿データMF].[発注数量]
,M_発注単位.単位名称 AS 発注単位
,M_単価単位.単位名称 AS 単位
,CASE WHEN [V_電子データHF].[伝票区分] = 1
      THEN [電子帳簿データMF].[出荷数量] * (-1)
      ELSE [電子帳簿データMF].[出荷数量]
 END AS 納品数量
,CASE WHEN dbo.fn_GetGetsudo([V_電子データHF].[売上日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [電子帳簿データMF].[店舗売上単価]
      ELSE CASE WHEN [V_電子データHF].[MST_消費税計算方法区分] = 1 THEN [電子帳簿データMF].[店舗税抜単価]
                WHEN [V_電子データHF].[MST_消費税計算方法区分] = 2 THEN [電子帳簿データMF].[店舗税抜単価] + [電子帳簿データMF].[店舗単価消費税]
                ELSE 0
           END
 END AS 単価
,CASE WHEN [V_電子データHF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE WHEN dbo.fn_GetGetsudo([V_電子データHF].[売上日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [電子帳簿データMF].[店舗売上金額]
      ELSE CASE WHEN [V_電子データHF].[MST_消費税計算方法区分] = 1 AND [電子帳簿データMF].[消費税区分] = 1
                     THEN dbo.fn_金額計算_整数端数処理([電子帳簿データMF].[店舗税抜単価] * [電子帳簿データMF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
                WHEN [V_電子データHF].[MST_消費税計算方法区分] = 2 AND [電子帳簿データMF].[消費税区分] = 0
                     THEN dbo.fn_金額計算_整数端数処理(([電子帳簿データMF].[店舗税抜単価] + [電子帳簿データMF].[店舗単価消費税]) * [電子帳簿データMF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
                     ELSE [電子帳簿データMF].[店舗売上金額]
           END
 END AS 食材合計金額
,CASE WHEN dbo.fn_GetGetsudo([V_電子データHF].[売上日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [V_電子データHF].[店舗伝票金額_外税消費税]
      ELSE [V_電子データHF].[店舗伝票金額_外税消費税] + [V_電子データHF].[店舗伝票金額_内税消費税]
 END AS 消費税
,[V_電子データHF].[店舗伝票金額_内税込] AS 合計金額
,[M_企業仕入先].[店舗仕入単価設定区分]
,1 AS 選択ﾌﾗｸﾞ
,[V_電子データHF].[伝票発行区分]
,[V_電子データHF].[更新ﾌﾗｸﾞ]
,ISNULL([V_電子データHF].[配送ﾊﾟﾀｰﾝCD], -999) AS 配送ﾊﾟﾀｰﾝCD
,CASE WHEN [V_電子データHF].[配送ﾊﾟﾀｰﾝCD] IS NULL
      THEN ''
      ELSE CASE WHEN [V_電子データHF].[配送ﾊﾟﾀｰﾝCD] = 0
                THEN '基本配送'
                ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
           END
 END AS 配送ﾊﾟﾀｰﾝ名称
,0 AS 伝票判定区分
,CASE WHEN [V_電子データHF].[伝票区分] = 1
      THEN -1
      ELSE 1
 END AS 伝票符号
,[V_電子データHF].[MST_消費税計算区分] AS 税出力区分
,[V_電子データHF].[店舗伝票金額_外税対象] AS 外税対象金額
,[V_電子データHF].[伝票金額_内税込] AS 伝票金額
,CASE WHEN LEFT([V_電子データHF].[MST_納品先名], 1) = 1
      THEN [M_納品先].[納品先CD]
      ELSE ''
 END AS 納品先CD
,CASE WHEN LEFT([V_電子データHF].[MST_納品先名], 1) = 1
      THEN SUBSTRING([V_電子データHF].[MST_納品先名], 2, LEN([V_電子データHF].[MST_納品先名]) - 1)
      ELSE ''
 END AS 納品先名称
,CASE WHEN LEFT([V_電子データHF].[MST_納品先名], 1) = 1
      THEN SUBSTRING([V_電子データHF].[MST_納品先住所], 2, LEN([V_電子データHF].[MST_納品先住所]) - 1)
      ELSE ''
 END AS 納品先住所
,CASE WHEN ISNULL([V_電子データHF].[備考], '') = ''
      THEN ''
      ELSE '備考:' + [V_電子データHF].[備考] + ' '
 END + CASE WHEN ISNULL(摘要文言1.[摘要文言], '') = ''
            THEN ''
            ELSE '１:' + 摘要文言1.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言2.[摘要文言], '') = ''
            THEN ''
            ELSE '２:' + 摘要文言2.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言3.[摘要文言], '') = ''
            THEN ''
            ELSE '３:' + 摘要文言3.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言4.[摘要文言], '') = ''
            THEN ''
            ELSE '４:' + 摘要文言4.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言5.[摘要文言], '') = ''
            THEN ''
            ELSE '５:' + 摘要文言5.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言6.[摘要文言], '') = ''
            THEN ''
            ELSE '６:' + 摘要文言6.[摘要文言]
       END AS 摘要文言
,CASE WHEN [電子帳簿データMF].[消費税区分] = 2 THEN 0
      WHEN [電子帳簿データMF].[消費税率区分] = 1 OR [V_電子データHF].[旧税率ﾌﾗｸﾞ] = 1 THEN ISNULL([V_電子データHF].[消費税率], 0)
      ELSE ISNULL([V_電子データHF].[消費税率_軽減], 0)
 END AS 税率
,ISNULL([電子帳簿データMF].[出荷明細備考], '') AS 出荷明細備考
,CASE WHEN dbo.fn_GetGetsudo([V_電子データHF].[売上日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN '単価'
      ELSE CASE WHEN [V_電子データHF].[MST_消費税計算方法区分] = 1 THEN '税抜単価'
                WHEN [V_電子データHF].[MST_消費税計算方法区分] = 2 THEN '税込単価'
                ELSE ''
           END
 END AS 単価ラベル
,[V_電子データHF].[店舗伝票金額_税抜] AS 合計欄_税抜合計
,[V_電子データHF].[店舗伝票金額_消費税] AS 合計欄_消費税
,[V_電子データHF].[店舗伝票金額_税込] AS 合計欄_税込合計
,CASE WHEN [V_電子データHF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [V_電子データHF].[店舗伝票金額_旧税率_税抜]
 END AS 合計欄_旧税率_税抜合計
,CASE WHEN [V_電子データHF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [V_電子データHF].[店舗伝票金額_旧税率_消費税]
 END AS 合計欄_旧税率_消費税
,CASE WHEN [V_電子データHF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [V_電子データHF].[店舗伝票金額_旧税率_税込]
 END AS 合計欄_旧税率_税込合計
,CASE WHEN [V_電子データHF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [V_電子データHF].[店舗伝票金額_旧税率_内税対象] + [V_電子データHF].[店舗伝票金額_旧税率_外税対象]
 END AS 合計欄_旧税率_内税込合計
,[V_電子データHF].[消費税率_軽減] AS 合計欄_軽減税率_税率値
,[V_電子データHF].[店舗伝票金額_軽減税率_税抜] AS 合計欄_軽減税率_税抜合計
,[V_電子データHF].[店舗伝票金額_軽減税率_消費税] AS 合計欄_軽減税率_消費税
,[V_電子データHF].[店舗伝票金額_軽減税率_税込] AS 合計欄_軽減税率_税込合計
,[V_電子データHF].[店舗伝票金額_軽減税率_内税対象] + [V_電子データHF].[店舗伝票金額_軽減税率_外税対象] AS 合計欄_軽減税率_内税込合計
,CASE WHEN [V_電子データHF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 8
      ELSE [V_電子データHF].[消費税率]
 END AS 合計欄_標準税率_税率値
,CASE WHEN [V_電子データHF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [V_電子データHF].[店舗伝票金額_旧税率_税抜]
      ELSE [V_電子データHF].[店舗伝票金額_標準税率_税抜]
 END AS 合計欄_標準税率_税抜合計
,CASE WHEN [V_電子データHF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [V_電子データHF].[店舗伝票金額_旧税率_消費税]
 ELSE [V_電子データHF].[店舗伝票金額_標準税率_消費税] END AS 合計欄_標準税率_消費税
,CASE WHEN [V_電子データHF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [V_電子データHF].[店舗伝票金額_旧税率_税込]
      ELSE [V_電子データHF].[店舗伝票金額_標準税率_税込]
 END AS 合計欄_標準税率_税込合計
,CASE WHEN [V_電子データHF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [V_電子データHF].[店舗伝票金額_旧税率_内税対象] + [V_電子データHF].[店舗伝票金額_旧税率_外税対象]
      ELSE [V_電子データHF].[店舗伝票金額_標準税率_内税対象] + [V_電子データHF].[店舗伝票金額_標準税率_外税対象]
 END AS 合計欄_標準税率_内税込合計
,[V_電子データHF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[V_電子データHF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度], [M_企業仕入先].[締日], 1), 10) AS 消費税計算方法切替日
,[V_電子データHF].[MST_適格請求書発行事業者番号] AS 適格請求書発行事業者番号
,ISNULL([V_電子データHF].[返品元年月], '') AS 返品元年月
,[V_電子データHF].[旧税率ﾌﾗｸﾞ]
  FROM [VJ_電子帳簿データHF_納品明細書_仕入先] AS [V_電子データHF] WITH(NOLOCK)
  LEFT JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS [電子帳簿データMF] WITH(NOLOCK)
    ON [V_電子データHF].[企業CD]       = [電子帳簿データMF].[企業CD]
   AND [V_電子データHF].[企業伝票番号]   = [電子帳簿データMF].[企業伝票番号]
  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]      = [V_電子データHF].[企業CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]    = [V_電子データHF].[仕入先CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [V_電子データHF].[配送ﾊﾟﾀｰﾝCD]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD]   = [V_電子データHF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_電子データHF].[仕入先CD]
 INNER JOIN [M_単位] AS M_発注単位 WITH(NOLOCK)
    ON M_発注単位.[単位CD] = [電子帳簿データMF].[MST_発注単位]
 INNER JOIN [M_単位] AS M_単価単位 WITH(NOLOCK)
    ON M_単価単位.[単位CD] = [電子帳簿データMF].[MST_単価単位]
  LEFT JOIN [M_納品先部門関連付け] WITH(NOLOCK)
    ON [M_納品先部門関連付け].[企業CD] = [V_電子データHF].[企業CD]
   AND [M_納品先部門関連付け].[店舗CD] = [V_電子データHF].[店舗CD]
   AND [M_納品先部門関連付け].[部門CD] = [V_電子データHF].[部門CD]
  LEFT JOIN [M_納品先] WITH(NOLOCK)
    ON [M_納品先].[企業CD]   = [M_納品先部門関連付け].[企業CD]
   AND [M_納品先].[納品先CD] = [M_納品先部門関連付け].[納品先CD]
  LEFT LOOP JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS 摘要文言1 WITH(NOLOCK)
    ON 摘要文言1.[企業CD]       = [V_電子データHF].[企業CD]
   AND 摘要文言1.[企業伝票番号] = [V_電子データHF].[企業伝票番号]
   AND 摘要文言1.[行番号]       = 1
  LEFT LOOP JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS 摘要文言2 WITH(NOLOCK)
    ON 摘要文言2.[企業CD]       = [V_電子データHF].[企業CD]
   AND 摘要文言2.[企業伝票番号] = [V_電子データHF].[企業伝票番号]
   AND 摘要文言2.[行番号]       = 2
  LEFT LOOP JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS 摘要文言3 WITH(NOLOCK)
    ON 摘要文言3.[企業CD]       = [V_電子データHF].[企業CD]
   AND 摘要文言3.[企業伝票番号] = [V_電子データHF].[企業伝票番号]
   AND 摘要文言3.[行番号]       = 3
  LEFT LOOP JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS 摘要文言4 WITH(NOLOCK)
    ON 摘要文言4.[企業CD]       = [V_電子データHF].[企業CD]
   AND 摘要文言4.[企業伝票番号] = [V_電子データHF].[企業伝票番号]
   AND 摘要文言4.[行番号]       = 4
  LEFT LOOP JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS 摘要文言5 WITH(NOLOCK)
    ON 摘要文言5.[企業CD]       = [V_電子データHF].[企業CD]
   AND 摘要文言5.[企業伝票番号] = [V_電子データHF].[企業伝票番号]
   AND 摘要文言5.[行番号]       = 5
  LEFT LOOP JOIN [J_電子帳簿データMF_納品明細書_仕入先] AS 摘要文言6 WITH(NOLOCK)
    ON 摘要文言6.[企業CD]       = [V_電子データHF].[企業CD]
   AND 摘要文言6.[企業伝票番号] = [V_電子データHF].[企業伝票番号]
   AND 摘要文言6.[行番号]       = 6
 INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
    ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 WHERE [V_電子データHF].[企業CD] = :kigyoCode
   AND [V_電子データHF].[企業伝票番号] = :denpyoNumber
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindStrValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('denpyoNumber', $requestData['denpyoNumber']);
        return $stmt->executeSql();
    }


    /**
     * [SVJ_納品明細書_通常伝票]（[SVJ_納品明細書k_通常伝票]） の登録処理
     *
     * @param string $createDateTime          作成日時
     * @param array  $requestData             画面引継値
     * @param bool   $reducedTaxRateStartFlag 軽減税率開始フラグ（売上日 >= 軽減税率開始日のときTrue）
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
     * [SVJ_納品明細書_通常伝票] の登録処理（軽減税率開始日より前）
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
DELETE FROM dbo.[SVJ_納品明細書_通常伝票]
 WHERE dbo.[SVJ_納品明細書_通常伝票].[作成日時]   = :createDateTime
   AND dbo.[SVJ_納品明細書_通常伝票].[SESSIONID]  = :aspitId
   AND dbo.[SVJ_納品明細書_通常伝票].[サーバー名] = :serverName
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->executeSql();

        //SQL構築（INSERT）
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書_通常伝票]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[消費税]
,[合計金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[伝票金額]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[摘要文言]
)
SELECT
 :aspitId
,:createDateTime
,:serverName
,[VS_売上伝票HF].[企業CD]
,[M_企業].[企業名称]
,ISNULL([M_取引設定].[FCｵｰﾅｰ企業名称表示区分], 0) AS FCオーナー企業名優先ﾌﾗｸﾞ
,[M_店舗].[FCｵｰﾅｰ企業CD]
,CASE WHEN ISNULL([M_取引設定].[FCｵｰﾅｰ企業名称表示区分], 0) = 1
      THEN FC企業.[企業名称]
      ELSE ''
 END AS FCｵｰﾅｰ企業名
,[VS_売上伝票HF].[店舗CD]
,[M_店舗].[店舗名称]
,[VS_売上伝票HF].[部門CD]
,[M_部門].[部門名称]
,[VS_売上伝票HF].[企業伝票番号] AS 伝票番号
,[VS_売上伝票HF].[伝票区分]
,[VS_売上伝票HF].[仕入先CD]
,[M_仕入先].[仕入先名称]
,[VS_売上伝票HF].[仕入先営業所CD] AS 営業所CD
,ISNULL([M_取引設定_営業所情報].[営業所名称], [M_仕入先営業所].[営業所名称]) AS 営業所名
,[VS_売上伝票HF].[売上日]
,[VS_売上伝票HF].[発注日]
,[VS_売上伝票HF].[出荷日] AS 納品日
,[S_売上伝票MF].[行番号]
,[S_売上伝票MF].[企業食材CD]
,[M_企業食材].[企業食材名称]
,[S_売上伝票MF].[業者食材CD]
,[M_業者企業食材].[業者食材名称]
,[M_業者企業食材].[規格]
,[M_業者企業食材].[発注入数] AS 入数
,[S_売上伝票MF].[発注数量]
,M_発注単位.単位名称 AS 発注単位
,M_単価単位.単位名称 AS 単位
,CASE WHEN [VS_売上伝票HF].[伝票区分] = 1
      THEN [S_売上伝票MF].[出荷数量] * (-1)
      ELSE [S_売上伝票MF].[出荷数量]
 END AS 納品数量
,[S_売上伝票MF].[店舗売上単価] AS 単価
,CASE WHEN [VS_売上伝票HF].[伝票区分] = 1
      THEN [S_売上伝票MF].[店舗売上金額] * (-1)
      ELSE [S_売上伝票MF].[店舗売上金額]
 END AS 食材合計金額
,[VS_売上伝票HF].[店舗伝票金額_外税消費税] AS 消費税
,CASE WHEN dbo.fn_GetGetsudo([VS_売上伝票HF].[売上日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [VS_売上伝票HF].[店舗伝票金額_内税込]
      ELSE 売上伝票MF_集計.店舗合計金額
 END AS 合計金額
,[M_企業仕入先].[店舗仕入単価設定区分]
,1 AS 選択ﾌﾗｸﾞ
,[VS_売上伝票HF].[伝票発行区分]
,[VS_売上伝票HF].[更新ﾌﾗｸﾞ]
,ISNULL([VS_売上伝票HF].[配送ﾊﾟﾀｰﾝCD], -999) AS 配送ﾊﾟﾀｰﾝCD
,CASE WHEN [VS_売上伝票HF].[配送ﾊﾟﾀｰﾝCD] IS NULL
      THEN ''
      ELSE CASE WHEN [VS_売上伝票HF].[配送ﾊﾟﾀｰﾝCD] = 0
                THEN '基本配送'
                ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
           END
 END AS 配送ﾊﾟﾀｰﾝ名称
,0 AS 伝票判定区分
,CASE WHEN [VS_売上伝票HF].[伝票区分] = 1
      THEN -1
      ELSE 1
 END AS 伝票符号
,[M_企業仕入先].[消費税計算区分] AS 税出力区分
,[VS_売上伝票HF].[店舗伝票金額_外税対象] AS 外税対象金額
,[VS_売上伝票HF].[伝票金額_内税込] AS 伝票金額
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1
      THEN [M_納品先].[納品先CD]
      ELSE ''
 END AS 納品先CD
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1
      THEN [M_納品先].[納品先名称]
      ELSE ''
 END AS 納品先名称
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1
      THEN [M_納品先].[納品先住所]
      ELSE ''
 END AS 納品先住所
,CASE WHEN ISNULL([VS_売上伝票HF].[備考], '') = ''
      THEN ''
      ELSE '備考:' + [VS_売上伝票HF].[備考] + ' '
 END + CASE WHEN ISNULL(摘要文言1.[摘要文言], '') = ''
            THEN ''
            ELSE '１:' + 摘要文言1.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言2.[摘要文言], '') = ''
            THEN ''
            ELSE '２:' + 摘要文言2.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言3.[摘要文言], '') = ''
            THEN ''
            ELSE '３:' + 摘要文言3.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言4.[摘要文言], '') = ''
            THEN ''
            ELSE '４:' + 摘要文言4.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言5.[摘要文言], '') = ''
            THEN ''
            ELSE '５:' + 摘要文言5.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言6.[摘要文言], '') = ''
            THEN ''
            ELSE '６:' + 摘要文言6.[摘要文言]
       END AS 摘要文言
  FROM [VS_売上伝票HF] WITH(NOLOCK)
  LEFT JOIN [S_売上伝票MF] WITH(NOLOCK)
    ON [VS_売上伝票HF].[企業CD]       = [S_売上伝票MF].[企業CD]
   AND [VS_売上伝票HF].[企業伝票番号] = [S_売上伝票MF].[企業伝票番号]
  LEFT JOIN (
       SELECT [S_入出荷予定伝票MF].[企業CD]
             ,[S_入出荷予定伝票MF].[企業伝票番号]
             ,SUM([S_入出荷予定伝票MF].[店舗仕入金額]) AS 店舗合計金額
         FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
        INNER JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
           ON [S_入出荷予定伝票MF].[企業CD]       = [S_入出荷予定伝票HF].[企業CD]
          AND [S_入出荷予定伝票MF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
        WHERE [S_入出荷予定伝票HF].[仕入先CD] = :shiiresakiCode
        GROUP BY
              [S_入出荷予定伝票MF].[企業CD]
             ,[S_入出荷予定伝票MF].[企業伝票番号]
  ) AS 売上伝票MF_集計
    ON 売上伝票MF_集計.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 売上伝票MF_集計.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]      = [VS_売上伝票HF].[企業CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]    = [VS_売上伝票HF].[仕入先CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [VS_売上伝票HF].[配送ﾊﾟﾀｰﾝCD]
 INNER JOIN [M_企業] WITH(NOLOCK)
    ON [M_企業].[企業CD] = [VS_売上伝票HF].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [VS_売上伝票HF].[企業CD]
   AND [M_店舗].[店舗CD] = [VS_売上伝票HF].[店舗CD]
  LEFT JOIN [M_企業] AS FC企業 WITH(NOLOCK)
    ON FC企業.[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
  LEFT JOIN [M_部門] WITH(NOLOCK)
    ON [M_部門].[企業CD] = [VS_売上伝票HF].[企業CD]
   AND [M_部門].[店舗CD] = [VS_売上伝票HF].[店舗CD]
   AND [M_部門].[部門CD] = [VS_売上伝票HF].[部門CD]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD]   = [VS_売上伝票HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [VS_売上伝票HF].[仕入先CD]
 INNER JOIN [M_仕入先] WITH(NOLOCK)
    ON [M_仕入先].[仕入先CD] = [VS_売上伝票HF].[仕入先CD]
  LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
    ON [M_仕入先営業所].[仕入先CD] = [VS_売上伝票HF].[仕入先CD]
   AND [M_仕入先営業所].[営業所CD] = [VS_売上伝票HF].[仕入先営業所CD]
 INNER JOIN [M_企業食材] WITH(NOLOCK)
    ON [M_企業食材].[企業CD]     = [VS_売上伝票HF].[企業CD]
   AND [M_企業食材].[企業食材CD] = [S_売上伝票MF].[企業食材CD]
  LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
    ON [M_業者企業食材].[企業CD]     = [VS_売上伝票HF].[企業CD]
   AND [M_業者企業食材].[業者CD]     = [VS_売上伝票HF].[仕入先CD]
   AND [M_業者企業食材].[企業食材CD] = [S_売上伝票MF].[企業食材CD]
   AND [M_業者企業食材].[業者食材CD] = [S_売上伝票MF].[業者食材CD]
 INNER JOIN [M_単位] AS M_発注単位 WITH(NOLOCK)
    ON M_発注単位.[単位CD] = [M_業者企業食材].[発注単位]
 INNER JOIN [M_単位] AS M_単価単位 WITH(NOLOCK)
    ON M_単価単位.[単位CD] = [M_業者企業食材].[単価単位]
  LEFT JOIN [M_発注基本] WITH(NOLOCK)
    ON [M_発注基本].[企業CD] = [VS_売上伝票HF].[企業CD]
  LEFT JOIN [M_納品先部門関連付け] WITH(NOLOCK)
    ON [M_納品先部門関連付け].[企業CD] = [VS_売上伝票HF].[企業CD]
   AND [M_納品先部門関連付け].[店舗CD] = [VS_売上伝票HF].[店舗CD]
   AND [M_納品先部門関連付け].[部門CD] = [VS_売上伝票HF].[部門CD]
  LEFT JOIN [M_納品先] WITH(NOLOCK)
    ON [M_納品先].[企業CD]   = [M_納品先部門関連付け].[企業CD]
   AND [M_納品先].[納品先CD] = [M_納品先部門関連付け].[納品先CD]
  LEFT LOOP JOIN [S_売上伝票MF] AS 摘要文言1 WITH(NOLOCK)
    ON 摘要文言1.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 摘要文言1.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
   AND 摘要文言1.[行番号]       = 1
  LEFT LOOP JOIN [S_売上伝票MF] AS 摘要文言2 WITH(NOLOCK)
    ON 摘要文言2.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 摘要文言2.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
   AND 摘要文言2.[行番号]       = 2
  LEFT LOOP JOIN [S_売上伝票MF] AS 摘要文言3 WITH(NOLOCK)
    ON 摘要文言3.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 摘要文言3.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
   AND 摘要文言3.[行番号]       = 3
  LEFT LOOP JOIN [S_売上伝票MF] AS 摘要文言4 WITH(NOLOCK)
    ON 摘要文言4.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 摘要文言4.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
   AND 摘要文言4.[行番号]       = 4
  LEFT LOOP JOIN [S_売上伝票MF] AS 摘要文言5 WITH(NOLOCK)
    ON 摘要文言5.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 摘要文言5.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
   AND 摘要文言5.[行番号]       = 5
  LEFT LOOP JOIN [S_売上伝票MF] AS 摘要文言6 WITH(NOLOCK)
    ON 摘要文言6.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 摘要文言6.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
   AND 摘要文言6.[行番号]       = 6
  LEFT JOIN [M_取引設定] WITH(NOLOCK)
    ON [M_取引設定].[企業CD]   = [VS_売上伝票HF].[企業CD]
   AND [M_取引設定].[仕入先CD] = [VS_売上伝票HF].[仕入先CD]
  LEFT JOIN [M_取引設定_営業所情報] WITH(NOLOCK)
    ON [M_取引設定_営業所情報].[企業CD] = [VS_売上伝票HF].[企業CD]
   AND [M_取引設定_営業所情報].[仕入先CD] = [VS_売上伝票HF].[仕入先CD]
   AND [M_取引設定_営業所情報].[営業所CD] = [VS_売上伝票HF].[仕入先営業所CD]
 WHERE [VS_売上伝票HF].[企業CD] = :kigyoCode
   AND [VS_売上伝票HF].[企業伝票番号] = :denpyoNumber
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('serverName', gethostname());
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
            $stmt->bindStrValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
            $stmt->bindStrValue('kigyoCode', $requestData['kigyoCode']);
        }
        $stmt->bindIntValue('denpyoNumber', $requestData['denpyoNumber']);
        return $stmt->executeSql();
    }

    /**
     * [SVJ_納品明細書k_通常伝票] の登録処理（軽減税率開始日以降）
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
DELETE FROM dbo.[SVJ_納品明細書k_通常伝票]
 WHERE dbo.[SVJ_納品明細書k_通常伝票].[作成日時]   = :createDateTime
   AND dbo.[SVJ_納品明細書k_通常伝票].[SESSIONID]  = :aspitId
   AND dbo.[SVJ_納品明細書k_通常伝票].[サーバー名] = :serverName
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->executeSql();

        //SQL構築（INSERT）
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書k_通常伝票]
([SESSIONID]
,[作成日時]
,[サーバー名]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[消費税]
,[合計金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[伝票金額]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[摘要文言]
,[税率]
,[出荷明細備考]
,[単価ラベル]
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
,[適格請求書発行事業者番号]
,[返品元年月]
,[旧税率ﾌﾗｸﾞ]
)
SELECT
 :aspitId
,:createDateTime
,:serverName
,[VS_売上伝票HF].[企業CD]
,[M_企業].[企業名称]
,ISNULL([M_取引設定].[FCｵｰﾅｰ企業名称表示区分], 0) AS FCオーナー企業名優先ﾌﾗｸﾞ
,[M_店舗].[FCｵｰﾅｰ企業CD]
,CASE WHEN ISNULL([M_取引設定].[FCｵｰﾅｰ企業名称表示区分], 0) = 1
      THEN FC企業.[企業名称]
      ELSE ''
 END AS FCｵｰﾅｰ企業名
,[VS_売上伝票HF].[店舗CD]
,[M_店舗].[店舗名称]
,[VS_売上伝票HF].[部門CD]
,[M_部門].[部門名称]
,[VS_売上伝票HF].[企業伝票番号] AS 伝票番号
,[VS_売上伝票HF].[伝票区分]
,[VS_売上伝票HF].[仕入先CD]
,[M_仕入先].[仕入先名称]
,[VS_売上伝票HF].[仕入先営業所CD] AS 営業所CD
,ISNULL([M_取引設定_営業所情報].[営業所名称], [M_仕入先営業所].[営業所名称]) AS 営業所名
,[VS_売上伝票HF].[売上日]
,[VS_売上伝票HF].[発注日]
,[VS_売上伝票HF].[出荷日] AS 納品日
,[S_売上伝票MF].[行番号]
,[S_売上伝票MF].[企業食材CD]
,[M_企業食材].[企業食材名称]
,[S_売上伝票MF].[業者食材CD]
,[M_業者企業食材].[業者食材名称]
,[M_業者企業食材].[規格]
,[M_業者企業食材].[発注入数] AS 入数
,[S_売上伝票MF].[発注数量]
,M_発注単位.単位名称 AS 発注単位
,M_単価単位.単位名称 AS 単位
,CASE WHEN [VS_売上伝票HF].[伝票区分] = 1
      THEN [S_売上伝票MF].[出荷数量] * (-1)
      ELSE [S_売上伝票MF].[出荷数量]
 END AS 納品数量
,CASE WHEN dbo.fn_GetGetsudo([VS_売上伝票HF].[売上日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [S_売上伝票MF].[店舗売上単価]
      ELSE CASE WHEN [M_企業仕入先].[消費税計算方法区分] = 1 THEN [S_売上伝票MF].[店舗税抜単価]
                WHEN [M_企業仕入先].[消費税計算方法区分] = 2 THEN [S_売上伝票MF].[店舗税抜単価] + [S_売上伝票MF].[店舗単価消費税]
                ELSE 0
           END
 END AS 単価
,CASE WHEN [VS_売上伝票HF].[伝票区分] = 1 THEN -1 ELSE 1 END *
 CASE WHEN dbo.fn_GetGetsudo([VS_売上伝票HF].[売上日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [S_売上伝票MF].[店舗売上金額]
      ELSE CASE WHEN [M_企業仕入先].[消費税計算方法区分] = 1 AND [S_売上伝票MF].[消費税区分] = 1
                     THEN dbo.fn_金額計算_整数端数処理([S_売上伝票MF].[店舗税抜単価] * [S_売上伝票MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
                WHEN [M_企業仕入先].[消費税計算方法区分] = 2 AND [S_売上伝票MF].[消費税区分] = 0
                     THEN dbo.fn_金額計算_整数端数処理(([S_売上伝票MF].[店舗税抜単価] + [S_売上伝票MF].[店舗単価消費税]) * [S_売上伝票MF].[売上数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
                     ELSE [S_売上伝票MF].[店舗売上金額]
           END
 END AS 食材合計金額
,CASE WHEN dbo.fn_GetGetsudo([VS_売上伝票HF].[売上日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN [VS_売上伝票HF].[店舗伝票金額_外税消費税]
      ELSE [VS_売上伝票HF].[店舗伝票金額_外税消費税] + [VS_売上伝票HF].[店舗伝票金額_内税消費税]
 END AS 消費税
,[VS_売上伝票HF].[店舗伝票金額_内税込] AS 合計金額
,[M_企業仕入先].[店舗仕入単価設定区分]
,1 AS 選択ﾌﾗｸﾞ
,[VS_売上伝票HF].[伝票発行区分]
,[VS_売上伝票HF].[更新ﾌﾗｸﾞ]
,ISNULL([VS_売上伝票HF].[配送ﾊﾟﾀｰﾝCD], -999) AS 配送ﾊﾟﾀｰﾝCD
,CASE WHEN [VS_売上伝票HF].[配送ﾊﾟﾀｰﾝCD] IS NULL
      THEN ''
      ELSE CASE WHEN [VS_売上伝票HF].[配送ﾊﾟﾀｰﾝCD] = 0
                THEN '基本配送'
                ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
           END
 END AS 配送ﾊﾟﾀｰﾝ名称
,0 AS 伝票判定区分
,CASE WHEN [VS_売上伝票HF].[伝票区分] = 1
      THEN -1
      ELSE 1
 END AS 伝票符号
,[M_企業仕入先].[消費税計算区分] AS 税出力区分
,[VS_売上伝票HF].[店舗伝票金額_外税対象] AS 外税対象金額
,[VS_売上伝票HF].[伝票金額_内税込] AS 伝票金額
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1
      THEN [M_納品先].[納品先CD]
      ELSE ''
 END AS 納品先CD
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1
      THEN [M_納品先].[納品先名称]
      ELSE ''
 END AS 納品先名称
,CASE WHEN [M_発注基本].[納品先使用フラグ] = 1
      THEN [M_納品先].[納品先住所]
      ELSE ''
 END AS 納品先住所
,CASE WHEN ISNULL([VS_売上伝票HF].[備考], '') = ''
      THEN ''
      ELSE '備考:' + [VS_売上伝票HF].[備考] + ' '
 END + CASE WHEN ISNULL(摘要文言1.[摘要文言], '') = ''
            THEN ''
            ELSE '１:' + 摘要文言1.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言2.[摘要文言], '') = ''
            THEN ''
            ELSE '２:' + 摘要文言2.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言3.[摘要文言], '') = ''
            THEN ''
            ELSE '３:' + 摘要文言3.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言4.[摘要文言], '') = ''
            THEN ''
            ELSE '４:' + 摘要文言4.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言5.[摘要文言], '') = ''
            THEN ''
            ELSE '５:' + 摘要文言5.[摘要文言] + ' '
       END
     + CASE WHEN ISNULL(摘要文言6.[摘要文言], '') = ''
            THEN ''
            ELSE '６:' + 摘要文言6.[摘要文言]
       END AS 摘要文言
,CASE WHEN [S_売上伝票MF].[消費税区分] = 2 THEN 0
      WHEN [S_売上伝票MF].[消費税率区分] = 1 OR [VS_売上伝票HF].[旧税率ﾌﾗｸﾞ] = 1 THEN ISNULL([VS_売上伝票HF].[消費税率], 0)
      ELSE ISNULL([VS_売上伝票HF].[消費税率_軽減], 0)
 END AS 税率
,ISNULL([S_伝票明細備考].[明細備考], '') AS 出荷明細備考
,CASE WHEN dbo.fn_GetGetsudo([VS_売上伝票HF].[売上日], [M_企業仕入先].[締日], 1) < [M_企業仕入先].[消費税計算方法切替月度]
      THEN '単価'
      ELSE CASE WHEN [M_企業仕入先].[消費税計算方法区分] = 1 THEN '税抜単価'
                WHEN [M_企業仕入先].[消費税計算方法区分] = 2 THEN '税込単価'
                ELSE ''
           END
 END AS 単価ラベル
,[VS_売上伝票HF].[店舗伝票金額_税抜] AS 合計欄_税抜合計
,[VS_売上伝票HF].[店舗伝票金額_消費税] AS 合計欄_消費税
,[VS_売上伝票HF].[店舗伝票金額_税込] AS 合計欄_税込合計
,CASE WHEN [VS_売上伝票HF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [VS_売上伝票HF].[店舗伝票金額_旧税率_税抜]
 END AS 合計欄_旧税率_税抜合計
,CASE WHEN [VS_売上伝票HF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [VS_売上伝票HF].[店舗伝票金額_旧税率_消費税]
 END AS 合計欄_旧税率_消費税
,CASE WHEN [VS_売上伝票HF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [VS_売上伝票HF].[店舗伝票金額_旧税率_税込]
 END AS 合計欄_旧税率_税込合計
,CASE WHEN [VS_売上伝票HF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 0
      ELSE [VS_売上伝票HF].[店舗伝票金額_旧税率_内税対象] + [VS_売上伝票HF].[店舗伝票金額_旧税率_外税対象]
 END AS 合計欄_旧税率_内税込合計
,[VS_売上伝票HF].[消費税率_軽減] AS 合計欄_軽減税率_税率値
,[VS_売上伝票HF].[店舗伝票金額_軽減税率_税抜] AS 合計欄_軽減税率_税抜合計
,[VS_売上伝票HF].[店舗伝票金額_軽減税率_消費税] AS 合計欄_軽減税率_消費税
,[VS_売上伝票HF].[店舗伝票金額_軽減税率_税込] AS 合計欄_軽減税率_税込合計
,[VS_売上伝票HF].[店舗伝票金額_軽減税率_内税対象] + [VS_売上伝票HF].[店舗伝票金額_軽減税率_外税対象] AS 合計欄_軽減税率_内税込合計
,CASE WHEN [VS_売上伝票HF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN 8
      ELSE [VS_売上伝票HF].[消費税率]
 END AS 合計欄_標準税率_税率値
,CASE WHEN [VS_売上伝票HF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [VS_売上伝票HF].[店舗伝票金額_旧税率_税抜]
      ELSE [VS_売上伝票HF].[店舗伝票金額_標準税率_税抜]
 END AS 合計欄_標準税率_税抜合計
,CASE WHEN [VS_売上伝票HF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [VS_売上伝票HF].[店舗伝票金額_旧税率_消費税]
 ELSE [VS_売上伝票HF].[店舗伝票金額_標準税率_消費税] END AS 合計欄_標準税率_消費税
,CASE WHEN [VS_売上伝票HF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [VS_売上伝票HF].[店舗伝票金額_旧税率_税込]
      ELSE [VS_売上伝票HF].[店舗伝票金額_標準税率_税込]
 END AS 合計欄_標準税率_税込合計
,CASE WHEN [VS_売上伝票HF].[売上日] < [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
      THEN [VS_売上伝票HF].[店舗伝票金額_旧税率_内税対象] + [VS_売上伝票HF].[店舗伝票金額_旧税率_外税対象]
      ELSE [VS_売上伝票HF].[店舗伝票金額_標準税率_内税対象] + [VS_売上伝票HF].[店舗伝票金額_標準税率_外税対象]
 END AS 合計欄_標準税率_内税込合計
,[VS_売上伝票HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
,[M_企業仕入先].[消費税計算方法区分] AS [消費税計算方法区分]
,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度], [M_企業仕入先].[締日], 1), 10) AS 消費税計算方法切替日
,CASE WHEN [M_企業仕入先].[消費税計算区分] = 1
        AND [M_企業仕入先].[適格請求書発行事業者登録番号出力区分] = 3 THEN
            CASE
                 WHEN [VS_売上伝票HF].[売上日] >= [M_企業仕入先].[企業発行適格請求書_新事業者区分開始日] THEN
                      CASE WHEN [M_企業仕入先].[企業発行適格請求書_新事業者区分] = 1 THEN
                                CASE WHEN [VS_売上伝票HF].[売上日] >= [M_企業仕入先].[企業発行適格請求書_事業者登録番号出力適用日]
                                     THEN [M_企業仕入先].[企業発行適格請求書_仕入先登録番号]
                                     ELSE ''
                                END
                           WHEN [M_企業仕入先].[企業発行適格請求書_新事業者区分] = 2 THEN ''
                           WHEN [M_企業仕入先].[企業発行適格請求書_新事業者区分] = 0 THEN
                                CASE
                                     WHEN [VS_売上伝票HF].[売上日] >= [M_仕入先].[新事業者区分開始日] THEN
                                          CASE
                                               WHEN [M_仕入先].[新事業者区分] = 1 AND [VS_売上伝票HF].[売上日] >= [M_仕入先].[事業者登録番号出力適用日]
                                               THEN [M_仕入先].[適格請求書発行事業者登録番号]
                                               ELSE ''
                                          END
                                     ELSE
                                          CASE
                                               WHEN [M_仕入先].[事業者区分] = 1 AND [VS_売上伝票HF].[売上日] >= [M_仕入先].[事業者登録番号出力適用日]
                                               THEN [M_仕入先].[適格請求書発行事業者登録番号]
                                               ELSE ''
                                          END
                                END
                      END
                 ELSE
                      CASE WHEN [M_企業仕入先].[企業発行適格請求書_事業者区分] = 1 THEN
                                CASE WHEN [VS_売上伝票HF].[売上日] >= [M_企業仕入先].[企業発行適格請求書_事業者登録番号出力適用日]
                                     THEN [M_企業仕入先].[企業発行適格請求書_仕入先登録番号]
                                     ELSE ''
                                END
                           WHEN [M_企業仕入先].[企業発行適格請求書_事業者区分] = 2 THEN ''
                           WHEN [M_企業仕入先].[企業発行適格請求書_事業者区分] = 0 THEN
                                CASE
                                     WHEN [VS_売上伝票HF].[売上日] >= [M_仕入先].[新事業者区分開始日] THEN
                                          CASE
                                               WHEN [M_仕入先].[新事業者区分] = 1 AND [VS_売上伝票HF].[売上日] >= [M_仕入先].[事業者登録番号出力適用日]
                                               THEN [M_仕入先].[適格請求書発行事業者登録番号]
                                               ELSE ''
                                          END
                                     ELSE
                                          CASE
                                               WHEN [M_仕入先].[事業者区分] = 1 AND [VS_売上伝票HF].[売上日] >= [M_仕入先].[事業者登録番号出力適用日]
                                               THEN [M_仕入先].[適格請求書発行事業者登録番号]
                                               ELSE ''
                                          END
                                END
                      END
            END
      ELSE ''
 END AS 適格請求書発行事業者番号
,ISNULL([VS_売上伝票HF].[返品元年月], '') AS 返品元年月
,[VS_売上伝票HF].[旧税率ﾌﾗｸﾞ]
  FROM [VS_売上伝票HF] WITH(NOLOCK)
  LEFT JOIN [S_売上伝票MF] WITH(NOLOCK)
    ON [VS_売上伝票HF].[企業CD]       = [S_売上伝票MF].[企業CD]
   AND [VS_売上伝票HF].[企業伝票番号] = [S_売上伝票MF].[企業伝票番号]
  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]      = [VS_売上伝票HF].[企業CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]    = [VS_売上伝票HF].[仕入先CD]
   AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [VS_売上伝票HF].[配送ﾊﾟﾀｰﾝCD]
 INNER JOIN [M_企業] WITH(NOLOCK)
    ON [M_企業].[企業CD] = [VS_売上伝票HF].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [VS_売上伝票HF].[企業CD]
   AND [M_店舗].[店舗CD] = [VS_売上伝票HF].[店舗CD]
  LEFT JOIN [M_企業] AS FC企業 WITH(NOLOCK)
    ON FC企業.[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
  LEFT JOIN [M_部門] WITH(NOLOCK)
    ON [M_部門].[企業CD] = [VS_売上伝票HF].[企業CD]
   AND [M_部門].[店舗CD] = [VS_売上伝票HF].[店舗CD]
   AND [M_部門].[部門CD] = [VS_売上伝票HF].[部門CD]
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD]   = [VS_売上伝票HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [VS_売上伝票HF].[仕入先CD]
 INNER JOIN [M_仕入先] WITH(NOLOCK)
    ON [M_仕入先].[仕入先CD] = [VS_売上伝票HF].[仕入先CD]
  LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
    ON [M_仕入先営業所].[仕入先CD] = [VS_売上伝票HF].[仕入先CD]
   AND [M_仕入先営業所].[営業所CD] = [VS_売上伝票HF].[仕入先営業所CD]
 INNER JOIN [M_企業食材] WITH(NOLOCK)
    ON [M_企業食材].[企業CD]     = [VS_売上伝票HF].[企業CD]
   AND [M_企業食材].[企業食材CD] = [S_売上伝票MF].[企業食材CD]
  LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
    ON [M_業者企業食材].[企業CD]     = [VS_売上伝票HF].[企業CD]
   AND [M_業者企業食材].[業者CD]     = [VS_売上伝票HF].[仕入先CD]
   AND [M_業者企業食材].[企業食材CD] = [S_売上伝票MF].[企業食材CD]
   AND [M_業者企業食材].[業者食材CD] = [S_売上伝票MF].[業者食材CD]
 INNER JOIN [M_単位] AS M_発注単位 WITH(NOLOCK)
    ON M_発注単位.[単位CD] = [M_業者企業食材].[発注単位]
 INNER JOIN [M_単位] AS M_単価単位 WITH(NOLOCK)
    ON M_単価単位.[単位CD] = [M_業者企業食材].[単価単位]
  LEFT JOIN [M_発注基本] WITH(NOLOCK)
    ON [M_発注基本].[企業CD] = [VS_売上伝票HF].[企業CD]
  LEFT JOIN [M_納品先部門関連付け] WITH(NOLOCK)
    ON [M_納品先部門関連付け].[企業CD] = [VS_売上伝票HF].[企業CD]
   AND [M_納品先部門関連付け].[店舗CD] = [VS_売上伝票HF].[店舗CD]
   AND [M_納品先部門関連付け].[部門CD] = [VS_売上伝票HF].[部門CD]
  LEFT JOIN [M_納品先] WITH(NOLOCK)
    ON [M_納品先].[企業CD]   = [M_納品先部門関連付け].[企業CD]
   AND [M_納品先].[納品先CD] = [M_納品先部門関連付け].[納品先CD]
  LEFT LOOP JOIN [S_売上伝票MF] AS 摘要文言1 WITH(NOLOCK)
    ON 摘要文言1.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 摘要文言1.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
   AND 摘要文言1.[行番号]       = 1
  LEFT LOOP JOIN [S_売上伝票MF] AS 摘要文言2 WITH(NOLOCK)
    ON 摘要文言2.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 摘要文言2.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
   AND 摘要文言2.[行番号]       = 2
  LEFT LOOP JOIN [S_売上伝票MF] AS 摘要文言3 WITH(NOLOCK)
    ON 摘要文言3.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 摘要文言3.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
   AND 摘要文言3.[行番号]       = 3
  LEFT LOOP JOIN [S_売上伝票MF] AS 摘要文言4 WITH(NOLOCK)
    ON 摘要文言4.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 摘要文言4.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
   AND 摘要文言4.[行番号]       = 4
  LEFT LOOP JOIN [S_売上伝票MF] AS 摘要文言5 WITH(NOLOCK)
    ON 摘要文言5.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 摘要文言5.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
   AND 摘要文言5.[行番号]       = 5
  LEFT LOOP JOIN [S_売上伝票MF] AS 摘要文言6 WITH(NOLOCK)
    ON 摘要文言6.[企業CD]       = [VS_売上伝票HF].[企業CD]
   AND 摘要文言6.[企業伝票番号] = [VS_売上伝票HF].[企業伝票番号]
   AND 摘要文言6.[行番号]       = 6
  LEFT JOIN [M_取引設定] WITH(NOLOCK)
    ON [M_取引設定].[企業CD]   = [VS_売上伝票HF].[企業CD]
   AND [M_取引設定].[仕入先CD] = [VS_売上伝票HF].[仕入先CD]
  LEFT JOIN [M_取引設定_営業所情報] WITH(NOLOCK)
    ON [M_取引設定_営業所情報].[企業CD] = [VS_売上伝票HF].[企業CD]
   AND [M_取引設定_営業所情報].[仕入先CD] = [VS_売上伝票HF].[仕入先CD]
   AND [M_取引設定_営業所情報].[営業所CD] = [VS_売上伝票HF].[仕入先営業所CD]
  LEFT JOIN [S_伝票明細備考] WITH(NOLOCK)
    ON [S_伝票明細備考].[企業CD]       = [S_売上伝票MF].[企業CD]
   AND [S_伝票明細備考].[企業伝票番号] = [S_売上伝票MF].[企業伝票番号]
   AND [S_伝票明細備考].[行番号]       = [S_売上伝票MF].[行番号]
 INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
    ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 WHERE [VS_売上伝票HF].[企業CD] = :kigyoCode
   AND [VS_売上伝票HF].[企業伝票番号] = :denpyoNumber
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindStrValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('denpyoNumber', $requestData['denpyoNumber']);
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
      ,SUM([合計金額]) AS 合計金額
      ,SUM([合計欄_税抜合計]) AS 合計欄_税抜合計
      ,SUM([合計欄_消費税]) AS 合計欄_消費税
      ,SUM([合計欄_税込合計]) AS 合計欄_税込合計
      ,SUM([合計欄_旧税率_税抜合計]) AS 合計欄_旧税率_税抜合計
      ,SUM([合計欄_旧税率_消費税]) AS 合計欄_旧税率_消費税
      ,SUM([合計欄_旧税率_税込合計]) AS 合計欄_旧税率_税込合計
      ,SUM([合計欄_旧税率_内税込合計]) AS 合計欄_旧税率_内税込合計
      ,MAX(CASE WHEN [合計欄_旧税率_税込合計] = 0 THEN 合計欄_軽減税率_税率値 ELSE 0 END) AS 合計欄_軽減税率_税率値
      ,SUM([合計欄_軽減税率_税抜合計]) AS 合計欄_軽減税率_税抜合計
      ,SUM([合計欄_軽減税率_消費税]) AS 合計欄_軽減税率_消費税
      ,SUM([合計欄_軽減税率_税込合計]) AS 合計欄_軽減税率_税込合計
      ,SUM([合計欄_軽減税率_内税込合計]) AS 合計欄_軽減税率_内税込合計
      ,MAX(CASE WHEN [合計欄_旧税率_税込合計] = 0 THEN 合計欄_標準税率_税率値 ELSE 0 END) AS 合計欄_標準税率_税率値
      ,SUM([合計欄_標準税率_税抜合計]) AS 合計欄_標準税率_税抜合計
      ,SUM([合計欄_標準税率_消費税]) AS 合計欄_標準税率_消費税
      ,SUM([合計欄_標準税率_税込合計]) AS 合計欄_標準税率_税込合計
      ,SUM([合計欄_標準税率_内税込合計]) AS 合計欄_標準税率_内税込合計
      ,SUM([合計欄_非課税合計]) AS 合計欄_非課税合計
      ,[消費税計算方法区分]
      ,[消費税計算方法切替日]
      ,[売上日]
      ,[伝票番号]
      ,[税出力区分]
  FROM [SVJ_納品明細書k_通常伝票] WITH(NOLOCK)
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
      ,[売上日]
      ,[合計欄_軽減税率_税率値]
      ,[合計欄_標準税率_税率値]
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
            '合計欄_左_ラベル_4'  => '',
            '合計欄_左_金額_1' => '0',
            '合計欄_左_金額_2' => '0',
            '合計欄_左_金額_3' => '0',
            '合計欄_左_金額_4' => '0',
            '合計欄_中_ラベル_1'  => '',
            '合計欄_中_ラベル_2'  => '',
            '合計欄_中_ラベル_3'  => '',
            '合計欄_中_ラベル_4'  => '',
            '合計欄_中_金額_1' => '0',
            '合計欄_中_金額_2' => '0',
            '合計欄_中_金額_3' => '0',
            '合計欄_中_金額_4' => '0',
            '合計欄_右_ラベル_1'  => '',
            '合計欄_右_ラベル_2'  => '',
            '合計欄_右_ラベル_3'  => '',
            '合計欄_右_ラベル_4'  => '',
            '合計欄_右_金額_1' => '0',
            '合計欄_右_金額_2' => '0',
            '合計欄_右_金額_3' => '0',
            '合計欄_右_金額_4' => '0',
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
        } elseif ($denpyoSumInfo['消費税計算方法切替日'] > $denpyoSumInfo['売上日']) {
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
UPDATE [SVJ_納品明細書k_通常伝票]
   SET [合計欄_左_ラベル_1] = :leftLabel_1
      ,[合計欄_左_ラベル_2] = :leftLabel_2
      ,[合計欄_左_ラベル_3] = :leftLabel_3
      ,[合計欄_左_ラベル_4] = :leftLabel_4
      ,[合計欄_左_金額_1] = :leftMoney_1
      ,[合計欄_左_金額_2] = :leftMoney_2
      ,[合計欄_左_金額_3] = :leftMoney_3
      ,[合計欄_左_金額_4] = :leftMoney_4
      ,[合計欄_中_ラベル_1] = :centerLabel_1
      ,[合計欄_中_ラベル_2] = :centerLabel_2
      ,[合計欄_中_ラベル_3] = :centerLabel_3
      ,[合計欄_中_ラベル_4] = :centerLabel_4
      ,[合計欄_中_金額_1] = :centerMoney_1
      ,[合計欄_中_金額_2] = :centerMoney_2
      ,[合計欄_中_金額_3] = :centerMoney_3
      ,[合計欄_中_金額_4] = :centerMoney_4
      ,[合計欄_右_ラベル_1] = :rightLabel_1
      ,[合計欄_右_ラベル_2] = :rightLabel_2
      ,[合計欄_右_ラベル_3] = :rightLabel_3
      ,[合計欄_右_ラベル_4] = :rightLabel_4
      ,[合計欄_右_金額_1] = :rightMoney_1
      ,[合計欄_右_金額_2] = :rightMoney_2
      ,[合計欄_右_金額_3] = :rightMoney_3
      ,[合計欄_右_金額_4] = :rightMoney_4
 WHERE [作成日時]   = :createDateTime
   AND [SESSIONID]  = :aspitId
   AND [サーバー名] = :serverName
   AND [企業CD]     = :kigyoCode
   AND [伝票番号]   = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('leftLabel_1', $tempInfo['合計欄_左_ラベル_1']);
        $stmt->bindStrValue('leftLabel_2', $tempInfo['合計欄_左_ラベル_2']);
        $stmt->bindStrValue('leftLabel_3', $tempInfo['合計欄_左_ラベル_3']);
        $stmt->bindStrValue('leftLabel_4', $tempInfo['合計欄_左_ラベル_4']);
        $stmt->bindDecValue('leftMoney_1', $tempInfo['合計欄_左_金額_1']);
        $stmt->bindDecValue('leftMoney_2', $tempInfo['合計欄_左_金額_2']);
        $stmt->bindDecValue('leftMoney_3', $tempInfo['合計欄_左_金額_3']);
        $stmt->bindDecValue('leftMoney_4', $tempInfo['合計欄_左_金額_4']);
        $stmt->bindStrValue('centerLabel_1', $tempInfo['合計欄_中_ラベル_1']);
        $stmt->bindStrValue('centerLabel_2', $tempInfo['合計欄_中_ラベル_2']);
        $stmt->bindStrValue('centerLabel_3', $tempInfo['合計欄_中_ラベル_3']);
        $stmt->bindStrValue('centerLabel_4', $tempInfo['合計欄_中_ラベル_4']);
        $stmt->bindDecValue('centerMoney_1', $tempInfo['合計欄_中_金額_1']);
        $stmt->bindDecValue('centerMoney_2', $tempInfo['合計欄_中_金額_2']);
        $stmt->bindDecValue('centerMoney_3', $tempInfo['合計欄_中_金額_3']);
        $stmt->bindDecValue('centerMoney_4', $tempInfo['合計欄_中_金額_4']);
        $stmt->bindStrValue('rightLabel_1', $tempInfo['合計欄_右_ラベル_1']);
        $stmt->bindStrValue('rightLabel_2', $tempInfo['合計欄_右_ラベル_2']);
        $stmt->bindStrValue('rightLabel_3', $tempInfo['合計欄_右_ラベル_3']);
        $stmt->bindStrValue('rightLabel_4', $tempInfo['合計欄_右_ラベル_4']);
        $stmt->bindDecValue('rightMoney_1', $tempInfo['合計欄_右_金額_1']);
        $stmt->bindDecValue('rightMoney_2', $tempInfo['合計欄_右_金額_2']);
        $stmt->bindDecValue('rightMoney_3', $tempInfo['合計欄_右_金額_3']);
        $stmt->bindDecValue('rightMoney_4', $tempInfo['合計欄_右_金額_4']);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindIntValue('kigyoCode', $denpyoSumInfo['企業CD']);
        $stmt->bindIntValue('denpyoNumber', $denpyoSumInfo['伝票番号']);
        return $stmt->executeSql();
    }

    /**
     * 電子帳簿保存。
     * PJ_電子帳簿データ_納品明細書_仕入先 実行
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面引継値
     * @throws AspitException DBエラー発生時
     */
    public function executePrcDenshiChobo(string $createDateTime, array $requestData)
    {
        //売上日の取得
        //SQL構築
        $sql = <<<SQL
 SELECT [売上日]
 FROM [VS_売上伝票HF]
 WHERE [企業CD] = :kigyoCode
   AND [企業伝票番号] = :denpyoNumber

SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('denpyoNumber', $requestData['denpyoNumber']);
        $uriageDate = $stmt->selectFirstData();

        //サブクエリの作成
        $subQuery = 'SELECT DISTINCT 企業CD ,伝票番号 AS 企業伝票番号 , 仕入先CD, 作成日時 FROM SVJ_納品明細書k_通常伝票 WHERE 作成日時 = \'' . $createDateTime . '\' AND SESSIONID = \'' . $this->getAspitID() . '\'';
        $subQuery = rtrim($subQuery, '\'') . '\'';

        //[PJ_電子帳簿データ_納品明細書_仕入先] 作成日時 ユーザID サブクエリ(企業CD、企業伝票番号、作成日時) 売上日
        $sql = 'EXECUTE [dbo].[PJ_電子帳簿データ_納品明細書_仕入先] :createDateTime, :userId, :subQuery, :uriageDate';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('subQuery', $subQuery);
        $stmt->bindStrValue('uriageDate', $uriageDate);
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PJ_電子帳簿データ_納品明細書_仕入先');
    }

    /**
     * ワーク存在チェックと帳票用SQL取得処理。
     *
     * @param string $createDateTime          作成日時
     * @param bool   $reducedTaxRateStartFlag 軽減税率開始フラグ（売上日 >= 軽減税率開始日のときTrue）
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
  FROM [VJ_納品明細書k_通常伝票]
 WHERE [作成日時]  = '{$createDateTime}'
   AND [SESSIONID] = '{$aspitId}'
 ORDER BY [企業CD], [伝票番号], [納品日], [行番号]
SQL;
        } else {
            $sql = <<<SQL
SELECT *
  FROM [VJ_納品明細書_通常伝票]
 WHERE [作成日時]  = '{$createDateTime}'
   AND [SESSIONID] = '{$aspitId}'
 ORDER BY [企業CD], [伝票番号], [納品日], [行番号]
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
     * @param bool   $reducedTaxRateStartFlag 軽減税率開始フラグ（売上日 >= 軽減税率開始日のときTrue）
     * @param string $isDenshiChoboUser       電子帳簿保存利用ユーザ判定フラグ
     * @return int 更新件数
     * @throws AspitException DBエラー発生時
     */
    public function updateDenpyoPublishKubun(string $createDateTime, bool $reducedTaxRateStartFlag, string $isDenshiChoboUser): int
    {
        $return = 0;

        //SQL構築（売上伝票）
        if ($reducedTaxRateStartFlag) {
            $sql = <<<SQL
UPDATE [S_売上伝票HF]
   SET [伝票発行区分] = 1
 WHERE EXISTS (SELECT *
                 FROM [SVJ_納品明細書k_通常伝票] WITH(NOLOCK)
                WHERE [SVJ_納品明細書k_通常伝票].[作成日時]   = :createDateTime
                  AND [SVJ_納品明細書k_通常伝票].[SESSIONID]  = :aspitId
                  AND [SVJ_納品明細書k_通常伝票].[サーバー名] = :serverName
                  AND [SVJ_納品明細書k_通常伝票].[企業CD]     = [S_売上伝票HF].[企業CD]
                  AND [SVJ_納品明細書k_通常伝票].[伝票番号]   = [S_売上伝票HF].[企業伝票番号])
SQL;
        } else {
            $sql = <<<SQL
UPDATE [S_売上伝票HF]
   SET [伝票発行区分] = 1
 WHERE EXISTS (SELECT *
                 FROM [SVJ_納品明細書_通常伝票] WITH(NOLOCK)
                WHERE [SVJ_納品明細書_通常伝票].[作成日時]   = :createDateTime
                  AND [SVJ_納品明細書_通常伝票].[SESSIONID]  = :aspitId
                  AND [SVJ_納品明細書_通常伝票].[サーバー名] = :serverName
                  AND [SVJ_納品明細書_通常伝票].[企業CD]     = [S_売上伝票HF].[企業CD]
                  AND [SVJ_納品明細書_通常伝票].[伝票番号]   = [S_売上伝票HF].[企業伝票番号])
SQL;
        }
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        $return += $stmt->executeSql();

        //SQL構築_入出荷予定伝票）
        if ($reducedTaxRateStartFlag) {
            $sql = <<<SQL
UPDATE [S_入出荷予定伝票HF]
   SET [伝票発行区分] = 1
 WHERE EXISTS (SELECT *
                 FROM [SVJ_納品明細書k_通常伝票] WITH(NOLOCK)
                WHERE [SVJ_納品明細書k_通常伝票].[作成日時]   = :createDateTime
                  AND [SVJ_納品明細書k_通常伝票].[SESSIONID]  = :aspitId
                  AND [SVJ_納品明細書k_通常伝票].[サーバー名] = :serverName
                  AND [SVJ_納品明細書k_通常伝票].[企業CD]     = [S_入出荷予定伝票HF].[企業CD]
                  AND [SVJ_納品明細書k_通常伝票].[伝票番号]   = [S_入出荷予定伝票HF].[企業伝票番号])
SQL;
        } else {
            $sql = <<<SQL
UPDATE [S_入出荷予定伝票HF]
   SET [伝票発行区分] = 1
 WHERE EXISTS (SELECT *
                 FROM [SVJ_納品明細書_通常伝票] WITH(NOLOCK)
                WHERE [SVJ_納品明細書_通常伝票].[作成日時]   = :createDateTime
                  AND [SVJ_納品明細書_通常伝票].[SESSIONID]  = :aspitId
                  AND [SVJ_納品明細書_通常伝票].[サーバー名] = :serverName
                  AND [SVJ_納品明細書_通常伝票].[企業CD]     = [S_入出荷予定伝票HF].[企業CD]
                  AND [SVJ_納品明細書_通常伝票].[伝票番号]   = [S_入出荷予定伝票HF].[企業伝票番号])
SQL;
        }
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        $return += $stmt->executeSql();

        //SQL構築_電子帳簿データHF_納品明細書）
        if ($isDenshiChoboUser && $reducedTaxRateStartFlag) {
            //電子帳簿利用仕入先かつ、軽減税率開始日以降
            $sql = <<<SQL
UPDATE [J_電子帳簿データHF_納品明細書_仕入先]
   SET [伝票発行区分] = 1
 WHERE EXISTS (SELECT *
                 FROM [SVJ_納品明細書k_通常伝票] WITH(NOLOCK)
                WHERE [SVJ_納品明細書k_通常伝票].[作成日時]   = :createDateTime
                  AND [SVJ_納品明細書k_通常伝票].[SESSIONID]  = :aspitId
                  AND [SVJ_納品明細書k_通常伝票].[サーバー名] = :serverName
                  AND [SVJ_納品明細書k_通常伝票].[企業CD]     = [J_電子帳簿データHF_納品明細書_仕入先].[企業CD]
                  AND [SVJ_納品明細書k_通常伝票].[伝票番号]   = [J_電子帳簿データHF_納品明細書_仕入先].[企業伝票番号])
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
        $shoriId = $dao->insertPreviewLog($createDateTime, 'tjf060', $fileName);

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
