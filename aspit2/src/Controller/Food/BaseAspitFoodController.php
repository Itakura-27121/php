<?php
/**
 * Aspit
 *
 * @noinspection PhpDeprecationInspection $this->request->session()は非推奨だが既存互換で警告抑止
 */
declare(strict_types=1);

namespace App\Controller\Food;

//インポート
use App\Common\Dao\Food\LPageAccessCountDao;
use App\Common\Dao\Food\MntServiceUseByProgramDao;
use App\Common\Dao\Food\MntSubtitleDao;
use App\Common\Dao\Food\ZBatchServiceDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\BatchServiceStatus;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\FormatOfDate;
use App\Common\Enum\Food\FormatOfPage;
use App\Common\Enum\Food\FormatOfTime;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitSocketException;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\Food\GetsudoTrait;
use App\Common\Utility\Food\NendoTrait;
use App\Controller\BaseAspitController;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Http\Response;
use Cake\Network\Exception\BadRequestException;


/**
 * Aspit業務基盤コントローラー。
 *
 * Aspitの業務画面で汎用的な部分を一通り実装。
 *
 * @category Controller
 * @version  Rev 17.11.22 No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.3.22  No.17_016 売上データアップロード(s-582) "uploadXxx"も許可するようにbeforeFilter()を修正 by 吉村
 * @version  Rev 18.3.28  No.17_001 勤怠大改修PJ（s-682） "openXxx"も許可するようにbeforeFilter()を修正 by 吉村
 * @version  Rev 18.4.6   No.18_009 分類別仕入実績スマホ対応 "openXxx"や"loadXxx"でもテーマを使うようにbeforeRender()を修正 by 吉村
 * @version  Rev 18.4.12  No.17_081 新サーバー移行作業 (s-823) View変数に$programIdを追加 by 吉村
 * @version  Rev 18.4.24  No.17_016 売上データアップロード(s-582) getUploadFolderPath()の追加 by 吉村
 * @version  Rev 18.6.28  requestBatchCommand()を分割・selectBatchStatus()の戻り値にバッチ処理進捗率を追加
 *                        beforeFilter() の"openXxx"の許可を取り消し by 吉村
 * @version  Rev 18.7.10  No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 仕入先ログオンに対応 by 吉村
 * @version  Rev 18.7.20  No.17_001 勤怠大改修PJ（s-682） requestPdf()の引数に$connectionNoを追加（帳票出力について、勤怠DBなどにも対応） by 吉村
 * @version  Rev 18.9.4   No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) ビュー変数に「isPopup」を追加 by 吉村
 * @version  Rev 18.10.3  No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) isPopupRequest()を追加 by 吉村
 * @version  Rev 18.11.1  No.17_001 "kickExeXxx"も許可するようにbeforeFilter()を修正 by 吉村
 * @version  Rev 20.8.19  【保守】No.179 勤怠エラーについて socket_writeの戻り値について調査用ログ追加 by 松尾
 * @version  Rev 22.8.17  V2A9-81 請求システム開発支援（s-1115） requestPdf()について、請求用接続の追加に対応 by 吉村
 * @version  Rev 22.10.13 V2A9-81 請求システム開発支援（s-1115） requestPdfMulti()を追加 by 吉村
 * @version  Rev 23.11.17 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） isChoai()を追加 by 吉村
 * @version  Rev 24.8.19  V2A9-956 ASPITシステム 画面毎の利用頻度収集機能追加の件（s-1288） by 吉村
 * @version  Rev 24.9.13  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 吉村
 * @version  Rev 25.4.2   V2A9-1095 チャットボット、Fullstarのユーザー名連携の改修 （s-1358） by 吉村
 * @version  Rev 25.7.1   V2A9-1095 チャットボット、Fullstarのユーザー名連携の改修 （s-1358） by 吉村
 */
abstract class BaseAspitFoodController extends BaseAspitController
{
    //region フィールド
    /** @var string グローバルメニュー<iframe>のURL。 */
    protected $urlOfGlobalMenu = '';
    /** @var string ローカルメニュー<iframe>のURL。 */
    protected $urlOfLocalMenu = '';
    /** @var string 戻り先メニューのURL。 */
    protected $urlOfBackToMenu = '';
    /** @var string ポータルのURL。 */
    protected $urlOfPortal = '';
    /** @var string プログラムCSSファイル。 */
    protected $programCss = '';
    /** @var string プログラムJSファイル。 */
    protected $programJs = '';
    /** @var array 画面JavaScriptの変数初期化用配列。 */
    private $jsParameters = [];
    /** @var string ブラウザタイトル。 */
    protected $browserTitle = '';
    /** @var string 画面タイトル部メインタイトル文字列。 */
    protected $mainTitle = '';
    /** @var string 画面タイトル部サブタイトル文字列。 */
    protected $subTitle = '';
    /** @var string ビューのテーマ。 */
    protected $viewTheme = '';
    //endregion

    //region abstract functions
    /**
     * 業務モジュールの返却メソッド。
     *
     * @return string 業務モジュール。
     */
    abstract protected function getModule(): string;

    /**
     * 業務モジュールCSSの返却メソッド。
     *
     * @return string 業務モジュールCSS。
     */
    abstract protected function getModuleCss(): string;

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     */
    abstract public function getFCMode(): string;

