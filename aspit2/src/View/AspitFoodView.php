<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\View;

//インポート
use App\Common\Enum\ExtJsLib;
use App\View\Helper\AspitFoodHelper;
use App\View\Helper\AspitPaginatorHelper;

/**
 * Aspit業務基盤ビュー。
 *
 * @property AspitFoodHelper      $AspitFood
 * @property AspitPaginatorHelper $AspitPaginator
 * @category AppView
 * @version  Rev 18.1.15  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.4.6   No.18_009 分類別仕入実績スマホ対応 aspit_food_theme_css、program_theme_cssを追加 by 吉村
 * @version  Rev 18.4.12  No.17_081 新サーバー移行作業 (s-823) CSSファイル・JSファイルのリビジョン管理の外部化 by 吉村
 * @version  Rev 18.11.28 No.17_088 勤怠大改修PJ_2次（s-682） getCssRevision()をprotectedに修正 by 吉村
 * @version  Rev 19.1.9   No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) addModuleJsList()等の追加 by 吉村
 * @version  Rev 19.1.30  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) addExtJsLib()等の追加 by 吉村
 * @version  Rev 19.2.25  No.17_088 勤怠大改修PJ_2次（s-682） タブレットの場合、常に$aspit_food_theme_css・$program_theme_css を追加 by 吉村
 */
class AspitFoodView extends AspitView
{
    /** @var array モジュール部品JSリスト。 */
    private $_moduleJsNameList = [];
    /** @var array 検索レイヤ種別リスト。 */
    private $_searchLayerTypeList = [];
    /** @var array 外部JSライブラリリスト。 */
    private $_extJsLibList = [];

    /**
     * 初期処理。
     *
     * @return void
     */
    public function initialize()
    {
        parent::initialize();
        $this->loadHelper('AspitFood');
        $this->loadHelper('AspitPaginator');

        //・CSSパスの作成
        $path = 'Food/aspit_Food.css';
        $aspit_food_css = $this->createCssPath($path, $this->getCssRevision($path));
        $aspit_food_theme_css = '';
        if ($this->theme) {
            $aspit_food_theme_css = str_replace('.css', '_' . $this->theme . '.css', $aspit_food_css);
        } elseif ($this->isTablet()) {
            $aspit_food_theme_css = str_replace('.css', '_tablet.css', $aspit_food_css);
        }
        $path = $this->get('moduleCss');
        $category_css = $this->createCssPath($path, $this->getCssRevision($path));
        $path = $this->get('programCss');
        $program_css = $this->createCssPath($path, $this->get('revision'));
        $program_theme_css = '';
        if ($this->theme) {
            $program_theme_css = str_replace('.css', '_' . $this->theme . '.css', $program_css);
        } elseif ($this->isTablet()) {
            $program_theme_css = str_replace('.css', '_tablet.css', $program_css);
        }
        //・JSパスの作成
        $message_js = $this->createJsPath('lib/aspit-message.js', MESSAGE_REVISION);
        $path = 'Food/aspit_Food.js';
        $aspit_food_js = $this->createJsPath($path, $this->getJsRevision($path));
        $path = $this->get('programJs');
        $program_js = $this->createJsPath($path, $this->get('revision'));
        //・View変数に追加
        $this->set(compact('aspit_food_css', 'aspit_food_theme_css', 'category_css', 'program_css', 'program_theme_css', 'message_js', 'aspit_food_js', 'program_js'));
    }

    /**
     * モジュール部品JSの追加処理。
     *
     * @param string $module モジュール
     * @param string $jsName JS部品特定用名称
     */
    public function addModuleJsList(string $module, string $jsName)
    {
        $this->_moduleJsNameList[] = $module . '/' . $jsName;
    }

