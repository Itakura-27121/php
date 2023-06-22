<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Exception\AspitUnimplementedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;

/**
 * 「企業食材」検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\テキスト型の検索レイヤについて\kigyoShokuzai.md
 *
 * ★「企業食材」の注意事項：セレクトボックスはサポート無し。
 *
 * @category DataAccessObject
 * @version  Rev 19.4.4   No.18_015 軽減税率対応(s-57) 新規作成 by 吉村
 * @version  Rev 19.7.11  No.18_015 軽減税率対応(s-57) 取得可能項目追加 by 川村
 * @version  Rev 19.8.19  No.18_015 軽減税率対応(s-57) 取得可能項目追加 by 川村
 * @version  Rev 22.6.1   V2A9-104 食材マスタ自動削除プログラム構築 削除予定食材を非表示とする by 吉村
 * @version  Rev 23.5.26  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 企業食材取得SQLの店舗毎単価対応 by 廣瀬
 */
class SelectboxKigyoShokuzaiDao extends BaseSelectboxDao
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
     * 「企業食材」リストデータ存在チェック処理。
     *
     * @param array $criteria  検索条件
     *                         [
     *                         'fcmode'                   => 'FCMode',
     *                         'tenpoKubun'               => '抽出店舗区分',
     *                         'baseDate'                 => '閉店基点日(yyyy/MM/dd)',
     *                         'kigyoCode'                => '企業CD',
     *                         'shiiresakiCode'           => '仕入先CD(カンマ区切り複数指定可)',
     *                         'useDate'                  => '取扱基準日(yyyy/MM/dd)',
     *                         'excludeHanseihinDisabled' => '発注不可半製品を除外する場合1',
     *                         'excludeDaibunruiDeleted'  => '[M_大分類]が削除された食材を除外する場合1',
     *                         'includePlanToDelete'      => '[削除予定日付]が設定された食材を含める場合1',
     *                         ]
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistList(array $criteria): bool
    {
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 「企業食材」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectList(array $criteria): array
    {
        //サポート無し
        throw new AspitUnimplementedException();
    }

    /**
     * 「企業食材」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'fcmode'                   => 'FCMode',
     *                               'tenpoKubun'               => '抽出店舗区分',
     *                               'baseDate'                 => '閉店基点日(yyyy/MM/dd)',
     *                               'kigyoCode'                => '企業CD',
     *                               'shiiresakiCode'           => '仕入先CD(カンマ区切り複数指定可)',
     *                               'useDate'                  => '取扱基準日(yyyy/MM/dd)',
     *                               'excludeHanseihinDisabled' => '発注不可半製品を除外する場合1',
     *                               'excludeDaibunruiDeleted'  => '[M_大分類]が削除された食材を除外する場合1',
     *                               'includePlanToDelete'      => '[削除予定日付]が設定された食材を含める場合1',
     *                               'searchKigyoShokuzai_daibunrui'       => '大分類',
     *                               'searchKigyoShokuzai_chubunrui'       => '中分類',
     *                               'searchKigyoShokuzai_codeFrom'        => '企業食材コード(From)',
     *                               'searchKigyoShokuzai_codeTo'          => '企業食材コード(To)',
     *                               'searchKigyoShokuzai_codeList'        => '企業食材コード(複数)',
     *                               'searchKigyoShokuzai_codeMethod'      => '企業食材コード(指定方法)',
     *                               'searchKigyoShokuzai_name'            => '食材名称',
     *                               'searchKigyoShokuzai_kikaku'          => '規格',
     *                               'searchKigyoShokuzai_useFilter'       => '取扱食材',
     *                               'searchKigyoShokuzai_orderBookFilter' => 'オーダーブック登録状況',
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //ページ制御取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * 検索レイヤのエラー時（データ無し含む）に独自のエラー画面を使用するかどうか。
     *
     * ※この関数がtrueを返却するようにオーバーライドする場合、xxxx_error.ctpの実装が必要。
     *
     * @param array $criteria 検索条件
     * @return bool 独自のエラー画面を使用する場合、true。
     * @see BaseSelectboxDao
     */
    public function useCustomErrorPage(array $criteria): bool
    {
        return true;
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * @param array $criteria  検索条件
     *                         [
     *                         'fcmode'                   => 'FCMode',
     *                         'tenpoKubun'               => '抽出店舗区分',
     *                         'baseDate'                 => '閉店基点日(yyyy/MM/dd)',
     *                         'kigyoCode'                => '企業CD',
     *                         'tenpoCode'                => '店舗CD',
     *                         'shiiresakiCode'           => '仕入先CD(カンマ区切り複数指定可)',
     *                         'useDate'                  => '取扱基準日(yyyy/MM/dd)',
     *                         'excludeHanseihinDisabled' => '発注不可半製品を除外する場合1',
     *                         'excludeDaibunruiDeleted'  => '[M_大分類]が削除された食材を除外する場合1',
     *                         'includePlanToDelete'      => '[削除予定日付]が設定された食材を含める場合1',
     *                         'searchKigyoShokuzai_daibunrui'       => '大分類',
     *                         'searchKigyoShokuzai_chubunrui'       => '中分類',
     *                         'searchKigyoShokuzai_codeFrom'        => '企業食材コード(From)',
     *                         'searchKigyoShokuzai_codeTo'          => '企業食材コード(To)',
     *                         'searchKigyoShokuzai_codeList'        => '企業食材コード(複数)',
     *                         'searchKigyoShokuzai_codeMethod'      => '企業食材コード(指定方法)',
     *                         'searchKigyoShokuzai_name'            => '食材名称',
     *                         'searchKigyoShokuzai_kikaku'          => '規格',
     *                         'searchKigyoShokuzai_useFilter'       => '取扱食材',
     *                         'searchKigyoShokuzai_orderBookFilter' => 'オーダーブック登録状況',
     *                         ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        if (array_key_exists('callback', $criteria)) {
            return $this->createStatement_addMode($criteria);
        } else {
            return $this->createStatement_choiceMode($criteria);
        }
    }

    /**
     * プリペアドステートメントの作成処理（choiceモード）。
     *
     * 店舗特定は任意
     *
     * @param array $criteria 検索条件
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement_choiceMode(array $criteria): AspitStatement
    {
        $aspitSession = $this->getAspitSession();
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'                              => FcMode::NORMAL,
            'tenpoKubun'                          => TenpoKubun::ALL,
            'baseDate'                            => '',
            'kigyoCode'                           => '',
            'tenpoCode'                           => '',
            'shiiresakiCode'                      => '',
            'useDate'                             => date_create('today')->format(DateTimeUtility::DATE),
            'excludeHanseihinDisabled'            => '',
            'excludeDaibunruiDeleted'             => '',
            'includePlanToDelete'                 => '',
            'searchKigyoShokuzai_daibunrui'       => '',
            'searchKigyoShokuzai_chubunrui'       => '',
            'searchKigyoShokuzai_codeFrom'        => '',
            'searchKigyoShokuzai_codeTo'          => '',
            'searchKigyoShokuzai_codeList'        => '',
            'searchKigyoShokuzai_codeMethod'      => '',
            'searchKigyoShokuzai_name'            => '',
            'searchKigyoShokuzai_kikaku'          => '',
            'searchKigyoShokuzai_useFilter'       => '',
            'searchKigyoShokuzai_orderBookFilter' => '',
        ];

        //利用可否確認
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                if ($criteria['fcmode'] === FcMode::NORMAL) {
                    //OK
                    $criteria['kigyoCode'] = $aspitSession->workComCode();
                    if ($aspitSession->workUserType() === UserType::TENPO) {
                        $criteria['tenpoCode'] = $aspitSession->workBrcCode();
                    }
                } else {
                    if ($criteria['kigyoCode']) {
                        //OK
                    } else {
                        //FCジー・FCザー・SVRの場合企業CD必須
                        throw new AspitUnexpectedException();
                    }
                }
                break;
            default:
                //他（管理者・仕入先・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [M_企業食材].[企業CD]
,[M_企業食材].[企業食材CD]
,[M_企業食材].[企業食材名称]
,ISNULL([M_業者企業食材].[規格], '') AS 規格
 FROM [M_企業食材] WITH(NOLOCK)
 LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
 ON [M_業者企業食材].[企業CD] = [M_企業食材].[企業CD]
 AND [M_業者企業食材].[企業食材CD] = [M_企業食材].[企業食材CD]
 WHERE [M_企業食材].[企業CD] = :kigyoCode
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyoCode']);

        //--------------------
        // 仕入先CD
        //--------------------
        if ($this->notEmpty($criteria['shiiresakiCode'])) {
            $shiiresakiCodeList = explode(",", $criteria['shiiresakiCode']);
            if (!in_array('0', $shiiresakiCodeList)) {
                $parameterList = [];
                foreach ($shiiresakiCodeList as $key => $shiiresakiCode) {
                    $parameter = 'shiiresakiCode_' . str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $shiiresakiCode);
                }
                $sql .= ' AND [M_業者企業食材].[業者CD] IN (' . implode(',', $parameterList) . ')';
            }
        }

        //--------------------
        // 大分類・中分類
        //--------------------
        if ($criteria['searchKigyoShokuzai_daibunrui']) {
            $sql .= ' AND [M_企業食材].[大分類CD] = :daibunrui';
            $parameterInfoList->addIntValue('daibunrui', $criteria['searchKigyoShokuzai_daibunrui']);
        }
        if ($criteria['searchKigyoShokuzai_chubunrui']) {
            $sql .= ' AND [M_企業食材].[中分類CD] = :chubunrui';
            $parameterInfoList->addIntValue('chubunrui', $criteria['searchKigyoShokuzai_chubunrui']);
        }

        //--------------------
        // 食材コード
        //--------------------
        switch ($criteria['searchKigyoShokuzai_codeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['searchKigyoShokuzai_codeFrom'])) {
                    $sql .= ' AND [M_企業食材].[企業食材CD] = :kigyoShokuzaiCode';
                    $parameterInfoList->addStrValue('kigyoShokuzaiCode', $criteria['searchKigyoShokuzai_codeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                $kigyoShokuzaiCodeList = [];
                if ($this->notEmpty($criteria['searchKigyoShokuzai_codeList'])) {
                    $kigyoShokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['searchKigyoShokuzai_codeList']));
                }
                if ($kigyoShokuzaiCodeList) {
                    $parameterList = [];
                    foreach ($kigyoShokuzaiCodeList as $key => $kigyoShokuzaiCode) {
                        $parameter = 'kigyoShokuzaiCode_' . str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $kigyoShokuzaiCode);
                    }
                    $sql .= ' AND [M_企業食材].[企業食材CD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['searchKigyoShokuzai_codeFrom'])) {
                    $sql .= ' AND [M_企業食材].[企業食材CD] LIKE :kigyoShokuzaiCodeLike';
                    $kigyoShokuzaiCodeLike = $this->formatToForwardMatch($criteria['searchKigyoShokuzai_codeFrom']);
                    $parameterInfoList->addStrValue('kigyoShokuzaiCodeLike', $kigyoShokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['searchKigyoShokuzai_codeFrom'])) {
                    $sql .= ' AND [M_企業食材].[企業食材CD] >= :kigyoShokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('kigyoShokuzaiCodeFrom', $criteria['searchKigyoShokuzai_codeFrom']);
                }
                if ($this->notEmpty($criteria['searchKigyoShokuzai_codeTo'])) {
                    $sql .= ' AND [M_企業食材].[企業食材CD] <= :kigyoShokuzaiCodeTo';
                    $parameterInfoList->addStrValue('kigyoShokuzaiCodeTo', $criteria['searchKigyoShokuzai_codeTo']);
                }
                break;
        }

        //--------------------
        // 食材名称・規格
        //--------------------
        if ($this->notEmpty($criteria['searchKigyoShokuzai_name'])) {
            $sql .= ' AND (   [M_企業食材].[企業食材名称] like :kigyoShokuzaiName';
            $sql .= '      OR [M_企業食材].[企業食材ｶﾅ名称] like :kigyoShokuzaiKana)';
            $kigyoShokuzaiNameLike = $this->formatToFuzzySearch($criteria['searchKigyoShokuzai_name']);
            $parameterInfoList->addStrValue('kigyoShokuzaiName', $kigyoShokuzaiNameLike);
            $parameterInfoList->addStrValue('kigyoShokuzaiKana', $kigyoShokuzaiNameLike);
        }
        if ($this->notEmpty($criteria['searchKigyoShokuzai_kikaku'])) {
            $sql .= ' AND [M_企業食材].[規格] like :kikaku';
            $kikakuLike = $this->formatToFuzzySearch($criteria['searchKigyoShokuzai_kikaku']);
            $parameterInfoList->addStrValue('kikaku', $kikakuLike);
        }

        //--------------------------
        // 発注不可半製品を除外する場合
        //--------------------------
        if ($criteria['excludeHanseihinDisabled']) {
            $sql .= ' AND ([M_企業食材].[半製品区分] = 0 OR [M_企業食材].[配送区分] = 1 OR [M_企業食材].[配送部門CD] > 0)';
        }

        //-------------------------------------
        // [M_大分類]が削除された食材を除外する場合
        //-------------------------------------
        if ($criteria['excludeDaibunruiDeleted']) {
            $sql .= <<<SQL_PARTS
 AND EXISTS
(SELECT * FROM [M_大分類] WITH(NOLOCK)
 WHERE [M_大分類].[企業CD] = [M_企業食材].[企業CD]
 AND [M_大分類].[大分類CD] = [M_企業食材].[大分類CD]
)
SQL_PARTS;
        }

        //-------------------------------------
        // [削除予定日付]が設定された食材を除外する場合（※デフォルト除外）
        //-------------------------------------
        if (!$criteria['includePlanToDelete']) {
            $sql .= " AND ISNULL([M_企業食材].[削除予定日付], '9999/99/99') = '9999/99/99'";
            $sql .= " AND ISNULL([M_業者企業食材].[削除予定日付], '9999/99/99') = '9999/99/99'";
        }

        //--------------------
        // 取扱食材
        //--------------------
        switch ($criteria['searchKigyoShokuzai_useFilter']) {
            case EnableFilter::ALL:
                //全て（取扱中、および取扱終了の食材なので、取扱開始前の食材は含まない）
                $sql .= " AND ISNULL([M_業者企業食材].[取扱開始日], '0000/00/00') <= :useDate";
                $parameterInfoList->addStrValue('useDate', $criteria['useDate']);
                break;
            case EnableFilter::ENABLE:
                //取扱中
                $sql .= " AND ISNULL([M_業者企業食材].[取扱開始日], '0000/00/00') <= :useDate_1";
                $sql .= " AND ISNULL([M_業者企業食材].[取扱終了日], '9999/99/99') >= :useDate_2";
                $parameterInfoList->addStrValue('useDate_1', $criteria['useDate']);
                $parameterInfoList->addStrValue('useDate_2', $criteria['useDate']);
                break;
            case EnableFilter::DISABLE:
                //取扱終了
                $sql .= " AND ISNULL([M_業者企業食材].[取扱終了日], '9999/99/99') < :useDate";
                $parameterInfoList->addStrValue('useDate', $criteria['useDate']);
                break;
        }

        //--------------------
        // オーダーブック登録状況
        //--------------------
        if ($criteria['searchKigyoShokuzai_orderBookFilter'] === ExistsFilter::EXISTS) {
            $sql .= <<<SQL_PARTS
 AND EXISTS
(SELECT * FROM [M_ｵｰﾀﾞﾌﾞｯｸ] WITH(NOLOCK)
 WHERE [M_ｵｰﾀﾞﾌﾞｯｸ].[企業CD] = [M_企業食材].[企業CD]
   AND [M_ｵｰﾀﾞﾌﾞｯｸ].[店舗CD] = :tenpoCode
   AND [M_ｵｰﾀﾞﾌﾞｯｸ].[食材CD] = [M_企業食材].[企業食材CD]
)
SQL_PARTS;
            if ($criteria['searchKigyoShokuzai_tenpoCode']) {
                $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpoCode']);
            } else {
                $sql = str_replace('AND [M_ｵｰﾀﾞﾌﾞｯｸ].[店舗CD] = :tenpoCode', '', $sql);
            }
        }


        $sql .= <<<SQL_ORDER_BY
 ORDER BY
 [M_企業食材].[企業食材CD]
,ISNULL([M_業者企業食材].[規格], '')
SQL_ORDER_BY;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt;
    }

    /**
     * プリペアドステートメントの作成処理（addモード）。
     *
     * 店舗特定が必須
     *
     * @param array $criteria 検索条件
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement_addMode(array $criteria): AspitStatement
    {
        $aspitSession = $this->getAspitSession();
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'                              => FcMode::NORMAL,
            'tenpoKubun'                          => TenpoKubun::ALL,
            'baseDate'                            => '',
            'kigyoCode'                           => '',
            'tenpoCode'                           => '',
            'shiiresakiCode'                      => '',
            'useDate'                             => date_create('today')->format(DateTimeUtility::DATE),
            'excludeHanseihinDisabled'            => '',
            'excludeDaibunruiDeleted'             => '',
            'includePlanToDelete'                 => '',
            'searchKigyoShokuzai_daibunrui'       => '',
            'searchKigyoShokuzai_chubunrui'       => '',
            'searchKigyoShokuzai_codeFrom'        => '',
            'searchKigyoShokuzai_codeTo'          => '',
            'searchKigyoShokuzai_codeList'        => '',
            'searchKigyoShokuzai_codeMethod'      => '',
            'searchKigyoShokuzai_name'            => '',
            'searchKigyoShokuzai_kikaku'          => '',
            'searchKigyoShokuzai_useFilter'       => '',
            'searchKigyoShokuzai_orderBookFilter' => '',
        ];

        //利用可否確認
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                if ($criteria['fcmode'] === FcMode::NORMAL) {
                    $criteria['kigyoCode'] = $aspitSession->workComCode();
                    if ($aspitSession->workUserType() === UserType::TENPO) {
                        //OK
                        $criteria['tenpoCode'] = $aspitSession->workBrcCode();
                    } else {
                        if ($criteria['tenpoCode']) {
                            //OK
                        } else {
                            //店舗CD必須
                            throw new AspitUnexpectedException();
                        }
                    }
                } else {
                    if ($criteria['kigyoCode']) {
                        if ($criteria['tenpoCode']) {
                            //OK
                        } else {
                            //店舗CD必須
                            throw new AspitUnexpectedException();
                        }
                    } else {
                        //FCジー・FCザー・SVRの場合企業CD必須
                        throw new AspitUnexpectedException();
                    }
                }
                break;
            default:
                //他（管理者・仕入先・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //SQL構築（メモ：参照項目は画面側の必要項目に合わせて増やす）
        /** @noinspection SqlConstantExpression */
        $sql = <<<SQL
SELECT
     店舗使用食材.[企業CD]
    ,店舗使用食材.[店舗CD]
    ,店舗使用食材.[企業食材CD]
    ,店舗使用食材.[企業食材名称]
    ,店舗使用食材.[半製品区分]
    ,店舗使用食材.[大分類CD]
    ,店舗使用食材.[中分類CD]
    ,店舗使用食材.[食材ID]
    ,店舗使用食材.[食材ID枝番]
    ,店舗使用食材.[仕入先CD]
    ,店舗使用食材.[配送区分]
    ,店舗使用食材.[配送部門CD]
    ,店舗使用食材.[業者食材CD]
    ,店舗使用食材.[規格]
    ,店舗使用食材.[取扱開始日]
    ,店舗使用食材.[取扱終了日]
    ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
     AND 店舗使用食材.[適用開始日_店舗毎] <= :useDate_perTenpo_011 AND :useDate_perTenpo_012 <= 店舗使用食材.[適用終了日_店舗毎]
          THEN 店舗使用食材.[新単価開始日_店舗毎]
          ELSE 店舗使用食材.[新単価開始日]
     END AS 新単価開始日
    ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
     AND 店舗使用食材.[適用開始日_店舗毎] <= :useDate_perTenpo_021 AND :useDate_perTenpo_022 <= 店舗使用食材.[適用終了日_店舗毎]
          THEN 店舗使用食材.[本部旧売価_店舗毎]
          ELSE 店舗使用食材.[本部旧売価]
     END AS 本部旧売価
    ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
     AND 店舗使用食材.[適用開始日_店舗毎] <= :useDate_perTenpo_031 AND :useDate_perTenpo_032 <= 店舗使用食材.[適用終了日_店舗毎]
          THEN 店舗使用食材.[本部新売価_店舗毎]
          ELSE 店舗使用食材.[本部新売価]
     END AS 本部新売価
    ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
     AND 店舗使用食材.[適用開始日_店舗毎] <= :useDate_perTenpo_041 AND :useDate_perTenpo_042 <= 店舗使用食材.[適用終了日_店舗毎]
          THEN 店舗使用食材.[店舗旧売価_店舗毎]
          ELSE 店舗使用食材.[店舗旧売価]
     END AS 店舗旧売価
    ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
     AND 店舗使用食材.[適用開始日_店舗毎] <= :useDate_perTenpo_051 AND :useDate_perTenpo_052 <= 店舗使用食材.[適用終了日_店舗毎]
          THEN 店舗使用食材.[店舗新売価_店舗毎]
          ELSE 店舗使用食材.[店舗新売価]
     END AS 店舗新売価
    ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
     AND 店舗使用食材.[適用開始日_店舗毎] <= :useDate_perTenpo_061 AND :useDate_perTenpo_062 <= 店舗使用食材.[適用終了日_店舗毎]
          THEN 店舗使用食材.[店舗旧単価適用区分_店舗毎]
          ELSE 店舗使用食材.[店舗旧単価適用区分]
     END AS 店舗旧単価適用区分
    ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
     AND 店舗使用食材.[適用開始日_店舗毎] <= :useDate_perTenpo_071 AND :useDate_perTenpo_072 <= 店舗使用食材.[適用終了日_店舗毎]
          THEN 店舗使用食材.[店舗新単価適用区分_店舗毎]
          ELSE 店舗使用食材.[店舗新単価適用区分]
     END AS 店舗新単価適用区分
    ,店舗使用食材.[発注入数]
    ,店舗使用食材.[発注単位]
    ,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 店舗使用食材.[発注単位]) AS 発注単位名称
    ,店舗使用食材.[元店舗旧売価]
    ,店舗使用食材.[元店舗新売価]
    ,店舗使用食材.[単価単位]
    ,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 店舗使用食材.[単価単位]) AS 単価単位名称
    ,店舗使用食材.[消費税区分]
    ,CASE WHEN ISNULL(店舗使用食材.[新消費税区分開始日], '9999/99/99') > :useDate_1
          THEN 店舗使用食材.[消費税区分]
          ELSE 店舗使用食材.[新消費税区分]
     END AS 消費税区分_新旧判断用
    ,店舗使用食材.[消費税率区分]
    ,店舗使用食材.[諸口区分]
    ,店舗使用食材.[相場品区分]
    ,店舗使用食材.[店舗単価適用ﾌﾗｸﾞ]
    ,店舗使用食材.[不定貫対象区分]
    ,店舗使用食材.[伝票明細入力対象区分]
    ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
     AND 店舗使用食材.[適用開始日_店舗毎] <= :useDate_perTenpo_081 AND :useDate_perTenpo_082 <= 店舗使用食材.[適用終了日_店舗毎]
          THEN 本部売価_店舗毎
          ELSE 店舗使用食材.[本部売価]
     END AS 本部売価
    ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
     AND 店舗使用食材.[適用開始日_店舗毎] <= :useDate_perTenpo_091 AND :useDate_perTenpo_092 <= 店舗使用食材.[適用終了日_店舗毎]
          THEN 店舗売価_店舗毎
          ELSE 店舗使用食材.[店舗売価]
     END AS 店舗売価
    ,ISNULL(店舗使用食材.[UP率], 0) AS UP率
    ,ISNULL(店舗使用食材.[UP額], 0) AS UP額
    ,ISNULL(店舗使用食材.[端数処理区分], 2) AS 端数処理区分
    ,ISNULL(店舗使用食材.[端数桁数], 3) AS 端数桁数
    ,店舗使用食材.[VM単価の使用判断]
    ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
     AND 店舗使用食材.[適用開始日_店舗毎] <= :useDate_perTenpo_101 AND :useDate_perTenpo_102 <= 店舗使用食材.[適用終了日_店舗毎]
          THEN CASE WHEN ISNULL(店舗使用食材.[新単価開始日_店舗毎], '9999/99/99') > :useDate_8
                    THEN 店舗使用食材.[店舗旧売価_店舗毎]
                    ELSE 店舗使用食材.[店舗新売価_店舗毎]
               END
          ELSE CASE WHEN ISNULL(店舗使用食材.[新単価開始日], '9999/99/99') > :useDate_2
                    THEN 店舗使用食材.[元店舗旧売価]
                    ELSE 店舗使用食材.[元店舗新売価]
               END
     END AS 店舗売価_本部単価連動用
    ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
     AND 店舗使用食材.[適用開始日_店舗毎] <= :useDate_perTenpo_111 AND :useDate_perTenpo_112 <= 店舗使用食材.[適用終了日_店舗毎]
          THEN CASE WHEN ISNULL(店舗使用食材.[新単価開始日_店舗毎], '9999/99/99') > :useDate_9
                    THEN 店舗使用食材.[店舗旧単価適用区分_店舗毎]
                    ELSE 店舗使用食材.[店舗新単価適用区分_店舗毎]
               END
          ELSE CASE WHEN ISNULL(店舗使用食材.[新単価開始日], '9999/99/99') > :useDate_3
                    THEN 店舗使用食材.[店舗旧単価適用区分]
                    ELSE 店舗使用食材.[店舗新単価適用区分]
               END
     END AS 店舗単価適用区分_本部単価連動用
 FROM (SELECT 0 AS 企業CD,0 AS 店舗CD,'' AS 企業食材CD,'' AS 企業食材名称,0 AS 半製品区分,0 AS 大分類CD,0 AS 中分類CD,0 AS 食材ID,0 AS 食材ID枝番,0 AS 仕入先CD,0 AS 配送区分,0 AS 配送部門CD,'' AS 業者食材CD,'' AS 規格,'' AS 取扱開始日,'' AS 取扱終了日,'' AS 新単価開始日,0 AS 本部旧売価,0 AS 本部新売価,0 AS 店舗旧売価,0 AS 店舗新売価,0 AS 店舗旧単価適用区分,0 AS 店舗新単価適用区分,0 AS 発注入数,0 AS 発注単位,0 AS 元店舗旧売価,0 AS 元店舗新売価,0 AS 単価単位,0 AS 消費税区分,0 AS 新消費税区分,'' AS 新消費税区分開始日,0 AS 消費税率区分,0 AS 諸口区分,0 AS 相場品区分,0 AS 店舗単価適用ﾌﾗｸﾞ,0 AS 不定貫対象区分,0 AS 伝票明細入力対象区分,0 AS 本部売価,0 AS 店舗売価,0 AS UP率,0 AS UP額,0 AS 端数処理区分,0 AS 端数桁数,0 AS VM単価の使用判断, '' AS 開始日, '' AS 終了日) AS 店舗使用食材
 CROSS JOIN (SELECT :useDate_10 AS 基準日) AS 基準日
 WHERE 店舗使用食材.[企業CD] = :kigyoCode
   AND 店舗使用食材.[店舗CD] = :tenpoCode
   AND 店舗使用食材.[配送部門CD] = 0
   AND 店舗使用食材.[開始日] <= :useDate_4
   AND 店舗使用食材.[終了日] > :useDate_5
