<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\View\Helper;

//インポート
use Cake\View\Helper;
use App\Common\Enum\Food\Seikyu\OnOff;
use App\Common\Enum\Food\Seikyu\ModuleKind;

/**
 * ASPIT業務共通部品としてのヘルパー
 *
 * @property FormHelper $Form
 * @property HtmlHelper $Html
 * @property UrlHelper  $Url
 * @category Helper
 * @version  Rev 0.0.1  AspitFoodHelperを継承して作成
 * @version  Rev 0.1.0  権限関連実装　ASPIT_INVOICE-281　中村
 */
class AspitSeikyuHelper extends Helper
{
    //使用ヘルパー
    var $helpers = ['Html', 'Form'];

    /**
     * 項目エラー表示
     *
     * 指定されたフィールド名のエラーが$arrErrorListにあれば、
     * 表示タグとエラーメッセージを併せてを返す
     *
     * $arrErrorList：コントローラでView変数にしておく
     *
     * @param string $strFieldName 表示するフィールド名（階層がある場合は「/」で区切る）
     * @param array $arrErrorList エラー配列。無ければView変数「$arrErrorList」を代入
     * @return string 対応内容あり：表示タグ、対応内容無し：空文字
     */
    public function fieldsError(string $strFieldName = "", array $arrErrorList = []): string
    {
        //権限設定ビュー変数取得
        if(empty($arrErrorList)) $arrErrorList = $this->_View->get('arrErrorList');

        //無ければ空で返す
        if(empty($arrErrorList['fields']))
            return "";

        //階層チェック
        $arrErrorListTerget = $arrErrorList['fields'];
        $arrExpField = explode('/', $strFieldName);
        if(count($arrExpField) > 1)
        {
            for($i = 0; $i < count($arrExpField); $i++)
            {
                //無ければ空で返す
                if(empty($arrErrorListTerget[$arrExpField[$i]]))
                    return "";

                //あれば再代入
                $arrErrorListTerget = $arrErrorListTerget[$arrExpField[$i]];
            }
        }

        //内容があればタグを返す
        if(!empty($arrErrorListTerget))
        {
            return '<span class="error_area_item">' . implode('<br/>', $arrErrorListTerget) . '</span>';
        }

        //無ければ空で返す
        return "";
    }

    /**
     * ヘルプメッセージ表示
     *
     * 指定されたフィールドIDのﾍﾙﾌﾟﾒｯｾｰｼﾞが$arrHelpMessageListにあれば、
     * 表示タグとヘルプメッセージを併せてを返す
     *
     * @param array $arrHelpMessageList ヘルプメッセージ一覧（呼び出し元画面で画面IDで全件抽出しておく）
     * @param string $strFieldId ヘルプメッセージのキー
     */
    public function setHelpMessage(array $arrHelpMessageList, string $strFieldId = ""): string
    {
        $strReturn = "";
        $strMessage = "";

        //ﾍﾙﾌﾟﾒｯｾｰｼﾞがない場合、項目IDが見つからなかった場合は空で返す
        if(count($arrHelpMessageList) > 0)
        {
            foreach ($arrHelpMessageList as $row):
                if($row['項目ID'] === $strFieldId)
                {
                    $row['HELP利用有無'] = (int)$row['HELP利用有無'];
                    //利用有無の判定
                    if($row['HELP利用有無'] === OnOff::ON)
                    {
                        //抽出したﾒｯｾｰｼﾞにHTMLﾀｸﾞが含まれる場合に有効にしたいため、HTMLｴﾝﾃｨﾃｨに変換しない
                        $strMessage = $row['HELPﾒｯｾｰｼﾞ'];
                    }
                    //項目IDがキー項目の一つなので、項目IDが見つかった時点で終了
                    break;
                }
            endforeach;
        }

        //内容があればタグを返す
        if($strMessage !== ""){
            $strReturn = "<div class='tooltip help' title='";
            $strReturn = $strReturn .$strMessage;
            $strReturn = $strReturn ."'></div>";
        }

        return $strReturn;
    }