    /**
     * 企業店舗選択の返却。
     *
     * ※互換性保持のため、abstractでなくデフォルト実装。
     *
     * @return string 企業店舗選択。
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::KIGYO_SELECTION;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     */
    abstract public function getTenpoKubun(): string;

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     */
    abstract public function getBaseDate(): string;
    //endregion

    /**
     * Aspit業務基盤コントローラーの初期処理。
     */
    public function initialize()
    {
        //・BaseAspitControllerの処理を呼ぶ
        parent::initialize();

        //・変数のパラメータチェック
        if ($this->getModule() == '') {
            throw new BadRequestException();
        }
        if ($this->getModuleCss() == '') {
            throw new BadRequestException();
        }
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     * メモ：このタイミングではまだセッションチェックが行われていないため、この関数でのオペレーションログへの出力は廃止した。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @throws AspitException DBエラー発生時
     * @noinspection PhpMissingReturnTypeInspection 既存互換のため警告抑止
     */
    public function beforeFilter(Event $event)
    {
        /* @noinspection PhpUndefinedFieldInspection マジックメソッド */
        $action = $this->request->action;
        if ($action === 'index') {
            //POSTでもGETでもOK
        } else {
            if (strpos($action, 'load') === 0) {
                //load呼び出しなのでCakePHPのレンダー機能有効
                $this->autoRender = TRUE;
                //Ajax通信かつPOST要求の場合のみ処理
                $this->request->allowMethod(['post']);
                if (!$this->request->is('ajax')) {
                    throw new BadRequestException();
                }
            } else if ((strpos($action, 'update') === 0)
                || (strpos($action, 'insert') === 0)
                || (strpos($action, 'delete') === 0)
                || (strpos($action, 'get') === 0)
                || (strpos($action, 'preview') === 0)
                || (strpos($action, 'kickExe') === 0)
                || (strpos($action, 'wait') === 0)) {
                //Ajax通信かつPOST要求の場合のみ処理
                $this->request->allowMethod(['post']);
                if (!$this->request->is('ajax')) {
                    throw new BadRequestException();
                }
                //基本的にJSON返却なのでエラーがレスポンスで返されると困る
                if (Configure::read('debug')) {
                    error_reporting(0);
                }
            } else if (strpos($action, 'download') === 0) {
                //POST要求の場合のみ処理
                $this->request->allowMethod(['post']);
                //エラーがレスポンスで返されると困る
                if (Configure::read('debug')) {
                    error_reporting(0);
                }
            } else if (strpos($action, 'upload') === 0) {
                //POSTでもGETでもOK
            } else {
                //命名規約違反
                throw new BadRequestException('命名規約違反');
            }
        }
        //・BaseAspitControllerの処理を呼ぶ（DB接続）
        $result = parent::beforeFilter($event);
        if ($action === 'index') {
            //・ASPITシステム ユーザ利用動向収集
            try {
                $dao = new LPageAccessCountDao($this);
                $dao->update();
            } catch (AspitException $e) {
                //この処理のエラーでは例外を投げない
                $this->logger->debug('ASPITシステム ユーザ利用動向収集でエラー：' . $e->getTraceAsString());
            }
        }
        //・結果返却
        return $result;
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
        //・各種パスの初期化
        $aspitSession = new AspitSession($this->request->session());
        $menuId = $this->Cookie->read($this->AspitAuth::COOKIE_MENU_ID);
        if ($menuId === '0' || $menuId) {
            $strPath = AspitPath::getMenuUrl($aspitSession->workUserType());
        } else {
            $strPath = '';
        }
        $this->urlOfBackToMenu = $strPath;
        $this->urlOfPortal = AspitPath::getPortalUrl($this->Cookie->read($this->AspitAuth::COOKIE_LOGON_PAGE_TYPE));
        $programSubPath = str_replace('Controller', '', substr(get_class($this), 15));
        $this->programCss = str_replace(DS, '/', $programSubPath) . '.css';
        $this->programJs = str_replace(DS, '/', $programSubPath) . '.js';

        //・タイトル文字列の取得
        $dao = new MntSubtitleDao($this);
        $row = $dao->selectTitle($titleId, $titleNo);
        $this->browserTitle = $row['ﾌﾟﾛｸﾞﾗﾑ名'];
        $this->mainTitle = $row['ﾌﾟﾛｸﾞﾗﾑ名'];
        $this->subTitle = $row['ｻﾌﾞﾀｲﾄﾙ'];

        //・画面JavaScriptの変数初期化用配列の初期化
        $this->jsParameters = [
            'url'     => [],
            'string'  => [],
            'number'  => [],
            'boolean' => [],
        ];
        $this->addJsUrlParameter('URL_DESCRIPTION', 'description', 'index', 'food/api');
        $this->addJsUrlParameter('URL_SHOW_PDF', 'pdf', 'show', 'food/api');
        $this->addJsStringParameter('URL_BLANK', '/' . AspitPath::getBasePathOfPhp() . '/html/index.html');
        $this->addJsStringParameter('URL_ERROR', '/' . AspitPath::getBasePathOfPhp() . '/error?spCode=');
        $this->addJsStringParameter('PROGRAMID', $this->getProgramId());
        $this->addJsStringParameter('BASE_DATE', $this->getBaseDate());
        $this->addJsNumberParameter('FC_MODE', $this->getFCMode());
        $this->addJsNumberParameter('KIGYO_TENPO', $this->getKigyoTenpo());
        $this->addJsNumberParameter('TENPO_KUBUN', $this->getTenpoKubun());
        /** @noinspection PhpDeprecationInspection 共通処理なのでdeviceNumber()参照可 */
        $this->addJsNumberParameter('CLIENT_DEVICE_NUMBER', $aspitSession->deviceNumber());
        $this->addJsBoolParameter('isAspit', $this->isAspit());
        $this->addJsBoolParameter('isTenpo', $this->isTenpo());
        $this->addJsBoolParameter('isDebug', Configure::read('debug'));
        $this->addJsBoolParameter('isChoai', $this->isChoai());

        //・チャットボット・fullstar用の情報を取得
        $dao = new MntServiceUseByProgramDao($this);
        $userTypeNameList = [
            UserType::ASPIT       => 'システム管理者',
            UserType::SHIIRE      => '仕入先',
            UserType::HONBU       => '企業本部',
            UserType::TENPO       => '企業店舗',
            UserType::SVR         => 'ＳＶＲ',
            UserType::MAKER       => 'メーカー',
            UserType::SEIKYU_ONLY => '請求のみ利用',
        ];
        list ($useChatbot, $chatbotId) = $dao->select($this->getProgramId(), MntServiceUseByProgramDao::chatbot);
        list ($useFullstar, $fullstarId) = $dao->select($this->getProgramId(), MntServiceUseByProgramDao::fullstar);
        $this->addJsBoolParameter('useChatbot', $useChatbot);
        $this->addJsBoolParameter('useFullstar', $useFullstar);
        $this->addJsStringParameter('CHATBOT_ID', $chatbotId);
        $this->addJsStringParameter('CHATBOT_LG_ID', "{$aspitSession->logonUserType()}_{$userTypeNameList[$aspitSession->logonUserType()]}_{$aspitSession->logonComCode()}_{$aspitSession->logonComName()}_{$aspitSession->logonUserId()}_{$aspitSession->logonUserName()}");
        $this->addJsStringParameter('FULLSTAR_ID', $fullstarId);
        $this->addJsStringParameter('FULLSTAR_USER_UUID', "{$aspitSession->logonComCode()}_{$aspitSession->logonUserId()}");
        $this->addJsStringParameter('FULLSTAR_COMPANY_NAME', "{$aspitSession->logonComCode()}_{$aspitSession->logonComName()}");
        $this->addJsStringParameter('FULLSTAR_USER_NAME', $aspitSession->logonUserId());
        $this->addJsStringParameter('FULLSTAR_USER_EMAIL', 'dummy@example.com');
        $this->addJsStringParameter('FULLSTAR_PLAN_NAME', 'plan');
        $this->addJsStringParameter('FULLSTAR_TAG', "{$aspitSession->logonUserType()}_{$userTypeNameList[$aspitSession->logonUserType()]}");

        //・AspitFoodViewとaspit_foodレイアウトを指定
        $this->viewBuilder()->setClassName('AspitFood');
        $this->viewBuilder()->setLayout('aspit_food');
    }

    /**
     * Aspitの業務画面の＜iframe＞初期表示の共通処理。
     *
     * 基本的に、 uploadXxx() 用。
     * initializeForIndexPage()とbeforeRender()の一部の処理を実行。
     */
    protected function initializeForIFrame()
    {
        //・AspitFoodViewを指定（レイアウトは指定しない）
        $this->viewBuilder()->setClassName('AspitFood');

        //・各種パスの初期化
        $programSubPath = str_replace('Controller', '', substr(get_class($this), 15));
        $this->programCss = str_replace(DS, '/', $programSubPath) . '.css';
        $this->programJs = str_replace(DS, '/', $programSubPath) . '.js';

        //・画面JavaScriptの変数初期化用配列の初期化
        $this->jsParameters = [
            'url'     => [],
            'string'  => [],
            'number'  => [],
            'boolean' => [],
        ];

        //・業務基盤View変数の設定
        $this->set([
            'programCss'   => $this->programCss,
            'programJs'    => $this->programJs,
            'revision'     => $this->revision,
            'module'       => $this->getModule(),
            'moduleCss'    => $this->getModuleCss(),
            'fcmode'       => $this->getFCMode(),
            'tenpoKubun'   => $this->getTenpoKubun(),
            'baseDate'     => $this->getBaseDate(),
            'isChoai'      => $this->isChoai(),
            'jsParameters' => $this->jsParameters,
        ]);
    }


    //region JavaScriptパラメータ用

    /**
     * 画面JavaScriptのURL変数初期化用パラメータ追加処理。
     *
     * @param string      $parameterName JavaScript変数名
     * @param string      $controller    コントローラー名
     * @param string      $action        アクション名
     * @param string|null $prefix        プレフィックス
     */
    protected function addJsUrlParameter(string $parameterName, string $controller, string $action, string $prefix = null)
    {
        if ($this->validateJsParameterName($parameterName)) {
            $this->jsParameters['url'][] = ['const' => $parameterName, 'controller' => $controller, 'action' => $action, 'prefix' => $prefix];
        }
    }

    /**
     * 画面JavaScriptの文字列変数初期化用パラメータ追加処理。
     *
     * @param string $parameterName JavaScript変数名
     * @param string $value         値
     */
    protected function addJsStringParameter(string $parameterName, string $value)
    {
        if ($this->validateJsParameterName($parameterName)) {
            $this->jsParameters['string'][] = ['const' => $parameterName, 'value' => $value];
        }
    }

    /**
     * 画面JavaScriptの数値変数初期化用パラメータ追加処理。
     *
     * @param string $parameterName JavaScript変数名
     * @param mixed  $value         値
     */
    protected function addJsNumberParameter(string $parameterName, $value)
    {
        if ($this->validateJsParameterName($parameterName)) {
            $this->jsParameters['number'][] = ['const' => $parameterName, 'value' => $value];
        }
    }

    /**
     * 画面JavaScriptのbool変数初期化用パラメータ追加処理。
     *
     * @param string $parameterName JavaScript変数名
     * @param bool   $value         値
     */
    protected function addJsBoolParameter(string $parameterName, bool $value)
    {
        if ($this->validateJsParameterName($parameterName)) {
            $this->jsParameters['boolean'][] = ['const' => $parameterName, 'value' => $value];
        }
    }

    /**
     * JavaScript変数名の命名チェック
     *
     * @param string $parameterName JavaScript変数名
     * @return bool ＮＧの場合false
     */
    private function validateJsParameterName(string $parameterName): bool
    {
        //先頭数字はＮＧ
        if (preg_match('/^\d/', $parameterName)) {
            return false;
        }
        //スペース、コンマ、疑問符、引用符はＮＧ
        /* @noinspection All 既存互換のため警告抑止 */
        if (preg_match('/[\s,\?\'"]/', $parameterName)) {
            return false;
        }
        //予約語チェック
        if (in_array($parameterName, ['abstract', 'boolean', 'break', 'byte', 'case', 'catch', 'char', 'class', 'const', 'continue', 'default', 'delete', 'do', 'double', 'else', 'extends', 'false', 'final', 'finally', 'float', 'for', 'function', 'goto', 'if', 'implements', 'import', 'in', 'instanceof', 'int', 'interface', 'long', 'native', 'new', 'null', 'package', 'private', 'protected', 'public', 'return', 'short', 'static', 'super', 'switch', 'synchronized', 'this', 'throw', 'throws', 'transient', 'true', 'try', 'typeof', 'var', 'void', 'while', 'with',])) {
            return false;
        }
        return true;
    }
    //endregion

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @noinspection PhpMissingReturnTypeInspection 既存互換のため警告抑止
     */
    public function beforeRender(Event $event)
    {
        /* @noinspection PhpUndefinedFieldInspection マジックメソッド */
        $action = $this->request->action;
        if ($action === 'index') {
            //・業務基盤View変数の設定
            $this->set([
                'urlOfBackToMenu' => $this->urlOfBackToMenu,
                'urlOfPortal'     => $this->urlOfPortal,
                'urlOfGlobalMenu' => $this->urlOfGlobalMenu,
                'urlOfLocalMenu'  => $this->urlOfLocalMenu,
                'programId'       => $this->getProgramId(),
                'programCss'      => $this->programCss,
                'programJs'       => $this->programJs,
                'revision'        => $this->revision,
                'browserTitle'    => $this->browserTitle,
                'mainTitle'       => $this->mainTitle,
                'subTitle'        => $this->subTitle,
                'isPopup'         => $this->isPopup(),
                'module'          => $this->getModule(),
                'moduleCss'       => $this->getModuleCss(),
                'fcmode'          => $this->getFCMode(),
                'tenpoKubun'      => $this->getTenpoKubun(),
                'baseDate'        => $this->getBaseDate(),
                'isChoai'         => $this->isChoai(),
                'isAspit'         => $this->isAspit(),
                'isTenpo'         => $this->isTenpo(),
                'jsParameters'    => $this->jsParameters,
            ]);
        }
        if ($action === 'index' || strpos($action, 'load') === 0) {
            if ($this->viewTheme) {
                //・ViewBuilderにテーマを指定
                $this->viewBuilder()->setTheme($this->viewTheme);
            }
        }
        //・BaseAspitControllerの処理を呼ぶ
        return parent::beforeRender($event);
    }

    /**
     * @return string ブラウザタイトル
     */
    public function getBrowserTitle(): string
    {
        return $this->browserTitle;
    }

    /**
     * リクエストからのFCMode取得処理。
     *
     * @return string FCMode。
     */
    protected function getFCModeByRequest(): string
    {
        $fcmode = null;
        if ($this->request->is('get')) {
            $fcmode = $this->request->getQuery('fcmode');
        }
        if ($this->request->is('post')) {
            $fcmode = $this->request->getData('fcmode');
        }
        if (!$fcmode) {
            $fcmode = FcMode::NORMAL;
        }
        return $fcmode;
    }

    /**
     * 帳合仕入先かどうかの判定処理。
     *
     * リクエストから判定する。
     *
     * @return bool 帳合仕入先の場合true、そうでない場合false。
     */
    protected function isChoai(): bool
    {
        $isChoai = false;
        if ($this->request->is('get')) {
            $isChoai = boolval($this->request->getQuery('isChoai', false));
        }
        if ($this->request->is('post')) {
            $isChoai = boolval($this->request->getData('isChoai', false));
        }
        return $isChoai;
    }

    /**
     * Requestがポップアップ要求かどうかの取得処理。
     *
     * @return bool ポップアップ要求のばあいtrue
     */
    protected function isPopupRequest(): bool
    {
        if ($this->request->getQuery('popup') === '1' || $this->request->getData('popup') === '1') {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            return true;
        } else {
            return false;
        }
    }

    /**
     * 一時的に使用可能なアップロードフォルダパスの取得処理。
     *
     * このメソッドはディレクトリを作成しない。
     *
     * @return string アップロードフォルダパス。
     */
    protected function getUploadFolderPath(): string
    {
        return TMP_UPLOAD . date_create()->format(DateTimeUtility::TIME_STRING_FORMAT) . '_' . $this->request->session()->id() . DS;
    }

    //region ログオン情報取得のシンタックスシュガー

    /**
     * Aspit管理者か否かの返却。
     *
     * @return bool Aspit管理者の場合True。
     */
    public function isAspit(): bool
    {
        $aspitSession = new AspitSession($this->request->session());
        return ($aspitSession->logonUserType() === UserType::ASPIT);
    }

    /**
     * 店舗ユーザログオンか否かの返却。
     *
     * @return bool 店舗ユーザログオンの場合True。
     */
    public function isTenpo(): bool
    {
        $aspitSession = new AspitSession($this->request->session());
        return ($aspitSession->workUserType() === UserType::TENPO);
    }

    /**
     * ログオン企業CD（または仕入先CD）の返却。
     *
     * 正確には、作業ユーザ企業CD。
     * （※管理者の場合に値が違う）
     *
     * @return string ログオン企業CD（または仕入先CD）。
     */
    public function getWorkComCode(): string
    {
        $aspitSession = new AspitSession($this->request->session());
        return $aspitSession->workComCode();
    }

    /**
     * ログオン企業CDの数値型返却。
     *
     * @return int ログオン企業CD。
     * @deprecated 今後はgetWorkComCode()を使用してください。
     */
    public function getLogonKigyoCode(): int
    {
        $aspitSession = new AspitSession($this->request->session());
        return (int)$aspitSession->workComCode();
    }

    /**
     * ログオン店舗CD（または営業所CD）の返却。
     *
     * 正確には、作業ユーザ店舗CD。
     * （※管理者の場合に値が違う）
     *
     * @return string ログオン店舗CD（または営業所CD）。
     */
    public function getWorkBrcCode(): string
    {
        $aspitSession = new AspitSession($this->request->session());
        return $aspitSession->workBrcCode();
    }

    /**
     * ログオン店舗CD（または営業所CD）の数値型返却。
     *
     * @return int ログオン店舗CD（または営業所CD）。
     * @deprecated 今後はgetWorkBrcCode()を使用してください。
     */
    public function getLogonTenpoCode(): int
    {
        $aspitSession = new AspitSession($this->request->session());
        return (int)$aspitSession->workBrcCode();
    }

    /**
     * ログオンユーザIDの返却。
     *
     * @return string ログオンユーザID。
     */
    public function getLogonUserId(): string
    {
        $aspitSession = new AspitSession($this->request->session());
        return $aspitSession->logonUserId();
    }
    //endregion


    //region セッションキャッシュ操作
    /**
     * セッションキャッシュへの情報格納処理。
     *
     * @param string $sessionKey 情報格納用のキー
     * @param mixed  $value      格納する情報
     */
    protected function saveSessionCache(string $sessionKey, $value)
    {
        $name = $sessionKey ? $this->getProgramId() . '.' . $sessionKey : $this->getProgramId();
        $this->request->session()->write($name, $value);

    }

    /**
     * セッションキャッシュからの情報取得処理。
     *
     * @param string $sessionKey 情報格納用のキー
     * @return array|string|null 取得した情報
     */
    protected function loadSessionCache(string $sessionKey)
    {
        $name = $sessionKey ? $this->getProgramId() . '.' . $sessionKey : $this->getProgramId();
        return $this->request->session()->read($name);
    }

    /**
     * セッションキャッシュの情報削除処理。
     *
     * @param string $sessionKey 情報格納用のキー
     */
    protected function deleteSessionCache(string $sessionKey)
    {
        $name = $sessionKey ? $this->getProgramId() . '.' . $sessionKey : $this->getProgramId();
        $this->request->session()->delete($name);
    }
    //endregion


    //region 帳票出力とコマンド起動用
    /**
     * 帳票出力要求処理。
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
                                  int    $connectionNo = ConnectionNo::STANDARD): array
    {
        //コマンドの組み立て
        switch ($connectionNo) {
            case ConnectionNo::EXTEND:
                $svfBat = Configure::read('Aspit.path.svfBatPath.Extend');
                break;
            case ConnectionNo::KINTAI:
                $svfBat = Configure::read('Aspit.path.svfBatPath.Kintai');
                break;
            case ConnectionNo::SEIKYU:
                $svfBat = Configure::read('Aspit.path.svfBatPath.Seikyu');
                break;
            case ConnectionNo::STANDARD:
            default:
                $svfBat = Configure::read('Aspit.path.svfBatPath.Standard');
                if (!$svfBat) {
                    $svfBat = Configure::read('Aspit.path.svfBat');
                }
                break;
        }
        if ($pdfFileName) {
            //ファイル名に使用不可の文字「\」「/」「:」「*」「?」「"」「<」「>」「|」を除去する。
            $pdfFileName = preg_replace('/[\\\\\/:*?"<>|]/', '', $pdfFileName);
        } else {
            $pdfFileName = $this->createPdfFileName();
        }
        $itemBreak = implode(':', $itemBreakList);
        /** @noinspection PhpUnusedLocalVariableInspection 既存互換のため警告抑止 */
        $itemAssign = $result = implode(':', array_map(function ($key, $value) {
            return $key . ';' . $value;
        }, array_keys($itemAssignList), array_values($itemAssignList)));
        $sql = str_replace("\n", ' ', $pdfSql);
        /** @noinspection PhpUnnecessaryCurlyVarSyntaxInspection 既存互換のため警告抑止 */
        $command = "{$svfBat} {$this->getLogonUserId()} {$this->getProgramId()} \"{$pdfFileName}\" {$layoutFileName} \"{$sql}\" {$formatOfPage} {$formatOfDate} {$formatOfTime} \"{$itemBreak}\" \"{$itemAssign}\" \"{$outputDateTime}\"";

        //[Z_バッチ起動サービス管理]にレコード登録＆処理ID取得
        $result = $this->requestBatchCommand($command);
        if ($result['resultCode'] === CODE_SUCCESSFUL) {
            $result['fileName'] = $pdfFileName;
        }
        return $result;
    }

