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
use App\Common\Enum\Food\Master\DenpyoMeisaiInputTargetKubun;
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
 * 「仕入先食材」検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\テキスト型の検索レイヤについて\shiiresakiShokuzai.md
 *
 * ★「仕入先食材」の注意事項：セレクトボックスはサポート無し。
 *
 * @category DataAccessObject
 * @version  Rev 19.4.4   No.18_015 軽減税率対応(s-57) 新規作成 by 吉村
 * @version  Rev 19.6.7   No.18_015 軽減税率対応(s-57) 取得可能項目追加 by 川村
 * @version  Rev 19.8.9   No.18_015 軽減税率対応(s-57) 取得可能項目追加 by 川村
 * @version  Rev 19.9.18  No.18_015 軽減税率対応(s-57) 「disableAddedDelivery」を追加 by 吉村
 * @version  Rev 22.6.1   V2A9-104 食材マスタ自動削除プログラム構築 削除予定食材を非表示とする by 吉村
 * @version  Rev 23.5.30  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 仕入先食材取得SQLの店舗毎単価対応 by 廣瀬
 * @version  Rev 23.12.4  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 帳合用、リベート用のパラメータを追加 by 廣瀬
 * @version  Rev 24.3.27  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 帳合先無しの判定に削除日の考慮を追加 by 廣瀬
 * @version  Rev 24.3.28  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 帳合先ユーザの場合もリベート食材を取得するように修正 by 廣瀬
 * @version  Rev 24.11.6  V2A9-1153 伝票登録で追加食材選択するとアクセス集中のエラーが出る(help-12727) by tamura
 * @version  Rev 24.11.13  V2A9-1065 取扱開始日前の食材が伝票登録されることを防ぐ改修（s-1199） by 伊藤
 * @version  Rev 24.12.5  V2A9-1081 トーホー様買掛案件の追加対応2次（s-1343） by 高柳
 */