    /**
     * 権限処理　指定の権限を返す
     *
     * @param string $strProgramId 機能ID
     * @param string $strAuthType 権限種別：ref/参照、reg/登録、app/承認、rel/公開、dl/ダウンロード
     * @return bool 権限値：true/あり、false/なし
     */
    public function chkFncAuth(string $strProgramId = "", string $strAuthType = "ref"): bool
    {
        //権限設定ビュー変数取得
        $arrFncAuth = $this->_View->get('arrFncAuth');

        //権限設定が無ければfalseを返す
        if(empty($arrFncAuth[$strProgramId][$strAuthType]))
        {
            return false;
        }
        //権限を返す
        return $arrFncAuth[$strProgramId][$strAuthType];
    }

    /**
     * 権限処理　送信ボタン表示
     * $Form->submitのラッパー
     * 権限があれば送信ボタンを表示
     *
     * @param string $strProgramId リンク先機能ID
     * @param string $strAuthType 権限種別：ref/参照、reg/登録、app/承認、rel/公開、dl/ダウンロード
     * @param string $strCaption $Form->submitのパラメータ
     * @param array $arrOptions $Form->submitのパラメータ
     */
    public function funcAuthSubmit(string $strProgramId = "", string $strAuthType = "ref", string $strCaption = "", array $arrOptions = [])
    {
        //class名追加
        $arrOptions['class'] = (empty($arrOptions['class'])? "": $arrOptions['class'] . " ") . "btn_green";

        if($this->chkFncAuth($strProgramId, $strAuthType))
        {
            return $this->Form->submit(
                $strCaption,
                $arrOptions
            );
        }
        return "";
    }

    /**
     * 権限処理　参照ボタン表示
     * $Form->funcAuthSubmitのラッパー
     * 参照権限があれば送信ボタンを表示
     *
     * @param string $strProgramId リンク先機能ID
     * @param string $strCaption $Form->submitのパラメータ
     * @param array $arrOptions $Form->submitのパラメータ
     */
    public function refSubmit(string $strProgramId = "", string $strCaption = "参照", array $arrOptions = [])
    {
        return $this->funcAuthSubmit($strProgramId, "ref", $strCaption, $arrOptions);
    }

    /**
     * 権限処理　登録ボタン表示
     * $Form->funcAuthSubmitのラッパー
     * 登録権限があれば送信ボタンを表示
     *
     * @param string $strProgramId リンク先機能ID
     * @param string $strCaption $Form->submitのパラメータ
     * @param array $arrOptions $Form->submitのパラメータ
     */
    public function regSubmit(string $strProgramId = "", string $strCaption = "登録", array $arrOptions = [])
    {
        return $this->funcAuthSubmit($strProgramId, "reg", $strCaption, $arrOptions);
    }

    /**
     * 権限処理　承認ボタン表示
     * $Form->funcAuthSubmitのラッパー
     * 承認権限があれば送信ボタンを表示
     *
     * @param string $strProgramId リンク先機能ID
     * @param string $strCaption $Form->submitのパラメータ
     * @param array $arrOptions $Form->submitのパラメータ
     */
    public function appSubmit(string $strProgramId = "", string $strCaption = "承認", array $arrOptions = [])
    {
        return $this->funcAuthSubmit($strProgramId, "app", $strCaption, $arrOptions);
    }

    /**
     * 権限処理　公開ボタン表示
     * $Form->funcAuthSubmitのラッパー
     * 公開権限があれば送信ボタンを表示
     *
     * @param string $strProgramId リンク先機能ID
     * @param string $strCaption $Form->submitのパラメータ
     * @param array $arrOptions $Form->submitのパラメータ
     */
    public function relSubmit(string $strProgramId = "", string $strCaption = "公開", array $arrOptions = [])
    {
        return $this->funcAuthSubmit($strProgramId, "rel", $strCaption, $arrOptions);
    }