    /**
     * 帳票出力要求処理（複数レイアウト対応用）。
     *
     * $layoutListは以下のようなデータ
     * [
     * [
     *  'layout'         => 'sample_1.xml',
     *  'sql'            => 'SELECT * FROM ...(省略)',
     *  'itemBreakList'  => ['項目1', '項目2', '項目3'],
     *  'itemAssignList' => ['出力単位'=>2, '部門表示ﾌﾗｸﾞ'=>1, '理論値表示ﾌﾗｸﾞ'=>1],
     * ],
     * [
     *  'layout'         => 'sample_2.xml',
     *  'sql'            => 'SELECT * FROM ...(省略)',
     *  'itemBreakList'  => [],
     *  'itemAssignList' => [],
     * ],
     * ]
     * 上記のitemBreakList、itemAssignListは省略可。
     *
     * @param int    $connectionNo   接続番号
     * @param array  $layoutList     レイアウトリスト[['layout'=>レイアウトファイル名, 'sql'=>帳票SQL文字列, 'itemBreakList'=>改行項目リスト, 'itemAssignList'=>代入項目・値リスト],...]
     * @param string $formatOfPage   出力形式(ページ数)（※0:無し、1:n、2:n/m(規定値)）
     * @param string $formatOfDate   出力形式(日付)（※0:無し、1:yyyy/mm/dd、2:yy/mm/dd、3:yyyy年mm月dd日(規定値)、4:yy年mm月dd日）
     * @param string $formatOfTime   出力形式(時間)（※0:無し、1:hh24:mm(規定値)、2:AM/PM hh:mm）
     * @param string $outputDateTime 指定出力日時（※未指定可）
     * @param string $pdfFileName    帳票PDFファイル名（※原則指定しない事）
     * @return array ['resultCode'=>結果コード,'resultMessage'=>結果メッセージ,'batchId'=>バッチ処理ID,'fileName'=>ファイル名]
     */
    protected function requestPdfMulti(int    $connectionNo,
                                       array  $layoutList,
                                       string $formatOfPage = FormatOfPage::CURRENT_PER_TOTAL,
                                       string $formatOfDate = FormatOfDate::YYYY_MM_DD_JP,
                                       string $formatOfTime = FormatOfTime::HH24_MM,
                                       string $outputDateTime = '',
                                       string $pdfFileName = ''): array
    {
        if (!$layoutList) {
            return ['resultCode' => CODE_COMMAND_ERROR, 'resultMessage' => $this->getMessage(CODE_INVALID_ARGUMENT, 'layoutList'), 'batchId' => ''];
        }

        //コマンドの組み立て
        switch ($connectionNo) {
            case ConnectionNo::EXTEND:
                $svfBat = Configure::read('Aspit.path.svfBatPath.Extend');
                break;
            case ConnectionNo::KINTAI:
                $svfBat = Configure::read('Aspit.path.svfBatPath.Kintai');
                break;
            case ConnectionNo::SEIKYU:
                $svfBat = Configure::read('Aspit.path.svfBatPath.Seikyu');
                break;
            case ConnectionNo::STANDARD:
            default:
                $svfBat = Configure::read('Aspit.path.svfBatPath.Standard');
                if (!$svfBat) {
                    $svfBat = Configure::read('Aspit.path.svfBat');
                }
                break;
        }
        if ($pdfFileName) {
            //ファイル名に使用不可の文字「\」「/」「:」「*」「?」「"」「<」「>」「|」を除去する。
            $pdfFileName = preg_replace('/[\\\\\/:*?"<>|]/', '', $pdfFileName);
        } else {
            $pdfFileName = $this->createPdfFileName();
        }
        $command = "$svfBat {$this->getLogonUserId()} {$this->getProgramId()} \"$pdfFileName\"";
        for ($idx = 0; $idx < count($layoutList); $idx++) {
            $obj = $layoutList[$idx] + ['itemBreakList' => [], 'itemAssignList' => []];
            $layoutFileName = $obj['layout'];
            $sql = str_replace("\n", ' ', $obj['sql']);
            $itemBreak = implode(':', $obj['itemBreakList']);
            $itemAssign = implode(':', array_map(function ($key, $value) {
                return $key . ';' . $value;
            }, array_keys($obj['itemAssignList']), array_values($obj['itemAssignList'])));

            if ($idx === 0) {
                $command .= " $layoutFileName \"$sql\" $formatOfPage $formatOfDate $formatOfTime \"$itemBreak\" \"$itemAssign\" \"$outputDateTime\"";
            } else {
                $command .= " $layoutFileName \"$sql\" \"$itemBreak\" \"$itemAssign\"";
            }
        }

        //[Z_バッチ起動サービス管理]にレコード登録＆処理ID取得
        $result = $this->requestBatchCommand($command);
        if ($result['resultCode'] === CODE_SUCCESSFUL) {
            $result['fileName'] = $pdfFileName;
        }
        return $result;
    }