class SelectboxShiiresakiShokuzaiDao extends BaseSelectboxDao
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
     * 「仕入先食材」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        店舗・SVRユーザログオン時：未サポート
     *                        共通項目：
     *                        [
     *                        'tenpoKubun'              => '抽出店舗区分',
     *                        'baseDate'                => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'               => '企業CD',
     *                        'tenpoCode'               => '店舗CD',
     *                        'shiiresakiCode'          => '仕入先CD',
     *                        'nouhinDate'              => '納品日',
     *                        'excludeDaibunruiDeleted' => '[M_大分類]が削除された食材を除外する場合1',
     *                        'includePlanToDelete'     => '[削除予定日付]が設定された食材を含める場合1',
     *                        'isRebate'                => '0 or 1（リベート伝票の場合1）',
     *                        'isChoai'                 => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                        'showChoaiSaki'           => '0 or 1（メーカー仕入先で取引の帳合先を表示する必要がある場合1）'
     *                        ]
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
     * 「仕入先食材」セレクトボックス用リストデータ取得処理。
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
     * 「仕入先食材」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               店舗・SVRユーザログオン時：未サポート
     *                               共通項目：
     *                               [
     *                               'tenpoKubun'              => '抽出店舗区分',
     *                               'baseDate'                => '閉店基点日(yyyy/MM/dd)',
     *                               'kigyoCode'               => '企業CD',
     *                               'tenpoCode'               => '店舗CD',
     *                               'shiiresakiCode'          => '仕入先CD',
     *                               'nouhinDate'              => '納品日',
     *                               'excludeDaibunruiDeleted' => '[M_大分類]が削除された食材を除外する場合1',
     *                               'includePlanToDelete'     => '[削除予定日付]が設定された食材を含める場合1',
     *                               'disableAddedDelivery'    => '1:追加配送パターンを参照しない（Addモードのみ有効）',
     *                               'isRebate'                => '0 or 1（リベート伝票の場合1）',
     *                               'isChoai'                 => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                               'showChoaiSaki'           => '0 or 1（メーカー仕入先で取引の帳合先を表示する必要がある場合1）'
     *                               'labelType'               => '返却ラベル形式 name：名称 codeName：（コード）名称',
     *                               'searchShiiresakiShokuzai_daibunrui'                       => '大分類CD',
     *                               'searchShiiresakiShokuzai_chubunrui'                       => '中分類CD',
     *                               'searchShiiresakiShokuzai_codeFrom'                        => '仕入先食材コード(From)',
     *                               'searchShiiresakiShokuzai_codeTo'                          => '仕入先食材コード(To)',
     *                               'searchShiiresakiShokuzai_codeList'                        => '仕入先食材コード(複数)',
     *                               'searchShiiresakiShokuzai_codeMethod'                      => '仕入先食材コード(指定方法)',
     *                               'searchShiiresakiShokuzai_name'                            => '食材名称',
     *                               'searchShiiresakiShokuzai_kikaku'                          => '規格',
     *                               'searchShiiresakiShokuzai_useFilter'                       => '取扱食材',
     *                               'searchShiiresakiShokuzai_shiiresakiDeliveryPattern'       => '仕入先配送ﾊﾟﾀｰﾝCD',
     *                               'searchShiiresakiShokuzai_orderBookFilter'                 => 'オーダーブック登録状況',
     *                               'searchShiiresakiShokuzai_futeikan'                        => '不定貫',
     *                               'searchShiiresakiShokuzai_denpyoMeisaiInputTargetRequired' => '伝票明細入力対象(必須)',
     *                               'searchShiiresakiShokuzai_denpyoMeisaiInputTargetOptional' => '伝票明細入力対象(任意)',
     *                               'searchShiiresakiShokuzai_choaiSaki'                       => '帳合仕入先CD（メーカー仕入先で帳合先を指定する場合）',
     *                               'search'       => '0:検索、1:ページ遷移',
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //条件のデフォルト値をマージ
        $criteria += ['labelType' => 'name'];

        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //ページ制御取得
        $pagingData = $stmt->selectPageData($pagingData);

        //呼び出し元への返却用データ作成
        $data = [];
        foreach ($pagingData->data as $row) {
            $row['record-value'] = $row['業者食材CD'];
            switch ($criteria['labelType']) {
                case 'codeName':
                    $row['record-text'] = '（' . $row['業者食材CD'] . '）' . $row['業者食材名称'];
                    break;
                case 'codeNameKikaku':
                    $row['record-text'] = '（' . $row['業者食材CD'] . '）' . $row['業者食材名称'] . ($row['規格'] ? ' 【' . $row['規格'] . '】' : '');
                    break;
                default:
                    $row['record-text'] = $row['業者食材名称'];
            }
            $data[] = $row;
        }
        $pagingData->data = $data;
        return $pagingData;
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
     *                         店舗・SVRユーザログオン時：未サポート
     *                         共通項目：
     *                         [
     *                         'tenpoKubun'              => '抽出店舗区分',
     *                         'baseDate'                => '閉店基点日(yyyy/MM/dd)',
     *                         'kigyoCode'               => '企業CD',
     *                         'tenpoCode'               => '店舗CD',
     *                         'shiiresakiCode'          => '仕入先CD',
     *                         'nouhinDate'              => '納品日',
     *                         'excludeDaibunruiDeleted' => '[M_大分類]が削除された食材を除外する場合1',
     *                         'includePlanToDelete'     => '[削除予定日付]が設定された食材を含める場合1',
     *                         'disableAddedDelivery'    => '1:追加配送パターンを参照しない（Addモードのみ有効）',
     *                         'isRebate'                => '0 or 1（リベート伝票の場合1）',
     *                         'isChoai'                 => '0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                         'showChoaiSaki'           => '0 or 1（メーカー仕入先で取引の帳合先を表示する必要がある場合1）'
     *                         'searchShiiresakiShokuzai_daibunrui'                       => '大分類CD',
     *                         'searchShiiresakiShokuzai_chubunrui'                       => '中分類CD',
     *                         'searchShiiresakiShokuzai_codeFrom'                        => '仕入先食材コード(From)',
     *                         'searchShiiresakiShokuzai_codeTo'                          => '仕入先食材コード(To)',
     *                         'searchShiiresakiShokuzai_codeList'                        => '仕入先食材コード(複数)',
     *                         'searchShiiresakiShokuzai_codeMethod'                      => '仕入先食材コード(指定方法)',
     *                         'searchShiiresakiShokuzai_name'                            => '食材名称',
     *                         'searchShiiresakiShokuzai_kikaku'                          => '規格',
     *                         'searchShiiresakiShokuzai_useFilter'                       => '取扱食材',
     *                         'searchShiiresakiShokuzai_shiiresakiDeliveryPattern'       => '仕入先配送ﾊﾟﾀｰﾝCD',
     *                         'searchShiiresakiShokuzai_orderBookFilter'                 => 'オーダーブック登録状況',
     *                         'searchShiiresakiShokuzai_futeikan'                        => '不定貫',
     *                         'searchShiiresakiShokuzai_denpyoMeisaiInputTargetRequired' => '伝票明細入力対象(必須)',
     *                         'searchShiiresakiShokuzai_denpyoMeisaiInputTargetOptional' => '伝票明細入力対象(任意)',
     *                         'searchShiiresakiShokuzai_choaiSaki'                       => '帳合仕入先CD（メーカー仕入先で帳合先を指定する場合）',
     *                         ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        $aspitSession = $this->getAspitSession();
        //条件のデフォルト値をマージ
        $criteria += [
            'tenpoKubun'                                               => TenpoKubun::ALL,
            'baseDate'                                                 => '',
            'kigyoCode'                                                => '',
            'tenpoCode'                                                => '',
            'shiiresakiCode'                                           => '',
            'nouhinDate'                                               => date_create('today')->format(DateTimeUtility::DATE),
            'excludeDaibunruiDeleted'                                  => '',
            'includePlanToDelete'                                      => '',
            'disableAddedDelivery'                                     => false,
            'isRebate'                                                 => 0,
            'isChoai'                                                  => 0,
            'showChoaiSaki'                                            => 0,
            'searchShiiresakiShokuzai_daibunrui'                       => '',
            'searchShiiresakiShokuzai_chubunrui'                       => '',
            'searchShiiresakiShokuzai_codeFrom'                        => '',
            'searchShiiresakiShokuzai_codeTo'                          => '',
            'searchShiiresakiShokuzai_codeList'                        => '',
            'searchShiiresakiShokuzai_codeMethod'                      => '',
            'searchShiiresakiShokuzai_name'                            => '',
            'searchShiiresakiShokuzai_kikaku'                          => '',
            'searchShiiresakiShokuzai_useFilter'                       => '',
            'searchShiiresakiShokuzai_shiiresakiDeliveryPattern'       => '',
            'searchShiiresakiShokuzai_orderBookFilter'                 => '',
            'searchShiiresakiShokuzai_futeikan'                        => '',
            'searchShiiresakiShokuzai_denpyoMeisaiInputTargetRequired' => '',
            'searchShiiresakiShokuzai_denpyoMeisaiInputTargetOptional' => '',
            'searchShiiresakiShokuzai_choaiSaki'                       => '0',
        ];

        if (array_key_exists('callback', $criteria)) {
            //利用可否確認（addモード）
            switch ($aspitSession->workUserType()) {
                case UserType::HONBU:
                    $criteria['kigyoCode'] = $aspitSession->workComCode();
                    break;

                case UserType::SHIIRE:
                    if ($criteria['isChoai']) {
                        $criteria['searchShiiresakiShokuzai_choaiSaki'] = $aspitSession->workComCode();
                    } else {
                        $criteria['shiiresakiCode'] = $aspitSession->workComCode();
                    }
                    break;
            }
            switch ($aspitSession->workUserType()) {
                case UserType::HONBU:
                case UserType::SHIIRE:
                    if ($criteria['kigyoCode'] && $criteria['tenpoCode'] && $criteria['shiiresakiCode']) {
                        //OK
                    } else {
                        //企業、店舗、仕入先それぞれの単一特定必須
                        throw new AspitUnexpectedException();
                    }
                    break;
                default:
                    //他（管理者・店舗・SVR・メーカー）はサポート無し
                    throw new AspitUnexpectedException();
            }
            return $this->createStatement_addMode($criteria);
        } else {
            //利用可否確認（choiceモード）
            switch ($aspitSession->workUserType()) {
                case UserType::SHIIRE:
                    if ($criteria['kigyoCode']) {
                        //OK
                        $criteria['shiiresakiCode'] = $aspitSession->workComCode();
                    } else {
                        //企業の単一特定必須
                        throw new AspitUnexpectedException();
                    }
                    break;
                default:
                    //他（管理者・企業・メーカー）はサポート無し
                    throw new AspitUnexpectedException();
            }
            return $this->createStatement_choiceMode($criteria);
        }
    }

    /**
     * プリペアドステートメントの作成処理（addモード）。
     *
     * メモ：伝票追加時は単価として適用可能な項目の判断のため、以下の項目の取得が必要。
     *
     * ○現在のマスタ値系項目
     * ・本部売価
     * ・店舗売価
     *
     * ○本部単価系項目
     * ・本部旧売価
     * ・本部新売価
     * ・業者本部旧売価
     * ・業者本部新売価
     * ・前回本部旧売価
     * ・前回本部新売価
     * ・業者前回本部旧売価
     * ・業者前回本部新売価
     *
     * ○店舗単価適用区分系項目
     * ・店舗旧単価適用区分
     * ・店舗新単価適用区分
     * ・業者店舗旧単価適用区分
     * ・業者店舗新単価適用区分
     *
     * ○店舗単価系項目
     * ・元店舗旧売価（[M_業者企業食材].[店舗旧売価]）
     * ・元店舗新売価（[M_業者企業食材].[店舗新売価]）
     * ・業者店舗旧売価
     * ・業者店舗新売価
     * ・前回店舗旧売価
     * ・前回店舗新売価
     * ・業者前回店舗旧売価
     * ・業者前回店舗新売価
     *
     * ○M_店舗仕入単価設定関連項目
     * ・VM単価の使用判断
     * ・UP率（VM_店舗仕入単価設定）
     * ・UP額（VM_店舗仕入単価設定）
     * ・端数処理区分（VM_店舗仕入単価端数設定）
     * ・端数桁数（VM_店舗仕入単価端数設定）
     *
     * ○店舗単価の本部単価連動用項目
     * ・店舗売価_本部単価連動用（元店舗旧売価と元店舗新売価の新旧判断項目）
     * ・店舗単価適用区分_本部単価連動用（店舗旧単価適用区分と店舗新単価適用区分）
     *
     * メモ：本部単価系の項目はそのまま使えるとして、店舗単価の取得は、
     * JS関数「aspit.calculateTenpoTanka()」で計算すること。
     *
     * @param array $criteria 検索条件
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement_addMode(array $criteria): AspitStatement
    {
        //SQL構築
        /** @noinspection SqlConstantExpression */
        $sql = <<<SQL
SELECT 店舗使用食材.[企業食材CD]
      ,店舗使用食材.[企業食材名称]
      ,店舗使用食材.[食材ID]
      ,店舗使用食材.[業者食材CD]
      ,店舗使用食材.[業者食材名称]
      ,店舗使用食材.[規格]
      ,店舗使用食材.[取扱開始日]
      ,店舗使用食材.[取扱終了日]
      ,店舗使用食材.[発注入数]
      ,店舗使用食材.[発注単位]
      ,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 店舗使用食材.[発注単位]) AS 発注単位名称
      ,店舗使用食材.[単価単位]
      ,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 店舗使用食材.[単価単位]) AS 単価単位名称
      ,店舗使用食材.[消費税区分]
      ,CASE WHEN ISNULL(店舗使用食材.[新消費税区分開始日], '9999/99/99') > :nouhinDate_01
            THEN 店舗使用食材.[消費税区分]
            ELSE 店舗使用食材.[新消費税区分]
       END AS 消費税区分_新旧判断用
      ,店舗使用食材.[消費税率区分]
      ,店舗使用食材.[諸口区分]
      ,店舗使用食材.[相場品区分]
      ,店舗使用食材.[伝票明細入力対象区分]
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_011 AND :nouhinDate_perTenpo_012 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[本部旧売価_店舗毎]
            ELSE 店舗使用食材.[本部旧売価]
       END AS 本部旧売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_021 AND :nouhinDate_perTenpo_022 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[本部新売価_店舗毎]
            ELSE 店舗使用食材.[本部新売価]
       END AS 本部新売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_031 AND :nouhinDate_perTenpo_032 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[業者本部旧売価_店舗毎]
            ELSE 店舗使用食材.[業者本部旧売価]
       END AS 業者本部旧売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_041 AND :nouhinDate_perTenpo_042 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[業者本部新売価_店舗毎]
            ELSE 店舗使用食材.[業者本部新売価]
       END AS 業者本部新売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_051 AND :nouhinDate_perTenpo_052 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[前回本部旧売価_店舗毎]
            ELSE 店舗使用食材.[前回本部旧売価]
       END AS 前回本部旧売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_061 AND :nouhinDate_perTenpo_062 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[前回本部新売価_店舗毎]
            ELSE 店舗使用食材.[前回本部新売価]
       END AS 前回本部新売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_071 AND :nouhinDate_perTenpo_072 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[業者前回本部旧売価_店舗毎]
            ELSE 店舗使用食材.[業者前回本部旧売価]
       END AS 業者前回本部旧売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_081 AND :nouhinDate_perTenpo_082 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[業者前回本部新売価_店舗毎]
            ELSE 店舗使用食材.[業者前回本部新売価]
       END AS 業者前回本部新売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_091 AND :nouhinDate_perTenpo_092 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[店舗旧単価適用区分_店舗毎]
            ELSE 店舗使用食材.[店舗旧単価適用区分]
       END AS 店舗旧単価適用区分
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_101 AND :nouhinDate_perTenpo_102 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[店舗新単価適用区分_店舗毎]
            ELSE 店舗使用食材.[店舗新単価適用区分]
       END AS 店舗新単価適用区分
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_111 AND :nouhinDate_perTenpo_112 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[業者店舗旧単価適用区分_店舗毎]
            ELSE 店舗使用食材.[業者店舗旧単価適用区分]
       END AS 業者店舗旧単価適用区分
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_121 AND :nouhinDate_perTenpo_122 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[業者店舗新単価適用区分_店舗毎]
            ELSE 店舗使用食材.[業者店舗新単価適用区分]
       END AS 業者店舗新単価適用区分
      ,店舗使用食材.[元店舗旧売価]
      ,店舗使用食材.[元店舗新売価]
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_131 AND :nouhinDate_perTenpo_132 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[業者店舗旧売価_店舗毎]
            ELSE 店舗使用食材.[業者店舗旧売価]
       END AS 業者店舗旧売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_141 AND :nouhinDate_perTenpo_142 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[業者店舗新売価_店舗毎]
            ELSE 店舗使用食材.[業者店舗新売価]
       END AS 業者店舗新売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_151 AND :nouhinDate_perTenpo_152 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[前回店舗旧売価_店舗毎]
            ELSE 店舗使用食材.[前回店舗旧売価]
       END AS 前回店舗旧売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_161 AND :nouhinDate_perTenpo_162 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[前回店舗新売価_店舗毎]
            ELSE 店舗使用食材.[前回店舗新売価]
       END AS 前回店舗新売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_171 AND :nouhinDate_perTenpo_172 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[業者前回店舗旧売価_店舗毎]
            ELSE 店舗使用食材.[業者前回店舗旧売価]
       END AS 業者前回店舗旧売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_181 AND :nouhinDate_perTenpo_182 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗使用食材.[業者前回店舗新売価_店舗毎]
            ELSE 店舗使用食材.[業者前回店舗新売価]
       END AS 業者前回店舗新売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_191 AND :nouhinDate_perTenpo_192 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 本部売価_店舗毎
            ELSE 店舗使用食材.[本部売価]
       END AS 本部売価
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_201 AND :nouhinDate_perTenpo_202 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN 店舗売価_店舗毎
            ELSE 店舗使用食材.[店舗売価]
       END AS 店舗売価
      ,ISNULL(店舗使用食材.[UP率], 0) AS UP率
      ,ISNULL(店舗使用食材.[UP額], 0) AS UP額
      ,ISNULL(店舗使用食材.[端数処理区分], 2) AS 端数処理区分
      ,ISNULL(店舗使用食材.[端数桁数], 3) AS 端数桁数
      ,店舗使用食材.[VM単価の使用判断]
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_211 AND :nouhinDate_perTenpo_212 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN CASE WHEN ISNULL(店舗使用食材.[新単価開始日_店舗毎], '9999/99/99') > :nouhinDate_08
                      THEN 店舗使用食材.[店舗旧売価_店舗毎]
                      ELSE 店舗使用食材.[店舗新売価_店舗毎]
                 END
            ELSE CASE WHEN ISNULL(店舗使用食材.[新単価開始日], '9999/99/99') > :nouhinDate_02
                      THEN 店舗使用食材.[元店舗旧売価]
                      ELSE 店舗使用食材.[元店舗新売価]
                 END
       END AS 店舗売価_本部単価連動用
      ,CASE WHEN 店舗使用食材.[店舗毎単価使用区分] = 1 AND ISNULL(店舗使用食材.[適用開始日_店舗毎], '') <> ''
       AND 店舗使用食材.[適用開始日_店舗毎] <= :nouhinDate_perTenpo_221 AND :nouhinDate_perTenpo_222 <= 店舗使用食材.[適用終了日_店舗毎]
            THEN CASE WHEN ISNULL(店舗使用食材.[新単価開始日_店舗毎], '9999/99/99') > :nouhinDate_09
                      THEN 店舗使用食材.[店舗旧単価適用区分_店舗毎]
                      ELSE 店舗使用食材.[店舗新単価適用区分_店舗毎]
                 END
            ELSE CASE WHEN ISNULL(店舗使用食材.[新単価開始日], '9999/99/99') > :nouhinDate_03
                      THEN 店舗使用食材.[店舗旧単価適用区分]
                      ELSE 店舗使用食材.[店舗新単価適用区分]
                 END
       END AS 店舗単価適用区分_本部単価連動用
      ,CASE WHEN [M_企業仕入先].[店舗仕入単価設定区分] = 1
       THEN 0
       ELSE (CASE WHEN 店舗使用食材.[FC区分] = 1 THEN 1 ELSE 0 END)
       END AS 店舗単価表示可否
      ,[M_科目].[科目CD]
      ,[M_科目].[科目名称]
      ,帳合先.[帳合先CD]
      ,帳合先.[帳合先名称]
  FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD, '' AS 企業食材CD, '' AS 開始日, '' AS 終了日, 0 AS FC区分, '' AS 企業食材名称, 0 AS 大分類CD, 0 AS 食材ID, 0 AS 仕入先CD, 0 AS 配送部門CD, '' AS 業者食材CD, '' AS 業者食材名称, '' AS 規格, '' AS 取扱開始日, '' AS 取扱終了日, 0 AS 業者本部旧売価, 0 AS 業者本部新売価, 0 AS 業者店舗旧売価, 0 AS 業者店舗新売価, 0 AS 業者前回本部旧売価, 0 AS 業者前回本部新売価, 0 AS 業者前回店舗旧売価, 0 AS 業者前回店舗新売価, 0 AS 業者店舗旧単価適用区分, 0 AS 業者店舗新単価適用区分, '' AS 新単価開始日, 0 AS 本部旧売価, 0 AS 本部新売価, 0 AS 店舗旧売価, 0 AS 店舗新売価, 0 AS 店舗旧単価適用区分, 0 AS 店舗新単価適用区分, 0 AS 前回本部旧売価, 0 AS 前回本部新売価, 0 AS 前回店舗旧売価, 0 AS 前回店舗新売価, 0 AS 発注入数, 0 AS 発注単位, 0 AS 元店舗旧売価, 0 AS 元店舗新売価, 0 AS 単価単位, 0 AS 消費税区分, 0 AS 新消費税区分, '' AS 新消費税区分開始日, 0 AS 消費税率区分, 0 AS 諸口区分, 0 AS 相場品区分, 0 AS 伝票明細入力対象区分, 0 AS 本部売価, 0 AS 店舗売価, 0 AS UP率, 0 AS UP額, 0 AS 端数処理区分, 0 AS 端数桁数, 0 AS VM単価の使用判断, 0 AS 店舗毎単価使用区分, '' AS 適用開始日_店舗毎, '' AS 適用終了日_店舗毎, 0 AS 本部旧売価_店舗毎, 0 AS 本部新売価_店舗毎, 0 AS 業者本部旧売価_店舗毎, 0 AS 業者本部新売価_店舗毎, 0 AS 前回本部旧売価_店舗毎, 0 AS 前回本部新売価_店舗毎, 0 AS 業者前回本部旧売価_店舗毎, 0 AS 業者前回本部新売価_店舗毎, 0 AS 店舗旧単価適用区分_店舗毎, 0 AS 店舗新単価適用区分_店舗毎, 0 AS 業者店舗旧単価適用区分_店舗毎, 0 AS 業者店舗新単価適用区分_店舗毎, 0 AS 業者店舗旧売価_店舗毎, 0 AS 業者店舗新売価_店舗毎, 0 AS 前回店舗旧売価_店舗毎, 0 AS 前回店舗新売価_店舗毎, 0 AS 業者前回店舗旧売価_店舗毎, 0 AS 業者前回店舗新売価_店舗毎, '' AS 新単価開始日_店舗毎, 0 AS 店舗旧売価_店舗毎, 0 AS 店舗新売価_店舗毎, 0 AS 本部売価_店舗毎, 0 AS 店舗売価_店舗毎) AS 店舗使用食材
  LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD] = 店舗使用食材.企業CD
   AND [M_企業仕入先].[仕入先CD] = 店舗使用食材.仕入先CD
  LEFT JOIN [M_単位] AS M_在庫単位 WITH(NOLOCK)
    ON M_在庫単位.[単位CD] = 店舗使用食材.[単価単位]
  LEFT JOIN [M_単位] AS M_発注単位 WITH(NOLOCK)
    ON M_発注単位.[単位CD] = 店舗使用食材.[発注単位]
  LEFT JOIN [M_大分類] WITH(NOLOCK)
    ON [M_大分類].[企業CD]   = 店舗使用食材.[企業CD]
   AND [M_大分類].[大分類CD] = 店舗使用食材.[大分類CD]
  LEFT JOIN [M_科目] WITH(NOLOCK)
    ON [M_科目].[企業CD] = 店舗使用食材.[企業CD]
   AND [M_科目].[科目CD] = [M_大分類].[科目CD]
  LEFT JOIN (SELECT 0 AS 食材ID, 0 AS 店舗CD, 0 AS 帳合先CD, '' AS 帳合先名称, '' AS 削除日_受注仕入先) AS 帳合先
    ON 帳合先.[食材ID] = 店舗使用食材.[食材ID]
   AND 帳合先.[店舗CD] = 店舗使用食材.[店舗CD]
   AND 帳合先.[削除日_受注仕入先] > :nouhinDate_11
  CROSS JOIN (SELECT :nouhinDate_10 AS 基準日) AS 基準日
 WHERE 店舗使用食材.[企業CD]     = :kigyoCode
   AND 店舗使用食材.[店舗CD]     = :tenpoCode
   AND 店舗使用食材.[仕入先CD]   = :shiiresakiCode
   AND 店舗使用食材.[開始日]     <= :nouhinDate_04
   AND 店舗使用食材.[終了日]     >  :nouhinDate_05
   AND 店舗使用食材.[配送部門CD] = 0
   AND EXISTS
       (SELECT * FROM [M_業者企業食材] WITH(NOLOCK)
         WHERE [M_業者企業食材].[企業CD] = 店舗使用食材.[企業CD]
           AND [M_業者企業食材].[業者CD] = 店舗使用食材.[仕入先CD]
           AND [M_業者企業食材].[業者食材CD] = 店舗使用食材.[業者食材CD]
       )
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyoCode']);
        $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpoCode']);
        $parameterInfoList->addIntValue('shiiresakiCode', $criteria['shiiresakiCode']);
        $parameterInfoList->addStrValue('nouhinDate_01', $criteria['nouhinDate']);
        $parameterInfoList->addStrValue('nouhinDate_02', $criteria['nouhinDate']);
        $parameterInfoList->addStrValue('nouhinDate_03', $criteria['nouhinDate']);
        $parameterInfoList->addStrValue('nouhinDate_04', $criteria['nouhinDate']);
        $parameterInfoList->addStrValue('nouhinDate_05', $criteria['nouhinDate']);
        $parameterInfoList->addStrValue('nouhinDate_08', $criteria['nouhinDate']);
        $parameterInfoList->addStrValue('nouhinDate_09', $criteria['nouhinDate']);
        $parameterInfoList->addStrValue('nouhinDate_10', $criteria['nouhinDate']);
        $parameterInfoList->addStrValue('nouhinDate_11', $criteria['nouhinDate']);

        // 店舗毎単価適用期間の判定用パラメータのバインド（FromTo2件 * 22項目）
        for ($i = 1; $i <= 22; $i++) {
            $header = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            $parameterInfoList->addStrValue('nouhinDate_perTenpo_' . $header . '1', $criteria['nouhinDate']);
            $parameterInfoList->addStrValue('nouhinDate_perTenpo_' . $header . '2', $criteria['nouhinDate']);
        }

        $search = "SELECT 0 AS 企業CD, 0 AS 店舗CD, '' AS 企業食材CD, '' AS 開始日, '' AS 終了日, 0 AS FC区分, '' AS 企業食材名称, 0 AS 大分類CD, 0 AS 食材ID, 0 AS 仕入先CD, 0 AS 配送部門CD, '' AS 業者食材CD, '' AS 業者食材名称, '' AS 規格, '' AS 取扱開始日, '' AS 取扱終了日, 0 AS 業者本部旧売価, 0 AS 業者本部新売価, 0 AS 業者店舗旧売価, 0 AS 業者店舗新売価, 0 AS 業者前回本部旧売価, 0 AS 業者前回本部新売価, 0 AS 業者前回店舗旧売価, 0 AS 業者前回店舗新売価, 0 AS 業者店舗旧単価適用区分, 0 AS 業者店舗新単価適用区分, '' AS 新単価開始日, 0 AS 本部旧売価, 0 AS 本部新売価, 0 AS 店舗旧売価, 0 AS 店舗新売価, 0 AS 店舗旧単価適用区分, 0 AS 店舗新単価適用区分, 0 AS 前回本部旧売価, 0 AS 前回本部新売価, 0 AS 前回店舗旧売価, 0 AS 前回店舗新売価, 0 AS 発注入数, 0 AS 発注単位, 0 AS 元店舗旧売価, 0 AS 元店舗新売価, 0 AS 単価単位, 0 AS 消費税区分, 0 AS 新消費税区分, '' AS 新消費税区分開始日, 0 AS 消費税率区分, 0 AS 諸口区分, 0 AS 相場品区分, 0 AS 伝票明細入力対象区分, 0 AS 本部売価, 0 AS 店舗売価, 0 AS UP率, 0 AS UP額, 0 AS 端数処理区分, 0 AS 端数桁数, 0 AS VM単価の使用判断, 0 AS 店舗毎単価使用区分, '' AS 適用開始日_店舗毎, '' AS 適用終了日_店舗毎, 0 AS 本部旧売価_店舗毎, 0 AS 本部新売価_店舗毎, 0 AS 業者本部旧売価_店舗毎, 0 AS 業者本部新売価_店舗毎, 0 AS 前回本部旧売価_店舗毎, 0 AS 前回本部新売価_店舗毎, 0 AS 業者前回本部旧売価_店舗毎, 0 AS 業者前回本部新売価_店舗毎, 0 AS 店舗旧単価適用区分_店舗毎, 0 AS 店舗新単価適用区分_店舗毎, 0 AS 業者店舗旧単価適用区分_店舗毎, 0 AS 業者店舗新単価適用区分_店舗毎, 0 AS 業者店舗旧売価_店舗毎, 0 AS 業者店舗新売価_店舗毎, 0 AS 前回店舗旧売価_店舗毎, 0 AS 前回店舗新売価_店舗毎, 0 AS 業者前回店舗旧売価_店舗毎, 0 AS 業者前回店舗新売価_店舗毎, '' AS 新単価開始日_店舗毎, 0 AS 店舗旧売価_店舗毎, 0 AS 店舗新売価_店舗毎, 0 AS 本部売価_店舗毎, 0 AS 店舗売価_店舗毎";
        $option = [
            'kigyo'                => true,
            'shiiresaki'           => true,
            'deliveryPatten'       => $criteria['searchShiiresakiShokuzai_shiiresakiDeliveryPattern'] !== '',
            'baika'                => true,
            'hacchuAmountLimit'    => false,
            'perTenpo'             => true,
            'disableAddedDelivery' => $criteria['disableAddedDelivery'],
        ];
        $replace = $this->getTenpoUsableShokuzaiSubQuery($criteria['kigyoCode'], $criteria['tenpoCode'], $option);
        $sql = str_replace($search, $replace, $sql);
        $existsList = $this->getExistsList($criteria['kigyoCode'], $criteria['tenpoCode'], $option);
        $sql = str_replace('本部売価_店舗毎', $this->getHonbuBaikaPerTenpo($existsList), $sql);
        $sql = str_replace('店舗売価_店舗毎', $this->getTenpoBaikaPerTenpo($existsList), $sql);

        //帳合先CD、帳合先名称の取得
        if ($criteria['isChoai'] || $criteria['showChoaiSaki']) {
            $search = "SELECT 0 AS 食材ID, 0 AS 店舗CD, 0 AS 帳合先CD, '' AS 帳合先名称, '' AS 削除日_受注仕入先";
            $replace = <<<SQL_PARTS
 SELECT [M_ﾄｰﾎｰ食材店舗帳合先関連].[食材ID]
      , [M_ﾄｰﾎｰ食材店舗帳合先関連].[店舗CD]
      , [M_ﾄｰﾎｰ食材店舗帳合先関連].[帳合先CD]
      , [M_仕入先].[仕入先略称] AS 帳合先名称
      , [M_ﾄｰﾎｰ食材店舗帳合先関連].[削除日_受注仕入先]
 FROM [M_ﾄｰﾎｰ食材店舗帳合先関連]
 LEFT JOIN [M_仕入先]
 ON [M_ﾄｰﾎｰ食材店舗帳合先関連].[帳合先CD] = [M_仕入先].[仕入先CD]
SQL_PARTS;
            $sql = str_replace($search, $replace, $sql);
        }

        //大分類CD
        if ($criteria['searchShiiresakiShokuzai_daibunrui']) {
            $sql .= ' AND 店舗使用食材.[大分類CD] = :daibunruiCode ';
            $parameterInfoList->addIntValue('daibunruiCode', $criteria['searchShiiresakiShokuzai_daibunrui']);
        }
        //中分類CD
        if ($criteria['searchShiiresakiShokuzai_chubunrui']) {
            $sql .= ' AND 店舗使用食材.[中分類CD] = :chubunruiCode ';
            $parameterInfoList->addIntValue('chubunruiCode', $criteria['searchShiiresakiShokuzai_chubunrui']);
        }
        //食材コード
        switch ($criteria['searchShiiresakiShokuzai_codeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['searchShiiresakiShokuzai_codeFrom'])) {
                    $sql .= ' AND 店舗使用食材.[業者食材CD] = :gyoshaShokuzaiCode';
                    $parameterInfoList->addStrValue('gyoshaShokuzaiCode', $criteria['searchShiiresakiShokuzai_codeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                $gyoshaShokuzaiCodeList = [];
                if ($this->notEmpty($criteria['searchShiiresakiShokuzai_codeList'])) {
                    $gyoshaShokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['searchShiiresakiShokuzai_codeList']));
                }
                if ($gyoshaShokuzaiCodeList) {
                    $parameterList = [];
                    foreach ($gyoshaShokuzaiCodeList as $key => $gyoshaShokuzaiCode) {
                        $parameter = 'gyoshaShokuzaiCode_' . str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $gyoshaShokuzaiCode);
                    }
                    $sql .= ' AND 店舗使用食材.[業者食材CD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['searchShiiresakiShokuzai_codeFrom'])) {
                    $sql .= ' AND 店舗使用食材.[業者食材CD] LIKE :gyoshaShokuzaiCodeLike';
                    $gyoshaShokuzaiCodeLike = $this->formatToForwardMatch($criteria['searchShiiresakiShokuzai_codeFrom']);
                    $parameterInfoList->addStrValue('gyoshaShokuzaiCodeLike', $gyoshaShokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['searchShiiresakiShokuzai_codeFrom'])) {
                    $sql .= ' AND 店舗使用食材.[業者食材CD] >= :gyoshaShokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('gyoshaShokuzaiCodeFrom', $criteria['searchShiiresakiShokuzai_codeFrom']);
                }
                if ($this->notEmpty($criteria['searchShiiresakiShokuzai_codeTo'])) {
                    $sql .= ' AND 店舗使用食材.[業者食材CD] <= :gyoshaShokuzaiCodeTo';
                    $parameterInfoList->addStrValue('gyoshaShokuzaiCodeTo', $criteria['searchShiiresakiShokuzai_codeTo']);
                }
                break;
        }
        //食材名称
        if ($criteria['searchShiiresakiShokuzai_name']) {
            $sql .= ' AND (   店舗使用食材.[業者食材名称]   LIKE :gyoshaShokuzaiName ';
            $sql .= '      OR 店舗使用食材.[業者食材ｶﾅ名称] LIKE :gyoshaShokuzaiKana) ';
            $gyoshaShokuzaiNameLike = $this->formatToFuzzySearch($criteria['searchShiiresakiShokuzai_name']);
            $parameterInfoList->addStrValue('gyoshaShokuzaiName', $gyoshaShokuzaiNameLike);
            $parameterInfoList->addStrValue('gyoshaShokuzaiKana', $gyoshaShokuzaiNameLike);
        }
        //規格
        if ($criteria['searchShiiresakiShokuzai_kikaku']) {
            $sql .= ' AND 店舗使用食材.[規格] LIKE :gyoshaShokuzaiKikaku ';
            $parameterInfoList->addStrValue('gyoshaShokuzaiKikaku', $this->formatToFuzzySearch($criteria['searchShiiresakiShokuzai_kikaku']));
        }
        //取扱食材
        switch ($criteria['searchShiiresakiShokuzai_useFilter']) {
            case EnableFilter::ALL:
                //全て（取扱中、および取扱終了の食材なので、取扱開始前の食材は含まない）
                $sql .= " AND ISNULL(店舗使用食材.[取扱開始日], '0000/00/00') <= :nouhinDate_06";
                $parameterInfoList->addStrValue('nouhinDate_06', $criteria['nouhinDate']);
                break;
            case EnableFilter::ENABLE:
                //取扱中
                $sql .= " AND ISNULL(店舗使用食材.[取扱開始日], '0000/00/00') <= :nouhinDate_06";
                $sql .= " AND ISNULL(店舗使用食材.[取扱終了日], '9999/99/99') >= :nouhinDate_07";
                $parameterInfoList->addStrValue('nouhinDate_06', $criteria['nouhinDate']);
                $parameterInfoList->addStrValue('nouhinDate_07', $criteria['nouhinDate']);
                break;
            case EnableFilter::DISABLE:
                //取扱終了
                $sql .= " AND ISNULL(店舗使用食材.[取扱終了日], '9999/99/99') < :nouhinDate_06";
                $parameterInfoList->addStrValue('nouhinDate_06', $criteria['nouhinDate']);
                break;
        }
        //配送パターン
        if ($criteria['searchShiiresakiShokuzai_shiiresakiDeliveryPattern'] !== '') {
            $sql .= ' AND 店舗使用食材.[配送ﾊﾟﾀｰﾝCD] = :shiiresakiDeliveryPattern ';
            $parameterInfoList->addIntValue('shiiresakiDeliveryPattern', $criteria['searchShiiresakiShokuzai_shiiresakiDeliveryPattern']);
        }
        //オーダーブック登録状況
        if ($criteria['searchShiiresakiShokuzai_orderBookFilter'] === ExistsFilter::EXISTS) {
            $sql .= <<<SQL_PARTS
 AND EXISTS
(SELECT * FROM [M_ｵｰﾀﾞﾌﾞｯｸ] WITH(NOLOCK)
  WHERE [M_ｵｰﾀﾞﾌﾞｯｸ].[企業CD] = 店舗使用食材.[企業CD]
    AND [M_ｵｰﾀﾞﾌﾞｯｸ].[店舗CD] = 店舗使用食材.[店舗CD]
    AND [M_ｵｰﾀﾞﾌﾞｯｸ].[食材CD] = 店舗使用食材.[企業食材CD]
)
SQL_PARTS;
        }
        //不定貫
        if ($criteria['searchShiiresakiShokuzai_futeikan']) {
            $sql .= ' AND 店舗使用食材.[不定貫対象区分] = 1 ';
        }
        // 伝票明細入力対象（必須・任意）
        $denpyoMeisaiInputTargetList = [];
        if ($criteria['searchShiiresakiShokuzai_denpyoMeisaiInputTargetRequired']) {
            $denpyoMeisaiInputTargetList[] = DenpyoMeisaiInputTargetKubun::REQUIRED;
        }
        if ($criteria['searchShiiresakiShokuzai_denpyoMeisaiInputTargetOptional']) {
            $denpyoMeisaiInputTargetList[] = DenpyoMeisaiInputTargetKubun::OPTIONAL;
        }
        if ($denpyoMeisaiInputTargetList) {
            $sql .= ' AND 店舗使用食材.[伝票明細入力対象区分] IN (' . implode(',', $denpyoMeisaiInputTargetList) . ')';
        }
        // [M_大分類]が削除された食材を除外する場合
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

        //帳合先
        if ($criteria['isChoai']) {
            if ($criteria['isRebate']) {
                $sql .= <<<SQL_PARTS
 AND EXISTS (SELECT * FROM [M_ﾄｰﾎｰﾘﾍﾞｰﾄ食材] WITH(NOLOCK) WHERE [M_ﾄｰﾎｰﾘﾍﾞｰﾄ食材].食材ID = 店舗使用食材.[食材ID] )
 AND (EXISTS
(SELECT * FROM [M_ﾄｰﾎｰ食材店舗帳合先関連] WITH(NOLOCK)
  WHERE [M_ﾄｰﾎｰ食材店舗帳合先関連].[食材ID] = 店舗使用食材.[食材ID]
  AND [M_ﾄｰﾎｰ食材店舗帳合先関連].[店舗CD] = 店舗使用食材.[店舗CD]
  AND [M_ﾄｰﾎｰ食材店舗帳合先関連].[帳合先CD] = :choaiSakiCode
  AND [M_ﾄｰﾎｰ食材店舗帳合先関連].[削除日_帳合仕入先] > :nouhinDate_choai
)
 OR EXISTS
(SELECT * FROM [M_ﾄｰﾎｰﾘﾍﾞｰﾄ食材] WITH(NOLOCK)
  WHERE [M_ﾄｰﾎｰﾘﾍﾞｰﾄ食材].[食材ID] = 店舗使用食材.[食材ID]
))
SQL_PARTS;
            } else {
                $sql .= <<<SQL_PARTS
 AND NOT EXISTS (SELECT * FROM [M_ﾄｰﾎｰﾘﾍﾞｰﾄ食材] WITH(NOLOCK) WHERE [M_ﾄｰﾎｰﾘﾍﾞｰﾄ食材].食材ID = 店舗使用食材.[食材ID] )
 AND EXISTS
(SELECT * FROM [M_ﾄｰﾎｰ食材店舗帳合先関連] WITH(NOLOCK)
  WHERE [M_ﾄｰﾎｰ食材店舗帳合先関連].[食材ID] = 店舗使用食材.[食材ID]
  AND [M_ﾄｰﾎｰ食材店舗帳合先関連].[店舗CD] = 店舗使用食材.[店舗CD]
  AND [M_ﾄｰﾎｰ食材店舗帳合先関連].[帳合先CD] = :choaiSakiCode
  AND [M_ﾄｰﾎｰ食材店舗帳合先関連].[削除日_帳合仕入先] > :nouhinDate_choai
)
SQL_PARTS;
            }
            $parameterInfoList->addStrValue('choaiSakiCode', $criteria['searchShiiresakiShokuzai_choaiSaki']);
            $parameterInfoList->addStrValue('nouhinDate_choai', $criteria['nouhinDate']);
        } else {
            switch ($criteria['searchShiiresakiShokuzai_choaiSaki']) {
                case 0: //全ての帳合先
                    break;
                case -1: //帳合先なし
                    $sql .= <<<SQL_PARTS
 AND (NOT EXISTS
(SELECT * FROM [M_ﾄｰﾎｰ食材店舗帳合先関連] WITH(NOLOCK)
  WHERE [M_ﾄｰﾎｰ食材店舗帳合先関連].[食材ID] = 店舗使用食材.[食材ID]
  AND [M_ﾄｰﾎｰ食材店舗帳合先関連].[店舗CD] = 店舗使用食材.[店舗CD]
  AND [M_ﾄｰﾎｰ食材店舗帳合先関連].[削除日_受注仕入先] > :nouhinDate_choai
)
 OR EXISTS
(SELECT * FROM [M_ﾄｰﾎｰﾘﾍﾞｰﾄ食材] WITH(NOLOCK)
  WHERE [M_ﾄｰﾎｰﾘﾍﾞｰﾄ食材].[食材ID] = 店舗使用食材.[食材ID]
)
 OR EXISTS
(SELECT * FROM [MNT_ﾄｰﾎｰ食材帳合先判定不要] WITH(NOLOCK)
  WHERE [MNT_ﾄｰﾎｰ食材帳合先判定不要].[企業食材CD] = RIGHT(店舗使用食材.[企業食材CD],7)
))
SQL_PARTS;
                    $parameterInfoList->addStrValue('nouhinDate_choai', $criteria['nouhinDate']);
                    break;
                default: //帳合先指定あり
                    $sql .= <<<SQL_PARTS
 AND (EXISTS
(SELECT * FROM [M_ﾄｰﾎｰ食材店舗帳合先関連] WITH(NOLOCK)
  WHERE [M_ﾄｰﾎｰ食材店舗帳合先関連].[食材ID] = 店舗使用食材.[食材ID]
  AND [M_ﾄｰﾎｰ食材店舗帳合先関連].[店舗CD] = 店舗使用食材.[店舗CD]
  AND [M_ﾄｰﾎｰ食材店舗帳合先関連].[帳合先CD] = :choaiSakiCode
  AND [M_ﾄｰﾎｰ食材店舗帳合先関連].[削除日_受注仕入先] > :nouhinDate_choai
)
 OR EXISTS
(SELECT * FROM [M_ﾄｰﾎｰﾘﾍﾞｰﾄ食材] WITH(NOLOCK)
  WHERE [M_ﾄｰﾎｰﾘﾍﾞｰﾄ食材].[食材ID] = 店舗使用食材.[食材ID]
)
 OR EXISTS
(SELECT * FROM [MNT_ﾄｰﾎｰ食材帳合先判定不要] WITH(NOLOCK)
  WHERE [MNT_ﾄｰﾎｰ食材帳合先判定不要].[企業食材CD] = RIGHT(店舗使用食材.[企業食材CD],7)
))
SQL_PARTS;
                    $parameterInfoList->addStrValue('choaiSakiCode', $criteria['searchShiiresakiShokuzai_choaiSaki']);
                    $parameterInfoList->addStrValue('nouhinDate_choai', $criteria['nouhinDate']);
                    break;
            }
        }

        //ORDER BY句
        $sql .= ' ORDER BY 店舗使用食材.[業者食材CD] ';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt;
    }

    /**
     * プリペアドステートメントの作成処理（choiceモード）。
     *
     * @param array $criteria 検索条件
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement_choiceMode(array $criteria): AspitStatement
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
       [M_業者企業食材].[業者食材CD]
      ,[M_業者企業食材].[業者食材名称]
      ,ISNULL([M_業者企業食材].[規格], '') AS 規格
  FROM [M_業者企業食材] WITH(NOLOCK)
  LEFT JOIN [M_企業食材] WITH(NOLOCK)
    ON [M_企業食材].[企業CD]     = [M_業者企業食材].[企業CD]
   AND [M_企業食材].[企業食材CD] = [M_業者企業食材].[企業食材CD]
 WHERE [M_業者企業食材].[企業CD] = :kigyoCode
   AND [M_業者企業食材].[業者CD] = :shiiresakiCode
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyoCode']);
        $parameterInfoList->addIntValue('shiiresakiCode', $criteria['shiiresakiCode']);
        //大分類CD
        if ($criteria['searchShiiresakiShokuzai_daibunrui']) {
            $sql .= ' AND ISNULL([M_企業食材].[大分類CD], [M_業者企業食材].[大分類CD]) = :daibunruiCode ';
            $parameterInfoList->addIntValue('daibunruiCode', $criteria['searchShiiresakiShokuzai_daibunrui']);
        }
        //中分類CD
        if ($criteria['searchShiiresakiShokuzai_chubunrui']) {
            $sql .= ' AND ISNULL([M_企業食材].[中分類CD], [M_業者企業食材].[中分類CD]) = :chubunruiCode ';
            $parameterInfoList->addIntValue('chubunruiCode', $criteria['searchShiiresakiShokuzai_chubunrui']);
        }
        //食材コード
        switch ($criteria['searchShiiresakiShokuzai_codeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['searchShiiresakiShokuzai_codeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] = :gyoshaShokuzaiCode';
                    $parameterInfoList->addStrValue('gyoshaShokuzaiCode', $criteria['searchShiiresakiShokuzai_codeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                $gyoshaShokuzaiCodeList = [];
                if ($this->notEmpty($criteria['searchShiiresakiShokuzai_codeList'])) {
                    $gyoshaShokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['searchShiiresakiShokuzai_codeList']));
                }
                if ($gyoshaShokuzaiCodeList) {
                    $parameterList = [];
                    foreach ($gyoshaShokuzaiCodeList as $key => $gyoshaShokuzaiCode) {
                        $parameter = 'gyoshaShokuzaiCode_' . str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $gyoshaShokuzaiCode);
                    }
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['searchShiiresakiShokuzai_codeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] LIKE :gyoshaShokuzaiCodeLike';
                    $gyoshaShokuzaiCodeLike = $this->formatToForwardMatch($criteria['searchShiiresakiShokuzai_codeFrom']);
                    $parameterInfoList->addStrValue('gyoshaShokuzaiCodeLike', $gyoshaShokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['searchShiiresakiShokuzai_codeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] >= :gyoshaShokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('gyoshaShokuzaiCodeFrom', $criteria['searchShiiresakiShokuzai_codeFrom']);
                }
                if ($this->notEmpty($criteria['searchShiiresakiShokuzai_codeTo'])) {
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] <= :gyoshaShokuzaiCodeTo';
                    $parameterInfoList->addStrValue('gyoshaShokuzaiCodeTo', $criteria['searchShiiresakiShokuzai_codeTo']);
                }
                break;
        }
        //食材名称
        if ($criteria['searchShiiresakiShokuzai_name']) {
            $sql .= ' AND (   [M_業者企業食材].[業者食材名称] LIKE :gyoshaShokuzaiName ';
            $sql .= '      OR [M_業者企業食材].[業者食材ｶﾅ名称] LIKE :gyoshaShokuzaiKana) ';
            $gyoshaShokuzaiNameLike = $this->formatToFuzzySearch($criteria['searchShiiresakiShokuzai_name']);
            $parameterInfoList->addStrValue('gyoshaShokuzaiName', $gyoshaShokuzaiNameLike);
            $parameterInfoList->addStrValue('gyoshaShokuzaiKana', $gyoshaShokuzaiNameLike);
        }
        //規格
        if ($criteria['searchShiiresakiShokuzai_kikaku']) {
            $sql .= ' AND [M_業者企業食材].[規格] LIKE :gyoshaShokuzaiKikaku ';
            $parameterInfoList->addStrValue('gyoshaShokuzaiKikaku', $this->formatToFuzzySearch($criteria['searchShiiresakiShokuzai_kikaku']));
        }
        //取扱食材
        switch ($criteria['searchShiiresakiShokuzai_useFilter']) {
            case EnableFilter::ALL:
                //全て（取扱中、および取扱終了の食材なので、取扱開始前の食材は含まない）
                $sql .= " AND ISNULL([M_業者企業食材].[取扱開始日], '0000/00/00') <= :nouhinDate_6";
                $parameterInfoList->addStrValue('nouhinDate_6', $criteria['nouhinDate']);
                break;
            case EnableFilter::ENABLE:
                //取扱中
                $sql .= " AND ISNULL([M_業者企業食材].[取扱開始日], '0000/00/00') <= :nouhinDate_6";
                $sql .= " AND ISNULL([M_業者企業食材].[取扱終了日], '9999/99/99') >= :nouhinDate_7";
                $parameterInfoList->addStrValue('nouhinDate_6', $criteria['nouhinDate']);
                $parameterInfoList->addStrValue('nouhinDate_7', $criteria['nouhinDate']);
                break;
            case EnableFilter::DISABLE:
                //取扱終了
                $sql .= " AND ISNULL([M_業者企業食材].[取扱終了日], '9999/99/99') < :nouhinDate_6";
                $parameterInfoList->addStrValue('nouhinDate_6', $criteria['nouhinDate']);
                break;
        }
        //配送パターン
        if ($criteria['searchShiiresakiShokuzai_shiiresakiDeliveryPattern'] !== '') {
            $sql .= <<<SQL_PARTS
 AND ([M_業者企業食材].[配送ﾊﾟﾀｰﾝCD] = :shiiresakiDeliveryPattern_1
  OR EXISTS
     (SELECT * FROM [M_仕入先追加配送ﾊﾟﾀｰﾝ] AS 追加配送 WITH(NOLOCK)
       WHERE 追加配送.[食材ID] = [M_業者企業食材].[食材ID]
         AND 追加配送.[配送ﾊﾟﾀｰﾝCD] = :shiiresakiDeliveryPattern_2
     )
)

SQL_PARTS;
            $parameterInfoList->addIntValue('shiiresakiDeliveryPattern_1', $criteria['searchShiiresakiShokuzai_shiiresakiDeliveryPattern']);
            $parameterInfoList->addIntValue('shiiresakiDeliveryPattern_2', $criteria['searchShiiresakiShokuzai_shiiresakiDeliveryPattern']);
        }
        //オーダーブック登録状況
        if ($criteria['searchShiiresakiShokuzai_orderBookFilter'] === ExistsFilter::EXISTS) {
            $sql .= <<<SQL_PARTS
 AND EXISTS
(SELECT * FROM [M_ｵｰﾀﾞﾌﾞｯｸ] WITH(NOLOCK)
  WHERE [M_ｵｰﾀﾞﾌﾞｯｸ].[企業CD] = [M_業者企業食材].[企業CD]
    AND [M_ｵｰﾀﾞﾌﾞｯｸ].[店舗CD] = :tenpoCode
    AND [M_ｵｰﾀﾞﾌﾞｯｸ].[食材CD] = [M_業者企業食材].[企業食材CD]
)
SQL_PARTS;
            if ($criteria['tenpoCode']) {
                $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpoCode']);
            } else {
                $search = 'AND [M_ｵｰﾀﾞﾌﾞｯｸ].[店舗CD] = :tenpoCode';
                $sql = str_replace($search, '', $sql);
            }
        }
        //不定貫
        if ($criteria['searchShiiresakiShokuzai_futeikan']) {
            $sql .= ' AND [M_業者企業食材].[不定貫対象区分] = 1 ';
        }
        // 伝票明細入力対象（必須・任意）
        $denpyoMeisaiInputTargetList = [];
        if ($criteria['searchShiiresakiShokuzai_denpyoMeisaiInputTargetRequired']) {
            $denpyoMeisaiInputTargetList[] = DenpyoMeisaiInputTargetKubun::REQUIRED;
        }
        if ($criteria['searchShiiresakiShokuzai_denpyoMeisaiInputTargetOptional']) {
            $denpyoMeisaiInputTargetList[] = DenpyoMeisaiInputTargetKubun::OPTIONAL;
        }
        if ($denpyoMeisaiInputTargetList) {
            $sql .= ' AND [M_業者企業食材].[伝票明細入力対象区分] IN (' . implode(',', $denpyoMeisaiInputTargetList) . ')';
        }
        // [M_大分類]が削除された食材を除外する場合
        if ($criteria['excludeDaibunruiDeleted']) {
            $sql .= <<<SQL_PARTS
 AND EXISTS
(SELECT * FROM [M_大分類] WITH(NOLOCK)
  WHERE [M_大分類].[企業CD] = [M_業者企業食材].[企業CD]
    AND [M_大分類].[大分類CD] = ISNULL([M_企業食材].[大分類CD], [M_業者企業食材].[大分類CD])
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
        //ORDER BY句
        $sql .= ' ORDER BY [M_業者企業食材].[業者食材CD] ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt;
    }
}
