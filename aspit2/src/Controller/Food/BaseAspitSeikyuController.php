<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food;

//インポート
use Cake\Event\Event;
use App\Common\Utility\AspitPath;
use App\Common\Dao\Food\Seikyu\SeikyuDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\UserType;
use App\Common\Enum\Food\FormatOfDate;
use App\Common\Enum\Food\FormatOfPage;
use App\Common\Enum\Food\FormatOfTime;
use App\Common\Dao\Food\Seikyu\roleDao;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Item\PagingItem;
use App\Common\Dao\Food\Seikyu\HelpMessageDao;
use App\Common\Dao\Food\Seikyu\MenuDao;
use App\Common\Item\Food\Seikyu\AspitSeikyuSession;
use App\Common\Item\AspitSession;
use App\Common\Enum\Food\Seikyu\ModuleKind;

/**
 * 「請求」モジュール用の業務カテゴリ基盤コントローラー。
 *
 * 業務カテゴリ単位の固有処理を実装。
 *
 * @category Controller
 * @version  Rev 17.12.5  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 22.8.17  V2A9-81 請求システム開発支援（s-1115） 請求用接続の追加に対応 by 吉村
 */
abstract class BaseAspitSeikyuController extends BaseAspitFoodController
{
    //権限設定
    private $arrFncAuth = [
        '機能ID' => [
            'ref' => false, //参照
            'reg' => false, //登録
            'app' => false, //承認
            'rel' => false, //公開
            'dl' => false,  //ダウンロード
        ]
    ];

    /**
     * 請求システム ヘッダー設定 タイトル、リンク形状、遷移先、分類
     * [機能ID（小文字）] => [[タイトル], [リンク形状：[top|up]], 遷移先機能ID, 分類]
     * TODO）上に戻る設定をここ
     */
    private $arrHeaderTitleLinks = [
        'ashw001' => ['請求書発行基本情報設定', 'up', 'ashw011', '発行', ModuleKind::HAKKOU],
        'ashw002' => ['請求書発行個別設定一覧', 'up', 'ashw011', '発行', ModuleKind::HAKKOU],
        'ashw003' => ['請求書発行個別設定', 'up', 'ashw011', '発行', ModuleKind::HAKKOU],
        'ashw004' => ['階層マスタ一覧', 'up', 'ashw011', '発行', ModuleKind::HAKKOU],
        'ashw005' => ['階層マスタ入力', 'up', 'ashw011', '発行', ModuleKind::HAKKOU],
        'ashw006' => ['承認フロー設定一覧', 'up', 'ashw011', '発行', ModuleKind::HAKKOU],
        'ashw007' => ['承認フロー設定', 'up', 'ashw011', '発行', ModuleKind::HAKKOU],
        'ashw008' => ['権限設定一覧', 'up', 'ashw011', '発行', ModuleKind::HAKKOU],
        'ashw010' => ['発行TOP', 'top', '', '発行', ModuleKind::HAKKOU],
        'ashw011' => ['発行設定メニュー', 'top', '', '発行', ModuleKind::HAKKOU],
        'ashw012' => ['買掛締状況一覧', 'up', 'ashw010', '発行', ModuleKind::HAKKOU],
        'ashw013' => ['外部請求データ取込', 'up', 'ashw010', '発行', ModuleKind::HAKKOU],
        'ashw014' => ['外部請求データ取込一覧', 'up', 'ashw010', '発行', ModuleKind::HAKKOU],
        'ashw017' => ['請求書一覧', 'up', 'ashw010', '発行', ModuleKind::HAKKOU],
        'ashw018' => ['請求書詳細', 'up', 'ashw010', '発行', ModuleKind::HAKKOU],
        'ashw025' => ['請求書発行利用件数一覧', 'up', 'ashw010', '発行', ModuleKind::HAKKOU],
        'asuw001' => ['請求書受取基本設定', 'up', 'asuw007', '受取', ModuleKind::UKETORI],
        'asuw002' => ['請求書受取個別設定一覧', 'up', 'asuw007', '受取', ModuleKind::UKETORI],
        'asuw003' => ['請求書受取個別設定', 'up', 'asuw007', '受取', ModuleKind::UKETORI],
        'asuw004' => ['承認フロー設定一覧', 'up', 'asuw007', '受取', ModuleKind::UKETORI],
        'asuw005' => ['承認フロー設定', 'up', 'asuw007', '受取', ModuleKind::UKETORI],
        'asuw006' => ['受取TOP', 'top', '', '受取', ModuleKind::UKETORI],
        'asuw007' => ['受取設定メニュー', 'top', '', '受取', ModuleKind::UKETORI],
        'asuw008' => ['請求書一覧 ', 'up', 'asuw006', '受取', ModuleKind::UKETORI],
        'asuw009' => ['請求書詳細', 'up', 'asuw006', '受取', ModuleKind::UKETORI],
        'asuw010' => ['請求書受取利用件数一覧', 'up', 'asuw006', '受取', ModuleKind::UKETORI],
        'asuw011' => ['CSVダウンロード', 'up', 'asuw006', '受取', ModuleKind::UKETORI],
        'asuw012' => ['権限設定一覧', 'up', 'asuw006', '受取', ModuleKind::UKETORI],
        'askw001' => ['請求書課金対象設定', 'up', 'askw003', '管理', ModuleKind::KANRI],
        'askw002' => ['PC操作ログ確認', 'up', 'askw003', '管理', ModuleKind::KANRI],
        'askw003' => ['管理設定メニュー', 'top', '', '管理', ModuleKind::KANRI],
    ];