    /**
     * 帳票PDFファイル名を生成する。
     *
     * `SVF_yyyyMMddHHmmssFFFFFF-AspitId.pdf` からファイル名禁則文字を除去したもの。
     *
     * @return string
     */
    protected function createPdfFileName(): string
    {
        $pdfFileName = 'SVF' . date_create()->format(DateTimeUtility::TIME_STRING_FORMAT) . '-' . $this->getAspitSession()->aspitId() . '.pdf';
        //ファイル名に使用不可の文字「\」「/」「:」「*」「?」「"」「<」「>」「|」を除去する。
        /** @noinspection PhpUnnecessaryLocalVariableInspection 既存互換のため警告抑止 */
        $pdfFileName = preg_replace('/[\\\\\/:*?"<>|]/', '', $pdfFileName);
        return $pdfFileName;
    }

    /**
     * コマンド起動要求処理。
     *
     * コマンドに{batchId}が含まれる場合、バッチ処理ID で置換します。
     *
     * @param string $command コマンド
     * @return array ['resultCode'=>結果コード,'resultMessage'=>結果メッセージ,'batchId'=>バッチ処理ID]
     */
    protected function requestBatchCommand(string $command): array
    {
        try {
            //[Z_バッチ起動サービス管理]にレコード登録＆処理ID取得
            $batchId = $this->insertBatchCommand($command);
        } catch (AspitException $e) {
            $this->logger->error("requestBatchCommand failed. code={$e->getCode()}, message={$e->getMessage()}");
            return ['resultCode' => CODE_COMMAND_ERROR, 'resultMessage' => $this->getMessage(CODE_COMMAND_ERROR), 'batchId' => ''];
        }
        //AspitBatchStartServiceに処理IDを通知
        return $this->requestBatchCommandByBatchId($batchId);
    }