    /**
     * 権限処理　ダウンロードボタン表示
     * $Form->funcAuthSubmitのラッパー
     * ダウンロード権限があれば送信ボタンを表示
     *
     * @param string $strProgramId リンク先機能ID
     * @param string $strCaption $Form->submitのパラメータ
     * @param array $arrOptions $Form->submitのパラメータ
     */
    public function dlSubmit(string $strProgramId = "", string $strCaption = "ダウンロード", array $arrOptions = [])
    {
        return $this->funcAuthSubmit($strProgramId, "dl", $strCaption, $arrOptions);
    }

    /**
     * 権限処理　リンク表示
     * $Html->linkのラッパー
     * リンク先の権限があればリンクを表示
     *
     * @param string $strAuthType 権限種別：ref/参照、reg/登録、app/承認、rel/公開、dl/ダウンロード
     * @param string $strTitle $Html->linkのパラメータ
     * @param string $strProgramId リンク先機能ID
     * @param string $strAction リンク先アクション
     * @param array $arrOptions $Form->submitのパラメータ
     */
    public function funcAuthLink(string $strAuthType = "ref", string $strTitle = "", string $strProgramId = "", string $strAction = "", array $arrOptions = [])
    {
        if($this->chkFncAuth($strProgramId, $strAuthType))
        {
            return $this->Html->link(
                $strTitle,
                ['controller' => $strProgramId, 'action' => $strAction],
                $arrOptions
            );
        }
        return "";
    }

    /**
     * 権限処理　参照リンク表示
     * $this->funcAuthLinkのラッパー
     * リンク先の参照権限があればリンクを表示
     *
     * @param string $strTitle $Html->linkのパラメータ
     * @param string $strProgramId リンク先機能ID
     * @param string $strAction リンク先アクション
     * @param array $arrOptions $Form->submitのパラメータ
     */
    public function refLink(string $strTitle = "参照", string $strProgramId = "", string $strAction = "", array $arrOptions = [])
    {
        return $this->funcAuthLink("ref", $strTitle, $strProgramId, $strAction, $arrOptions);
    }

    /**
     * 権限処理　登録リンク表示
     * $this->funcAuthLinkのラッパー
     * リンク先の登録権限があればリンクを表示
     *
     * @param string $strTitle $Html->linkのパラメータ
     * @param string $strProgramId リンク先機能ID
     * @param string $strAction リンク先アクション
     * @param array $arrOptions $Form->submitのパラメータ
     */
    public function regLink(string $strTitle = "登録", string $strProgramId = "", string $strAction = "", array $arrOptions = [])
    {
        return $this->funcAuthLink("reg", $strTitle, $strProgramId, $strAction, $arrOptions);
    }

    /**
     * 権限処理　承認リンク表示
     * $this->funcAuthLinkのラッパー
     * リンク先の承認権限があればリンクを表示
     *
     * @param string $strTitle $Html->linkのパラメータ
     * @param string $strProgramId リンク先機能ID
     * @param string $strAction リンク先アクション
     * @param array $arrOptions $Form->submitのパラメータ
     */
    public function appLink(string $strTitle = "承認", string $strProgramId = "", string $strAction = "", array $arrOptions = [])
    {
        return $this->funcAuthLink("app", $strTitle, $strProgramId, $strAction, $arrOptions);
    }

    /**
     * 権限処理　公開リンク表示
     * $this->funcAuthLinkのラッパー
     * リンク先の公開権限があればリンクを表示
     *
     * @param string $strTitle $Html->linkのパラメータ
     * @param string $strProgramId リンク先機能ID
     * @param string $strAction リンク先アクション
     * @param array $arrOptions $Form->submitのパラメータ
     */
    public function relLink(string $strTitle = "公開", string $strProgramId = "", string $strAction = "", array $arrOptions = [])
    {
        return $this->funcAuthLink("rel", $strTitle, $strProgramId, $strAction, $arrOptions);
    }