    /**
     * モジュール部品JS用のURL変数初期化用パラメータ追加処理。
     *
     * @param string $parameterName JavaScript変数名
     * @param string $module        モジュール
     * @param string $jsName        JS部品特定用名称
     * @param string $action        アクション名
     */
    public function addModuleJsUrl(string $parameterName, string $module, string $jsName, string $action)
    {
        //先頭数字はＮＧ
        if (preg_match('/^\d/', $parameterName)) {
            return;
        }
        //スペース、コンマ、疑問符、引用符はＮＧ
        if (preg_match('/[\s,\?\'"]/', $parameterName)) {
            return;
        }
        //予約語チェック
        if (in_array($parameterName, ['abstract', 'boolean', 'break', 'byte', 'case', 'catch', 'char', 'class', 'const', 'continue', 'default', 'delete', 'do', 'double', 'else', 'extends', 'false', 'final', 'finally', 'float', 'for', 'function', 'goto', 'if', 'implements', 'import', 'in', 'instanceof', 'int', 'interface', 'long', 'native', 'new', 'null', 'package', 'private', 'protected', 'public', 'return', 'short', 'static', 'super', 'switch', 'synchronized', 'this', 'throw', 'throws', 'transient', 'true', 'try', 'typeof', 'var', 'void', 'while', 'with',])) {
            return;
        }
        $jsParameters = $this->get('jsParameters');
        $jsParameters['url'][] = ['const' => $parameterName, 'controller' => $jsName, 'action' => $action, 'prefix' => 'food/' . strtolower($module)];
        $this->set('jsParameters', $jsParameters);
    }

    /**
     * 検索レイヤ種別の追加処理。
     *
     * index.ctpでの使用が前提。明細部や検索レイヤでは使用できない。
     *
     * @param string $searchLayerType 検索レイヤ種別
     */
    public function addSearchLayerList(string $searchLayerType)
    {
        $this->_searchLayerTypeList[] = $searchLayerType;
    }

    /**
     * 外部JSライブラリの追加処理。
     *
     * @param string $extJsLib 外部JSライブラリ指定。ExtJsLibの定数を指定すること。
     */
    public function addExtJsLib(string $extJsLib)
    {
        $this->_extJsLibList[] = $extJsLib;
    }

    /**
     * モジュール部品JSパスのリスト取得処理。
     *
     * @return string[] モジュール部品JSパスのリスト
     */
    public function getModuleJsPathList(): array
    {
        $moduleJsNameList = array_unique($this->_moduleJsNameList);
        $moduleJsPathList = [];
        foreach ($moduleJsNameList as $moduleJsName) {
            $moduleJsPathList[] = 'Food/' . $moduleJsName . '.js';
        }
        return $moduleJsPathList;
    }

    /**
     * 検索レイヤJSパスのリスト取得処理。
     *
     * @return string[] 検索レイヤJSパスのリスト
     */
    public function getSearchLayerJsPathList(): array
    {
        $searchLayerTypeList = array_unique($this->_searchLayerTypeList);
        $searchLayerJsPathList = [];
        foreach ($searchLayerTypeList as $searchLayerType) {
            $searchLayerJsPathList[] = 'Food/Api/' . $searchLayerType . '.js';
        }
        return $searchLayerJsPathList;
    }

    /**
     * 外部JSライブラリパスのリスト取得処理。
     *
     * @return string[] 外部JSライブラリパスのリスト
     */
    public function getExtJsLibPathList(): array
    {
        $extJsLibList = array_unique($this->_extJsLibList);
        $extJsLibPathList = [];
        $list = ExtJsLib::getList();
        foreach ($extJsLibList as $extJsLib) {
            if (array_key_exists($extJsLib, $list)) {
                $extJsLibPathList[] = 'lib/' . $list[$extJsLib];
            }
        }
        return $extJsLibPathList;
    }

    /**
     * CSSファイルのリビジョン管理用。
     *
     * @param string $path CSSファイルのパス。
     * @return string CSSファイルのリビジョン。
     */
    protected function getCssRevision(string $path): string
    {
        $array = $GLOBALS['aspit_Revision_css_food'];
        if (array_key_exists($path, $array)) {
            return $array[$path];
        } else {
            return '';
        }
    }

    /**
     * JSファイルのリビジョン管理用。
     *
     * @param string $path JSファイルのパス。
     * @return string JSファイルのリビジョン。
     */
    protected function getJsRevision(string $path): string
    {
        $array = $GLOBALS['aspit_Revision_js_food'];
        if (array_key_exists($path, $array)) {
            return $array[$path];
        } else {
            return '';
        }
    }

    /**
     * メッセージの取得処理。
     *
     * @param int   $code       メッセージのコード。
     * @param mixed $parameters 置換用のパラメータ。
     * @return string 取得メッセージ。
     */
    protected function getMessage(int $code, ...$parameters): string
    {
        return getAspitMessage($code, ...$parameters);
    }
}