    /**
     * [Z_バッチ起動サービス管理]へのコマンド登録処理。
     *
     * コマンドに{batchId}が含まれる場合、バッチ処理ID で置換します。
     *
     * @param string $command コマンド
     * @return string バッチ処理ID
     * @throws AspitException DBエラー発生時
     */
    protected function insertBatchCommand(string $command): string
    {
        //[Z_バッチ起動サービス管理]にレコード登録＆処理ID取得
        $batchDao = new ZBatchServiceDao($this);
        return $batchDao->insertCommand($this->getProgramId(), $command);
    }

    /**
     * バッチ処理IDによるコマンド起動要求処理。
     *
     * @param string $batchId バッチ処理ID
     * @return array ['resultCode'=>結果コード,'resultMessage'=>結果メッセージ,'batchId'=>バッチ処理ID]
     */
    protected function requestBatchCommandByBatchId(string $batchId): array
    {
        try {
            //AspitBatchStartServiceに処理IDを通知
            $ip = Configure::read('Aspit.batch.StartService.ip');
            $port = Configure::read('Aspit.batch.StartService.port');
            // ソケット接続
            if (($socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP)) === false) {
                //ソケットの作成に失敗
                $socketErrorCode = socket_last_error();
                $message = 'ソケットの作成に失敗しました。' . "コード={$socketErrorCode}：";
                $message .= trim(mb_convert_encoding(socket_strerror($socketErrorCode), 'UTF-8', 'SJIS,ASCII,JIS,EUC-JP,UTF-8'));
                throw new AspitSocketException($message);
            }
            if (socket_connect($socket, $ip, $port) === false) {
                //ソケットの接続に失敗
                $socketErrorCode = socket_last_error();
                $message = 'AspitBatchStartServiceへの接続に失敗しました。' . "コード={$socketErrorCode}：";
                $message .= trim(mb_convert_encoding(socket_strerror($socketErrorCode), 'UTF-8', 'SJIS,ASCII,JIS,EUC-JP,UTF-8'));
                throw new AspitSocketException($message);
            }
            // 非ブロックモードに設定
            socket_set_nonblock($socket);
            //処理ID送信
            $socket_write = socket_write($socket, $batchId, strlen($batchId));
            if ($socket_write !== strlen($batchId)) {
                if ($socket_write === false) {
                    $this->logger->info("【保守対応】処理ID送信に失敗しました。");
                    $this->logger->info(socket_strerror(socket_last_error()));
                } else {
                    /** @noinspection PhpUnnecessaryCurlyVarSyntaxInspection 既存互換のため警告抑止 */
                    $this->logger->info("【保守対応】処理ID送信結果  送信サイズ(byte)：{$socket_write}");
                    /** @noinspection PhpUnnecessaryCurlyVarSyntaxInspection 既存互換のため警告抑止 */
                    $this->logger->info("                                      処理ID：{$batchId}");
                }
            }
            //通信終了
            socket_close($socket);
            //結果返却
            return ['resultCode' => CODE_SUCCESSFUL, 'resultMessage' => '', 'batchId' => $batchId];
        } catch (AspitException $e) {
            $this->logger->error("requestBatchCommand failed. code={$e->getCode()}, message={$e->getMessage()}");
            return ['resultCode' => CODE_COMMAND_ERROR, 'resultMessage' => $this->getMessage(CODE_COMMAND_ERROR), 'batchId' => ''];
        }
    }

    /**
     * バッチ処理の問い合わせ結果を取得する。
     *
     * @param string $batchId バッチ処理ID
     * @return array ['resultCode'=>結果コード,'resultMessage'=>結果メッセージ, 'processingRate'=>バッチ処理進捗率]
     */
    protected function selectBatchStatus(string $batchId): array
    {
        try {
            //[Z_バッチ起動サービス管理].[ステータス]を取得
            $batchDao = new ZBatchServiceDao($this);
            $statusAndRate = $batchDao->selectStatusAndProcessingRate($batchId);
            $status = $statusAndRate['ステータス'];
            $processingRate = $statusAndRate['バッチ処理進捗率'];
            //バッチ実行ステータス（0：コマンド受信前、1：コマンド受信済、2：外部処理開始済、3：外部処理終了、8：コマンドエラー、9：起動失敗）
            switch ($statusAndRate['ステータス']) {
                case BatchServiceStatus::COMMAND_RECEIVED:
                case BatchServiceStatus::EXECUTE_STARTED:
                    return ['resultCode' => CODE_PROCESSING, 'resultMessage' => $this->getMessage(CODE_PROCESSING), 'processingRate' => $processingRate];
                case BatchServiceStatus::EXECUTE_FINISHED:
                    return ['resultCode' => CODE_SUCCESSFUL, 'resultMessage' => '', 'processingRate' => $processingRate];
                case BatchServiceStatus::PARAMETER_ERROR:
                    /** @noinspection PhpUnnecessaryCurlyVarSyntaxInspection 既存互換のため警告抑止 */
                    $this->logger->error("selectBatchStatus failed. status={$status}, コマンドエラー");
                    return ['resultCode' => CODE_COMMAND_ERROR, 'resultMessage' => $this->getMessage(CODE_COMMAND_ERROR), 'processingRate' => $processingRate];
                default:
                    /** @noinspection PhpUnnecessaryCurlyVarSyntaxInspection 既存互換のため警告抑止 */
                    $this->logger->error("selectBatchStatus failed. status={$status}, 起動失敗");
                    return ['resultCode' => CODE_COMMAND_ERROR, 'resultMessage' => $this->getMessage(CODE_COMMAND_ERROR), 'processingRate' => $processingRate];
            }
        } catch (AspitException $e) {
            $this->logger->error("selectBatchStatus failed. code={$e->getCode()}, message={$e->getMessage()}");
            return ['resultCode' => CODE_COMMAND_ERROR, 'resultMessage' => $this->getMessage(CODE_COMMAND_ERROR), 'processingRate' => 0];
        }
    }

    /**
     * バッチ処理の問い合わせ結果取得および、帳票ファイルの存在チェックを行う。
     *
     * @param string $batchId  バッチ処理ID
     * @param string $fileName ファイル名
     * @return array ['resultCode'=>結果コード,'resultMessage'=>結果メッセージ]
     */
    protected function selectBatchStatusAndCheckPdf(string $batchId, string $fileName): array
    {
        $result = $this->selectBatchStatus($batchId);
        if ($result['resultCode'] === CODE_SUCCESSFUL) {
            $filePath = AspitPath::getPathOfPdf() . DS . $fileName;
            if (!file_exists($filePath)) {
                /** @noinspection PhpUnnecessaryCurlyVarSyntaxInspection 既存互換のため警告抑止 */
                $this->logger->error("帳票作成処理がエラーになりました。ファイル名={$fileName}");
                return ['resultCode' => CODE_COMMAND_ERROR, 'resultMessage' => $this->getMessage(CODE_COMMAND_ERROR)];
            }
        }
        return $result;
    }
    //endregion

    //getGetsudo()とgetGetsudoDate()とgetGetsudoDateByDate()を追加
    use GetsudoTrait;

    //getNendoByDate()とgetNendoByGetsudo()とgetNendoGetsudoByNendo()とgetNendoDateByNendo()を追加
    use NendoTrait;
}