    /**
     * 権限処理　ダウンロードリンク表示
     * $this->funcAuthLinkのラッパー
     * リンク先のダウンロード権限があればリンクを表示
     *
     * @param string $strTitle $Html->linkのパラメータ
     * @param string $strProgramId リンク先機能ID
     * @param string $strAction リンク先アクション
     * @param array $arrOptions $Form->submitのパラメータ
     */
    public function dlLink(string $strTitle = "ダウンロード", string $strProgramId = "", string $strAction = "", array $arrOptions = [])
    {
        return $this->funcAuthLink("dl", $strTitle, $strProgramId, $strAction, $arrOptions);
    }

    /**
     * 権限処理　権限によって文字を表示
     *
     * @param string $strProgramId 機能ID
     * @param string $strAuthType 権限種別：ref/参照、reg/登録、app/承認、rel/公開、dl/ダウンロード
     * @param string $strChr 表示文字列
     * @param bool $bolFlg 表示条件 true/権限ありで表示、false/権限無しで表示
     * @return string 表示文字列
     */
    public function viewChrFncAuth(string $strProgramId = "", string $strAuthType = "ref", $strChr = "", bool $bolFlg = true): string
    {
        //権限と表示条件が同じなら文字列表示
        if(
            ($this->chkFncAuth($strProgramId, $strAuthType) && $bolFlg)
            || (!$this->chkFncAuth($strProgramId, $strAuthType) && !$bolFlg)
        )
        {
            return $strChr;
        }
        return "";
    }

    /**
     * 表示件数設定セレクト項目表示
     * View変数 $objHelperPagingData->limitList を使って、セレクト項目を表示する
     * $Html->control()のラッパー
     *
     * @param string $strFieldName フィールド名
     * @param string $strIdName ID名
     * @param string $strClassName class名
     * @param int $intValue ページ番号
     */
    public function viewListLine(string $strFieldName = "sel_DispNum", string $strIdName = "", string $strClassName = "", int $intValue = 1)
    {
        //$objHelperPagingDataビュー変数取得
        $objHelperPagingData = $this->_View->get('objHelperPagingData');

        return $this->Form->control($strFieldName, [
            'type' => 'select',
            'id' => $strIdName,
            'class' => $strClassName,
            'label' => false,
            'options' => $objHelperPagingData->limitList,
            'value' => $intValue,
        ]);
    }

    /**
     * 件数、ページインデックス表示
     * View変数 $objHelperPagingData、$arrListInfo を使ってページインデックスを表示する
     * ページインデックスは、$strKickJsFunctionのjsファンクションを呼びます。
     *
     * @param string $strKickJsFunction ページ設定jsファンクション名。デフォルト「page_index_goto_page」
     * @param string $strKensu 「件数」表記
     */
    public function viewPageIndex($strKickJsFunction = "page_index_goto_page", $strKensu = "件数")
    {
        //$objHelperPagingData、$arrListInfoビュー変数取得
        $arrSearchParams = $this->_View->get('arrSearchParams');
        $objHelperPagingData = $this->_View->get('objHelperPagingData');
        $arrListInfo = $this->_View->get('arrListInfo');

        $strRet = "
    <div class='page_area'>
        <div class='count_area'>
            " . h($arrListInfo['countChar']) . "
        </div>
        <div class='paginate_area'>
            <dl class='paginate_input'>
                <dt>表示" . h($strKensu) . "</dt>
                <dd><div class=\"cp_ipselect cp_sl02\">" . $this->viewListLine('list_DispNum', 'list_DispNum', ' js-select', $arrSearchParams['sel_DispNum']) . "</div></dd>
            </dl>　　
            <ul class='paginate_list'>
";
        if($arrListInfo['pageStart'])
        {
            $strRet .= "
            <li class='page start'>
                <a href=\"javascript:" . $strKickJsFunction . "(1);\">&lt;&lt;</a>
            </li>
";
        }
        if($arrListInfo['pageBefore'])
        {
            $strRet .= "
            <li class='page before'>
                <a href=\"javascript:" . $strKickJsFunction . "(" . h($objHelperPagingData->page - 1) . ");\">&lt;</a>
            </li>
";
        }
        if($arrListInfo['pageBeforeGap'])
        {
            $strRet .= "
            <li class='page gap'></li>
";
        }
        foreach($arrListInfo['pageIndexs'] as $page)
        {
            if($page == $objHelperPagingData->page)
            {
                $strRet .= "
                <li class='page active'>" . h($page) . "</li>
";
            }
            else
            {
                $strRet .= "
                <li class='page'>
                    <a href=\"javascript:" . $strKickJsFunction . "(" . h($page) . ");\">" . h($page) . "</a>
                </li>
";
            }
        }
        if($arrListInfo['pageAfterGap'])
        {
            $strRet .= "
            <li class='page gap'></li>
";
        }
        if($arrListInfo['pageAfter'])
        {
            $strRet .= "
            <li class='page next'>
                <a href=\"javascript:" . $strKickJsFunction . "(" . h($objHelperPagingData->page + 1) . ");\">&gt;</a>
            </li>
";
        }
        if($arrListInfo['pageEnd'])
        {
            $strRet .= "
            <li class='page end'>
                <a href=\"javascript:" . $strKickJsFunction . "(" . h($objHelperPagingData->maxpage) . ");\">&gt;&gt;</a>
            </li>
";
        }
        $strRet .= "
            </ul>
        </div>
    </div>
";

        return $strRet;
    }