    /*
     * override start
     */

    /**
     * 請求システムの初期処理。
     */
    public function initialize()
    {
        parent::initialize();

        // 画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
    }

    /**
     * Aspitの業務画面初期表示の共通処理。
     *
     * index()アクションの中で呼び出されることを想定。
     *
     * @param int $titleId [MNT_ｻﾌﾞﾀｲﾄﾙ管理].[ID]
     * @param int $titleNo [MNT_ｻﾌﾞﾀｲﾄﾙ管理].[ID枝番]
     * @throws AspitException DBエラー発生時
     */
    protected function initializeForIndexPage(int $titleId, int $titleNo)
    {
        //規定
        parent::initializeForIndexPage($titleId, $titleNo);
        //Viewクラス指定
        $this->viewBuilder()->setClassName('AspitFoodSeikyu');
        //レイアウト指定
        $this->viewBuilder()->setLayout('aspit_food_seikyu');

        //モジュールチェック
        $this->chkModule();

        //権限チェック
        $this->chkfncAuth();
    }

    /**
     * セッションオブジェクトの返却
     *
     * @return AspitSession セッションオブジェクト。
     * @see AspitItem
     */
    public function getAspitSession(): AspitSession
    {
        return new AspitSeikyuSession($this->request->session());
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event): ?Response
    {
        //・DB接続（通常接続）
        $this->connectDatabase(ConnectionNo::STANDARD);
        //・DB接続（請求用接続）
        $this->connectDatabase(ConnectionNo::SEIKYU);

        //Dao(ﾍﾙﾌﾟﾒｯｾｰｼﾞ)
        $objHelpMessageDao = new HelpMessageDao($this);

        //ﾍﾙﾌﾟﾒｯｾｰｼﾞを取得して、View用変数を渡す
        $arrHelpMessageList = $objHelpMessageDao->getHelpMessageList($this->getProgramId());
        $this->set(compact('arrHelpMessageList'));

        //メニュー判定用
        $objMenuDao = new MenuDao($this);
        $bolHakkouModule = $objMenuDao->isHakkouModule();
        $bolUketoriModule = $objMenuDao->isUketoriModule();
        $bolKanriModule = ($this->getAspitSession()->workSeikyuUserType() === UserType::ASPIT);
        $intWorkUserType = $this->getAspitSession()->workSeikyuUserType();
        $intAdminUserType = $this->getAspitSession()->adminUserType();
        $this->set(compact('bolHakkouModule', 'bolUketoriModule', 'bolKanriModule', 'intWorkUserType', 'intAdminUserType'));

        //nullをreturnすることで、アクションメソッドの命名規則を変更している
        //「parent::beforeFilter($event);」ならば既定の命名規則が有効になる
        return null;
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return \Cake\Http\Response|null
     */
    public function beforeRender(Event $event)
    {
        //ヘッダー設定
        $this->headerSettings();

        parent::beforeRender($event);
    }

    /**
     * 業務モジュールの返却メソッド。
     *
     * @return string 業務モジュール。
     * @see BaseAspitFoodController
     */
    protected function getModule(): string
    {
        return 'Seikyu';
    }

    /**
     * 業務モジュールCSSの返却メソッド。
     *
     * @return string 業務モジュールCSS。
     * @see BaseAspitFoodController
     */
    protected function getModuleCss(): string
    {
        return 'Food/Seikyu.css';
    }

    /**
     * 帳票出力要求処理。
     *
     * 引数省略時の接続先を請求用接続に変更。
     *
     * @param string $layoutFileName 帳票レイアウトファイル名（例：sample_1.xml）
     * @param string $pdfSql         帳票SQL文字列
     * @param string $formatOfPage   出力形式(ページ数)（※0:無し、1:n、2:n/m(規定値)）
     * @param string $formatOfDate   出力形式(日付)（※0:無し、1:yyyy/mm/dd、2:yy/mm/dd、3:yyyy年mm月dd日(規定値)、4:yy年mm月dd日）
     * @param string $formatOfTime   出力形式(時間)（※0:無し、1:hh24:mm(規定値)、2:AM/PM hh:mm）
     * @param array  $itemBreakList  改行項目リスト（※未指定可・一次元配列）
     * @param array  $itemAssignList 代入項目・値リスト（※未指定可・KEY=VALUE配列）
     * @param string $outputDateTime 指定出力日時（※未指定可）
     * @param string $pdfFileName    帳票PDFファイル名（※原則指定しない事）
     * @param int    $connectionNo   接続番号
     * @return array ['resultCode'=>結果コード,'resultMessage'=>結果メッセージ,'batchId'=>バッチ処理ID,'fileName'=>ファイル名]
     */
    protected function requestPdf(string $layoutFileName,
                                  string $pdfSql,
                                  string $formatOfPage = FormatOfPage::CURRENT_PER_TOTAL,
                                  string $formatOfDate = FormatOfDate::YYYY_MM_DD_JP,
                                  string $formatOfTime = FormatOfTime::HH24_MM,
                                  array  $itemBreakList = [],
                                  array  $itemAssignList = [],
                                  string $outputDateTime = '',
                                  string $pdfFileName = '',
                                  int    $connectionNo = ConnectionNo::SEIKYU): array
    {
        return parent::requestPdf($layoutFileName, $pdfSql, $formatOfPage, $formatOfDate, $formatOfTime, $itemBreakList, $itemAssignList, $outputDateTime, $pdfFileName, $connectionNo);
    }

    /*
     * override end
     */

    /**
     * 権限処理
     * 機能IDの権限設定を行い、View変数にセットする
     * アクションの権限が無ければ例外発生：エラー画面表示する。＊現在、参照：indexのみ設定
     *
     */
    public function chkfncAuth()
    {
        //機能ID取得
        $strProgramId = $this->getProgramId();

        // 利用者区分が管理者且つ管理者専用画面か判定
        $bolAdminDisplay = false;
        if (
            $this->getAspitSession()->workSeikyuUserType() === UserType::ASPIT &&
            isset($this->arrHeaderTitleLinks[$strProgramId][4]) &&
            $this->arrHeaderTitleLinks[$strProgramId][4] === ModuleKind::KANRI
        ) {
            $bolAdminDisplay = true;
            $this->arrFncAuth = [];
        }
        else
        {
            //ログインユーザの権限取得
            $objRoleDao = new roleDao($this);
            $this->arrFncAuth = $objRoleDao->getFncAuth();
        }

        //ログオンタイプ取得
        $strLogonPageType = $this->request->getData('logonPageType');

        //ヘッダー設定（$this->arrHeaderTitleLinks）があれば上位メニュー設定
        $strUpperMenu = "";
        if(!empty($this->arrHeaderTitleLinks) && !empty($this->arrHeaderTitleLinks[$strProgramId][2]))
        {
            $strUpperMenu = $this->arrHeaderTitleLinks[$strProgramId][2];
        }

        // 管理者且つ管理者専用画面の場合は権限チェックを行わない
        if (!$bolAdminDisplay)
        {
            $intWorkUserType = $this->getAspitSession()->workSeikyuUserType();
            $intAdminUserType = $this->getAspitSession()->adminUserType();
            // 管理者が成り済ましているか確認し、管理者の場合はフル権限を与える
            $bolAdmin = ($intWorkUserType !== UserType::ASPIT && $intAdminUserType === UserType::ASPIT);

            if(empty($this->arrFncAuth[$strProgramId]) && !$bolAdmin)
            {
                //権限の設定が無いので例外発生
                //遷移先設定
                $strRet = $strUpperMenu;
                if(empty($strUpperMenu) || empty($this->arrFncAuth[$strUpperMenu]) || !$this->arrFncAuth[$strUpperMenu]['ref'])
                {
                    $strRet = AspitPath::getPortalUrl($strLogonPageType);
                }

                throw new UnauthorizedAccessException($strRet);
            }
            else
            {
                //現在のアクション権限が無ければ UnauthorizedAccessException
                //＊現在は index：参照権限のみのチェックです。
                switch($this->request->action)
                {
                    case "index": //参照権限
                        if((empty($this->arrFncAuth[$strProgramId]['ref']) || !$this->arrFncAuth[$strProgramId]['ref']) && !$bolAdmin)
                        {
                            //権限の設定が無いので例外発生
                            //遷移先設定
                            $strRet = $strUpperMenu;
                            if(empty($strUpperMenu) || empty($this->arrFncAuth[$strUpperMenu]) || !$this->arrFncAuth[$strUpperMenu]['ref'])
                            {
                                $strRet = AspitPath::getPortalUrl($strLogonPageType);
                            }

                            throw new UnauthorizedAccessException($strRet);
                        }
                        break;
                }
            }

            $intModuleKind = $this->arrHeaderTitleLinks[$this->getProgramId()][4];
            $this->set('bolAuthAcl', (bool)$this->arrFncAuth[$intModuleKind]['acl']);
        }

        //権限をView変数にセット
        $this->set('arrFncAuth', $this->arrFncAuth);
    }

    /**
     * 全階層閲覧ﾌﾗｸﾞチェック
     *
     * return bool true/false
     */
    public function chkAuthAcl(): bool
    {
        $intModuleKind = $this->arrHeaderTitleLinks[$this->getProgramId()][4];
        return (bool)$this->arrFncAuth[$intModuleKind]['acl'];
    }

    /**
     * 権限タイプチェック
     *
     * @param string $strProgramId プログラムID
     * @param string $strAuthType 権限タイプ：ref/参照、reg/登録、app/承認、rel/公開、dl/ダウンロード
     * @return bool true/権限あり、false/権限無し
     */
    public function chkAuthTyle($strProgramId = "", $strAuthType = ""): bool
    {
        if(isset($this->arrFncAuth[$strProgramId]) && isset($this->arrFncAuth[$strProgramId][$strAuthType]))
        {
            return $this->arrFncAuth[$strProgramId][$strAuthType];
        }
        return false;
    }

    /**
     * レイアウトヘッダー設定
     */
    public function headerSettings()
    {
        //機能ID
        $strProgramId = $this->getProgramId();

        //AspitSession
        $objAspitSession = $this->getAspitSession();

        //ヘッダー設定
        $this->set('strHeaderTitle', $this->arrHeaderTitleLinks[$strProgramId][0]); //タイトル
        $this->set('strHeaderLink', $this->arrHeaderTitleLinks[$strProgramId][1]);  //リンク形状
        $this->set('strLogonComNameCode', $objAspitSession->logonComCode());        //企業CD
        $this->set('strLogonUserNameCode', $objAspitSession->logonUserId());        //会員CD
        $this->set('strLogonComNameName', $objAspitSession->logonComName());        //企業名
        $this->set('strLogonUserNameName', $objAspitSession->logonUserName());      //会員名
        $this->set('strUplinkType', $this->arrHeaderTitleLinks[$strProgramId][3]);  //遷移形状
        $this->set('strUplink', $this->arrHeaderTitleLinks[$strProgramId][2]);      //遷移先
    }

    /**
     * $arrHeaderTitleLinksの内容を返す
     *
     * @param string $strProgramId 画面ID
     * @return array 内容
     */
    public function getHeaderTitleLinks(string $strProgramId = ""): array
    {
        if(trim($strProgramId) === "" || !isset($this->arrHeaderTitleLinks[$strProgramId])) return null;
        return $this->arrHeaderTitleLinks[$strProgramId];
    }

    /**
     * ページ設定とデータの入った$objHelperPagingDataから、件数表示とページインデックスを作成してView変数にセットする。
     *
     * @param PagingItem $objHelperPagingData ページ設定とデータ
     * @param string $strKensu 「件数」表記
     */
    protected function setPagingData(PagingItem $objHelperPagingData, string $strKensu = "件")
    {
        /*
         * ページング表示設定
         * 検索結果の件数情報とページインデックス表示用のデータを作成
         * TODO）ヘルパー化の予定
         */
        //ページングパラメータ
        $arrListInfo = [
            'countChar' => '',
            'pageStart' => false,
            'pageBefore' => false,
            'pageBeforeGap' => false,
            'pageIndexs' => [],
            'pageAfterGap' => false,
            'pageAfter' => false,
            'pageEnd' => false,
        ];
        //件数表示
        $intStartCount = (($objHelperPagingData->page - 1) * $objHelperPagingData->limit + 1);
        $intEndCount = $intStartCount + $objHelperPagingData->limit - 1;
        $arrListInfo['countChar'] = '該当' . $strKensu . '数：' . $objHelperPagingData->total . $strKensu;
        //ページリスト
        $intViewPageRange = 5; //表示ページリンク数
        $intCenterPageNo = $intViewPageRange / 2; //中央値
        if ($objHelperPagingData->maxpage <= $intViewPageRange)
        {
            $arrPageList = range(1, $objHelperPagingData->maxpage);
            //ページングパラメータ
            $arrListInfo['pageIndexs'] = $arrPageList;
        }
        elseif($objHelperPagingData->page <= $intCenterPageNo + 0.5)
        {
            $arrPageList = range(1, $intViewPageRange);
            //ページングパラメータ
            $arrListInfo['pageIndexs'] = $arrPageList;
            $arrListInfo['pageAfterGap'] = true;
            $arrListInfo['pageAfter'] = true;
            $arrListInfo['pageEnd'] = true;
        }
        elseif($objHelperPagingData->page >= ($objHelperPagingData->maxpage - $intCenterPageNo))
        {
            $arrPageList = range($objHelperPagingData->maxpage - $intViewPageRange + 1, $objHelperPagingData->maxpage);
            //ページングパラメータ
            $arrListInfo['pageStart'] = true;
            $arrListInfo['pageBefore'] = true;
            $arrListInfo['pageBeforeGap'] = true;
            $arrListInfo['pageIndexs'] = $arrPageList;
        }
        else
        {
            $arrPageList = range($objHelperPagingData->page - (int)($intCenterPageNo - 0.5), $objHelperPagingData->page + (int)$intCenterPageNo);
            //ページングパラメータ
            $arrListInfo['pageStart'] = true;
            $arrListInfo['pageBefore'] = true;
            $arrListInfo['pageBeforeGap'] = true;
            $arrListInfo['pageIndexs'] = $arrPageList;
            $arrListInfo['pageAfterGap'] = true;
            $arrListInfo['pageAfter'] = true;
            $arrListInfo['pageEnd'] = true;
        }

        $this->set(compact('objHelperPagingData', 'arrListInfo'));
    }

    /**
     * モジュールチェック
     *
     */
    public function chkModule()
    {
        // 利用者区分が管理者の場合、モジュールチェックはスキップする
        if ($this->getAspitSession()->workSeikyuUserType() === UserType::ASPIT)
        {
            return;
        }

        // メニュー判定用
        $objMenuDao = new MenuDao($this);

        // モジュール判定
        $bolModule = false;
        if ($this->arrHeaderTitleLinks[$this->getProgramId()][4] === ModuleKind::HAKKOU) {
            $bolModule = $objMenuDao->isHakkouModule();
        } else if ($this->arrHeaderTitleLinks[$this->getProgramId()][4] === ModuleKind::UKETORI) {
            $bolModule = $objMenuDao->isUketoriModule();
        }

        if (!$bolModule) {
            $strLogonPageType = $this->request->getData('logonPageType');
            $strRet = AspitPath::getPortalUrl($strLogonPageType);
            throw new UnauthorizedAccessException($strRet);
        }
    }
}