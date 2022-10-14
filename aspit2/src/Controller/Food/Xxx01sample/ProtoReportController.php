<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitXxx01sampleController;
use App\Controller\Food\Xxx01sample\Dao\ProtoReportDao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「プロトタイプ＋帳票」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx01sample/protoReport/ と対応。
 *
 * @category Controller
 * @version  {History}
 */
class ProtoReportController extends BaseAspitXxx01sampleController
{
    /** 画面Revision。 */
    const REVISION = '{Revision}';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/protoReport/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        //TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。
        $this->logger->debug('「プロトタイプ＋帳票」画面初期表示');
        $this->logger->debug('ProtoReportController->index：検索画面');
        if ($this->isEdge()) {
            $this->logger->debug('Edgeでのアクセスの模様');
        }
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(99999, 0);
        //・タイトルを上書き・・・
        $this->mainTitle = 'プロトタイプ＋帳票';
        $this->subTitle = '帳票出力のサンプルです。プレビューはワークから帳票を作成して表示、履歴プレビューはファイルサーバのPDFを表示です。';

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        //・必須マスタ存在チェック

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_PREVIEW', 'protoReport', 'preview');
        $this->addJsUrlParameter('URL_WAIT_PDF', 'protoReport', 'waitPdf');
        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 帳票出力要求処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/protoReport/preview で呼ばれる。
     */
    public function preview()
    {
        //TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。
        $this->logger->operation('帳票出力要求処理');
        $this->logger->debug('ProtoReportController->preview：帳票出力要求処理：' . var_export($this->request->getData(), TRUE));

        if (2 > 1) {
            //通常のrequestPdf()サンプル
            //・変数初期化処理
            $dao = new ProtoReportDao($this);
            $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

            try {
                //・ワーク作成
                $dao->insertWorkForPdf($createDateTime);
                //・ワーク抽出ＳＱＬ構築と存在チェック
                $pdfSql = $dao->selectExistWorkAndGetPdfSql($createDateTime);
            } catch (AspitException $e) {
                $this->logger->error('ProtoReportController->preview：帳票出力要求失敗：' . strval($e));
                $result = [
                    'resultCode'    => $e->getCode(),
                    'resultMessage' => $e->getMessage(),
                    'batchId'       => '',
                ];
                //返却形式をJSON指定
                $this->response->type('json');
                //結果返却
                $this->set(compact('result'));
                return;
            }
            //・帳票出力要求の送信→処理IDの取得
            $result = $this->requestPdf('sample_2.xml', $pdfSql);
        } else {
            //requestPdfMulti()のサンプル
            $layoutList = [
                [
                    'layout'         => 'tar010k.xml',
                    'sql'            => "SELECT SVA_売上日報.*     , Right('00000000' + convert(varchar,SVA_売上日報.企業CD), 9) + Right('00000' + convert(varchar,SVA_売上日報.店舗CD), 5) As 改ページキー     , SVA_売上日報_ﾁｹｯﾄ.ﾁｹｯﾄCD1 As 表示ﾁｹｯﾄCD1     , SVA_売上日報_ﾁｹｯﾄ.ﾁｹｯﾄ名称1 As 表示ﾁｹｯﾄ名称1     , SVA_売上日報_ﾁｹｯﾄ.件数1 As 表示件数1     , SVA_売上日報_ﾁｹｯﾄ.金額1 As 表示金額1     , SVA_売上日報_ﾁｹｯﾄ.売上区分1 As 表示売上区分1     , SVA_売上日報_ﾁｹｯﾄ.ﾁｹｯﾄCD2 As 表示ﾁｹｯﾄCD2     , SVA_売上日報_ﾁｹｯﾄ.ﾁｹｯﾄ名称2 As 表示ﾁｹｯﾄ名称2     , SVA_売上日報_ﾁｹｯﾄ.件数2 As 表示件数2     , SVA_売上日報_ﾁｹｯﾄ.金額2 As 表示金額2     , SVA_売上日報_ﾁｹｯﾄ.売上区分2 As 表示売上区分2     , SVA_売上日報_ﾁｹｯﾄ.ﾁｹｯﾄCD3 As 表示ﾁｹｯﾄCD3     , SVA_売上日報_ﾁｹｯﾄ.ﾁｹｯﾄ名称3 As 表示ﾁｹｯﾄ名称3     , SVA_売上日報_ﾁｹｯﾄ.件数3 As 表示件数3     , SVA_売上日報_ﾁｹｯﾄ.金額3 As 表示金額3     , SVA_売上日報_ﾁｹｯﾄ.売上区分3 As 表示売上区分3     , SVA_売上日報_ﾁｹｯﾄ.ﾁｹｯﾄCD4 As 表示ﾁｹｯﾄCD4     , SVA_売上日報_ﾁｹｯﾄ.ﾁｹｯﾄ名称4 As 表示ﾁｹｯﾄ名称4     , SVA_売上日報_ﾁｹｯﾄ.件数4 As 表示件数4     , SVA_売上日報_ﾁｹｯﾄ.金額4 As 表示金額4     , SVA_売上日報_ﾁｹｯﾄ.売上区分4 As 表示売上区分4     , SVA_売上日報_ﾁｹｯﾄ.ﾁｹｯﾄCD5 As 表示ﾁｹｯﾄCD5     , SVA_売上日報_ﾁｹｯﾄ.ﾁｹｯﾄ名称5 As 表示ﾁｹｯﾄ名称5     , SVA_売上日報_ﾁｹｯﾄ.件数5 As 表示件数5     , SVA_売上日報_ﾁｹｯﾄ.金額5 As 表示金額5     , SVA_売上日報_ﾁｹｯﾄ.売上区分5 As 表示売上区分5     , case when SVA_売上日報_ﾁｹｯﾄ.連番<=2 then 0 else 1 end as ﾁｹｯﾄﾍｯﾀﾞｷｰ  FROM SVA_売上日報  LEFT JOIN       SVA_売上日報_ﾁｹｯﾄ    ON SVA_売上日報.SESSIONID = SVA_売上日報_ﾁｹｯﾄ.SESSIONID   AND SVA_売上日報.作成日時  = SVA_売上日報_ﾁｹｯﾄ.作成日時   AND SVA_売上日報.企業CD    = SVA_売上日報_ﾁｹｯﾄ.企業CD   AND SVA_売上日報.店舗CD    = SVA_売上日報_ﾁｹｯﾄ.店舗CD WHERE SVA_売上日報.SESSIONID = '769882683'   AND SVA_売上日報.作成日時  = '2022/10/13 13:14:58'   AND SVA_売上日報.企業CD  = '44600000'   AND SVA_売上日報.店舗CD  = '2222' ORDER BY       case when SVA_売上日報.企業CD=44600000 then 0 else 1 end     , SVA_売上日報.企業CD     , SVA_売上日報.店舗CD     , SVA_売上日報_ﾁｹｯﾄ.連番",
                    'itemAssignList' => ['条件項目名' => '年 計', '売上実績' => '純売上(税込)'],
                ],
                [
                    'layout' => 'TAR020.xml',
                    'sql'    => "SELECT *     , Right('00000000' + Convert(Varchar, 企業CD), 9) + Right('0000' + Convert(Varchar, 店舗CD), 5) AS 改ページキー  FROM SVA_営業報告 WHERE SESSIONID = '769882683'   AND 作成日時 = '2022/10/13 13:21:11'   AND 店舗CD = '02222' ORDER BY       CASE WHEN 企業CD = 44600000 THEN 0 ELSE 企業CD END     , 店舗CD     , 段落番号     , 行番号",
                ],
                [
                    'layout'         => 'tgr210_1.xml',
                    'sql'            => "SELECT [SVG_棚卸一覧表2015].*     , (RIGHT('00000000' + CONVERT(Varchar, [SVG_棚卸一覧表2015].企業CD), 8)        + RIGHT('0000' + CONVERT(Varchar, 店舗CD), 4)        + RIGHT('0000' + CONVERT(Varchar, 部門CD), 4)       ) AS 改ページキー  , CONVERT(Int,RIGHT('0000' + CONVERT(Varchar, 発注分類CD), 4)) AS 表示用発注分類CD   , [M_発注ｺﾝﾄﾛｰﾙ].[ｿﾌﾒﾘ使用ﾌﾗｸﾞ] FROM [SVG_棚卸一覧表2015] WITH(NOLOCK) LEFT JOIN [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK) ON [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = [SVG_棚卸一覧表2015].[企業CD] WHERE [作成日時] = '2022/10/13 13:28:03' AND   [AspitID]  = '$2y$10\$UbReeJioZshVWTufokVRhO4yp2FojdVeGm2LoCe.ldITUJdB0x4dO' ORDER BY     [SVG_棚卸一覧表2015].[企業CD] , 企業CDL , 店舗CD , 部門CD  , 企業食材CD , 行番号",
                    'itemAssignList' => ['出力単位' => '2', '部門表示ﾌﾗｸﾞ' => '1', '理論値表示ﾌﾗｸﾞ' => '1'],
                ],
            ];
            //・帳票出力要求の送信→処理IDの取得
            $result = $this->requestPdfMulti(ConnectionNo::STANDARD, $layoutList);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * 帳票待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/protoReport/wait-pdf で呼ばれる。
     */
    public function waitPdf()
    {
        //TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。
        $this->logger->operation('帳票待ち合わせ処理');
        $this->logger->debug('ProtoReportController->waitPdf：帳票待ち合わせ処理：' . var_export($this->request->getData(), TRUE));

        //終了判定処理
        $requestData = $this->request->getData();
        $result = $this->selectBatchStatusAndCheckPdf($requestData['batchId'], $requestData['fileName']);

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定 TODO: 不要な場合は削除してください
        //RequireSmartphone//if ($this->isSmartphone()) {
        //RequireSmartphone//    $this->viewTheme = 'Smartphone';
        //RequireSmartphone//}
        //RequireTablet//if ($this->isTablet()) {
        //RequireTablet//    $this->viewTheme = 'Tablet';
        //RequireTablet//}
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        if ($this->fcMode === NULL) {
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
    //endregion
}