    /**
     * メインタブ表示
     *
     * @param int $intMainActive
     * @return string
     */
    public function viewMainTab(?int $intMainActive, int $intSubActive = 0): string
    {
        $bolHakkouModule = $this->_View->get('bolHakkouModule');
        $bolUketoriModule = $this->_View->get('bolUketoriModule');
        $strHakkouClass = $intMainActive === ModuleKind::HAKKOU ? 'active' : '';
        $strUketoriClass = $intMainActive === ModuleKind::UKETORI ? 'active' : '';
        $strSetteiClass = !$strHakkouClass && !$strUketoriClass ? 'active' : '';

        switch ($intSubActive) {
            case ModuleKind::HAKKOU:
                $strSetteiUrl = 'ashw011';
                break;
            case ModuleKind::UKETORI:
                $strSetteiUrl = 'asuw007';
                break;
            case ModuleKind::KANRI:
                $strSetteiUrl = 'askw003';
                break;
            default:
                $strSetteiUrl = null;
        }

        $strHtml = '<div class="menu_tab">';

        if ($bolHakkouModule) {
            $strHtml .= "<a href='./ashw010' class='{$strHakkouClass}'>発行TOP</a>";
        }

        if ($bolUketoriModule) {
            $strHtml .= "<a href='./asuw006' class='{$strUketoriClass}'>受取TOP</a>";
        }

        $strHtml .= "<a href='./{$strSetteiUrl}' class='{$strSetteiClass}'>設定・登録</a>";
        $strHtml .= '</div>';

        return $strHtml;
    }

    /**
     * サブタブ表示
     *
     * @param int $intActive
     * @return string
     */
    public function viewSubTab(int $intActive = 0): string
    {
        $bolHakkouModule = $this->_View->get('bolHakkouModule');
        $bolUketoriModule = $this->_View->get('bolUketoriModule');
        $bolKanriModule = $this->_View->get('bolKanriModule');
        $strHakkouClass = $intActive === ModuleKind::HAKKOU ? 'active' : '';
        $strUketoriClass = $intActive === ModuleKind::UKETORI ? 'active' : '';
        $strKanriClass = $intActive === ModuleKind::KANRI ? 'active' : '';

        $strHtml = '<div class="sub_tab">';

        if ($bolHakkouModule) {
            $strHtml .= "<a href='./ashw011' class='{$strHakkouClass}'>発行・設定</a>";
        }

        if ($bolUketoriModule) {
            $strHtml .= "<a href='./asuw007' class='{$strUketoriClass}'>受取・設定</a>";
        }

        if ($bolKanriModule) {
            $strHtml .= "<a href='./askw003' class='{$strKanriClass}'>管理者・設定</a>";
        }

        $strHtml .= '</div>';

        return $strHtml;
    }
}