SQL;
        $search = "SELECT 0 AS 企業CD,0 AS 店舗CD,'' AS 企業食材CD,'' AS 企業食材名称,0 AS 半製品区分,0 AS 大分類CD,0 AS 中分類CD,0 AS 食材ID,0 AS 食材ID枝番,0 AS 仕入先CD,0 AS 配送区分,0 AS 配送部門CD,'' AS 業者食材CD,'' AS 規格,'' AS 取扱開始日,'' AS 取扱終了日,'' AS 新単価開始日,0 AS 本部旧売価,0 AS 本部新売価,0 AS 店舗旧売価,0 AS 店舗新売価,0 AS 店舗旧単価適用区分,0 AS 店舗新単価適用区分,0 AS 発注入数,0 AS 発注単位,0 AS 元店舗旧売価,0 AS 元店舗新売価,0 AS 単価単位,0 AS 消費税区分,0 AS 新消費税区分,'' AS 新消費税区分開始日,0 AS 消費税率区分,0 AS 諸口区分,0 AS 相場品区分,0 AS 店舗単価適用ﾌﾗｸﾞ,0 AS 不定貫対象区分,0 AS 伝票明細入力対象区分,0 AS 本部売価,0 AS 店舗売価,0 AS UP率,0 AS UP額,0 AS 端数処理区分,0 AS 端数桁数,0 AS VM単価の使用判断, '' AS 開始日, '' AS 終了日";
        $option = [
            'kigyo'      => true,
            'shiiresaki' => true,
            'baika'      => true,
            'perTenpo'   => true,
        ];
        $tenpoUsableShokuzaiSubQuery = $this->getTenpoUsableShokuzaiSubQuery($criteria['kigyoCode'], $criteria['tenpoCode'], $option);
        $sql = str_replace($search, $tenpoUsableShokuzaiSubQuery, $sql);
        $existsList = $this->getExistsList($criteria['kigyoCode'], $criteria['tenpoCode'], $option);
        $sql = str_replace('本部売価_店舗毎', $this->getHonbuBaikaPerTenpo($existsList), $sql);
        $sql = str_replace('店舗売価_店舗毎', $this->getTenpoBaikaPerTenpo($existsList), $sql);

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyoCode']);
        $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpoCode']);
        $parameterInfoList->addStrValue('useDate_1', $criteria['useDate']);
        $parameterInfoList->addStrValue('useDate_2', $criteria['useDate']);
        $parameterInfoList->addStrValue('useDate_3', $criteria['useDate']);
        $parameterInfoList->addStrValue('useDate_4', $criteria['useDate']);
        $parameterInfoList->addStrValue('useDate_5', $criteria['useDate']);
        $parameterInfoList->addStrValue('useDate_8', $criteria['useDate']);
        $parameterInfoList->addStrValue('useDate_9', $criteria['useDate']);
        $parameterInfoList->addStrValue('useDate_10', $criteria['useDate']);

        // 店舗毎単価適用期間の判定用パラメータのバインド（FromTo2件 * 11項目）
        for ($i = 1; $i <= 11; $i++) {
            $header = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            $parameterInfoList->addStrValue('useDate_perTenpo_' . $header . '1', $criteria['useDate']);
            $parameterInfoList->addStrValue('useDate_perTenpo_' . $header . '2', $criteria['useDate']);
        }

        //--------------------
        // 仕入先CD
        //--------------------
        if ($this->notEmpty($criteria['shiiresakiCode'])) {
            $shiiresakiCodeList = explode(",", $criteria['shiiresakiCode']);
            if (!in_array('0', $shiiresakiCodeList)) {
                $parameterList = [];
                foreach ($shiiresakiCodeList as $key => $shiiresakiCode) {
                    $parameter = 'shiiresakiCode_' . str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $shiiresakiCode);
                }
                $sql .= ' AND 店舗使用食材.[仕入先CD] IN (' . implode(',', $parameterList) . ')';
            }
        }

        //--------------------
        // 大分類・中分類
        //--------------------
        if ($criteria['searchKigyoShokuzai_daibunrui']) {
            $sql .= ' AND 店舗使用食材.[大分類CD] = :daibunrui';
            $parameterInfoList->addIntValue('daibunrui', $criteria['searchKigyoShokuzai_daibunrui']);
        }
        if ($criteria['searchKigyoShokuzai_chubunrui']) {
            $sql .= ' AND 店舗使用食材.[中分類CD] = :chubunrui';
            $parameterInfoList->addIntValue('chubunrui', $criteria['searchKigyoShokuzai_chubunrui']);
        }

        //--------------------
        // 食材コード
        //--------------------
        switch ($criteria['searchKigyoShokuzai_codeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['searchKigyoShokuzai_codeFrom'])) {
                    $sql .= ' AND 店舗使用食材.[企業食材CD] = :kigyoShokuzaiCode';
                    $parameterInfoList->addStrValue('kigyoShokuzaiCode', $criteria['searchKigyoShokuzai_codeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                $kigyoShokuzaiCodeList = [];
                if ($this->notEmpty($criteria['searchKigyoShokuzai_codeList'])) {
                    $kigyoShokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['searchKigyoShokuzai_codeList']));
                }
                if ($kigyoShokuzaiCodeList) {
                    $parameterList = [];
                    foreach ($kigyoShokuzaiCodeList as $key => $kigyoShokuzaiCode) {
                        $parameter = 'kigyoShokuzaiCode_' . str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $kigyoShokuzaiCode);
                    }
                    $sql .= ' AND 店舗使用食材.[企業食材CD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['searchKigyoShokuzai_codeFrom'])) {
                    $sql .= ' AND 店舗使用食材.[企業食材CD] LIKE :kigyoShokuzaiCodeLike';
                    $kigyoShokuzaiCodeLike = $this->formatToForwardMatch($criteria['searchKigyoShokuzai_codeFrom']);
                    $parameterInfoList->addStrValue('kigyoShokuzaiCodeLike', $kigyoShokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['searchKigyoShokuzai_codeFrom'])) {
                    $sql .= ' AND 店舗使用食材.[企業食材CD] >= :kigyoShokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('kigyoShokuzaiCodeFrom', $criteria['searchKigyoShokuzai_codeFrom']);
                }
                if ($this->notEmpty($criteria['searchKigyoShokuzai_codeTo'])) {
                    $sql .= ' AND 店舗使用食材.[企業食材CD] <= :kigyoShokuzaiCodeTo';
                    $parameterInfoList->addStrValue('kigyoShokuzaiCodeTo', $criteria['searchKigyoShokuzai_codeTo']);
                }
                break;
        }

        //--------------------
        // 食材名称・規格
        //--------------------
        if ($this->notEmpty($criteria['searchKigyoShokuzai_name'])) {
            $sql .= ' AND (   店舗使用食材.[企業食材名称] like :kigyoShokuzaiName';
            $sql .= '      OR 店舗使用食材.[企業食材ｶﾅ名称] like :kigyoShokuzaiKana)';
            $kigyoShokuzaiNameLike = $this->formatToFuzzySearch($criteria['searchKigyoShokuzai_name']);
            $parameterInfoList->addStrValue('kigyoShokuzaiName', $kigyoShokuzaiNameLike);
            $parameterInfoList->addStrValue('kigyoShokuzaiKana', $kigyoShokuzaiNameLike);
        }
        if ($this->notEmpty($criteria['searchKigyoShokuzai_kikaku'])) {
            $sql .= ' AND 店舗使用食材.[規格] like :kikaku';
            $kikakuLike = $this->formatToFuzzySearch($criteria['searchKigyoShokuzai_kikaku']);
            $parameterInfoList->addStrValue('kikaku', $kikakuLike);
        }

        //--------------------------
        // 発注不可半製品を除外する場合
        //--------------------------
        if ($criteria['excludeHanseihinDisabled']) {
            $sql .= ' AND (店舗使用食材.[半製品区分] = 0 OR 店舗使用食材.[配送区分] = 1 OR 店舗使用食材.[配送部門CD] > 0)';
        }

        //-------------------------------------
        // [M_大分類]が削除された食材を除外する場合
        //-------------------------------------
        if ($criteria['excludeDaibunruiDeleted']) {
            $sql .= <<<SQL_PARTS
 AND EXISTS
(SELECT * FROM [M_大分類] WITH(NOLOCK)
 WHERE [M_大分類].[企業CD] = 店舗使用食材.[企業CD]
 AND [M_大分類].[大分類CD] = 店舗使用食材.[大分類CD]
)
SQL_PARTS;
        }

        //-------------------------------------
        // [削除予定日付]が設定された食材を除外する場合（※デフォルト除外）
        //-------------------------------------
        if (!$criteria['includePlanToDelete']) {
            $sql .= " AND 店舗使用食材.[削除予定日付] = '9999/99/99'";
            $sql .= " AND 店舗使用食材.[業者削除予定日付] = '9999/99/99'";
        }

        //--------------------
        // 取扱食材
        //--------------------
        switch ($criteria['searchKigyoShokuzai_useFilter']) {
            case EnableFilter::ALL:
                //全て（取扱中、および取扱終了の食材なので、取扱開始前の食材は含まない）
                $sql .= " AND ISNULL(店舗使用食材.[取扱開始日], '0000/00/00') <= :useDate";
                $parameterInfoList->addStrValue('useDate', $criteria['useDate']);
                break;
            case EnableFilter::ENABLE:
                //取扱中
                $sql .= " AND ISNULL(店舗使用食材.[取扱開始日], '0000/00/00') <= :useDate_6";
                $sql .= " AND ISNULL(店舗使用食材.[取扱終了日], '9999/99/99') >= :useDate_7";
                $parameterInfoList->addStrValue('useDate_6', $criteria['useDate']);
                $parameterInfoList->addStrValue('useDate_7', $criteria['useDate']);
                break;
            case EnableFilter::DISABLE:
                //取扱終了
                $sql .= " AND ISNULL(店舗使用食材.[取扱終了日], '9999/99/99') < :useDate";
                $parameterInfoList->addStrValue('useDate', $criteria['useDate']);
                break;
        }

        //--------------------
        // オーダーブック登録状況
        //--------------------
        if ($criteria['searchKigyoShokuzai_orderBookFilter'] === ExistsFilter::EXISTS) {
            $sql .= <<<SQL_PARTS
 AND EXISTS
(SELECT * FROM [M_ｵｰﾀﾞﾌﾞｯｸ] WITH(NOLOCK)
 WHERE [M_ｵｰﾀﾞﾌﾞｯｸ].[企業CD] = 店舗使用食材.[企業CD]
   AND [M_ｵｰﾀﾞﾌﾞｯｸ].[店舗CD] = 店舗使用食材.[店舗CD]
   AND [M_ｵｰﾀﾞﾌﾞｯｸ].[食材CD] = 店舗使用食材.[企業食材CD]
)
SQL_PARTS;
        }


        $sql .= <<<SQL_ORDER_BY
 ORDER BY
 店舗使用食材.[企業食材CD]
,店舗使用食材.[規格]
SQL_ORDER_BY;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt;
    }
}
