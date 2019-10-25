<?php
//インポート
use App\Common\Utility\AspitPath;
use App\View\AspitLogonView;
use Cake\Core\Configure;

/**
 * ・Viewクラス
 * @var AspitLogonView $this
 * ・LogonControllerで設定したView変数
 * @var string         $errorMessage
 */
$imgBase = '/' . AspitPath::getBasePathOfAsp() . '/portal_p/img/';
?>
<!--suppress CssOptimizeSimilarProperties, Annotator, HtmlDeprecatedTag, HtmlFormInputWithoutLabel, SpellCheckingInspection -->
<html>
<?php
/*
 * <head>には以下の通り設定
 * ・文字コード指定：UTF-8
 * ・キャッシュ無効
 * ・ブラウザタイトル設定
 * ・CSS設定
 *   ・全画面共通CSS
 *   ・画面固有CSS
 */
?>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <title>ポータルログイン画面</title>
    <?= $this->Html->css('Aspit.css') . PHP_EOL ?>
    <style type="text/css">
        <!--
        td, th {
            font-size: 9pt;
        }

        body {
            background-repeat: no-repeat;
            background-position-x: center;
        }

        .display-none {
            display: none;
        }

        -->
    </style>
</head>
<body>
<div id="divLogon" class="display-none">
    <center>
        <?= $this->Form->create(null, ['name' => 'frmLogin', 'type' => 'post', 'url' => '/api/auth/logon']); ?>
        <table width="600" align="center">
            <tr>
                <td width="40%" align="left" valign="bottom">
                    <b><font style="font-size:12pt">ＡＳＰシステム</font></b>
                </td>
                <td width="60%" align="left">
                    <p class="left">
                        <img src="<?= $imgBase ?>pflogo.jpg" WIDTH="214" HEIGHT="232">
                    </p>
                </td>
            </tr>
        </table>
        <table align="center">
            <tr>
                <td align="center" height="20px"></td>
            </tr>
            <tr>
                <td align="center">
                    <?php if ($errorMessage === ''): ?>
                        <font style="font-size:11pt">会員様コード・パスワードを入力してログオンしてください。</font>
                    <?php else: ?>
                        <font color="#FF0000"><b><?= lfToBr(h($errorMessage)) ?></b></font>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <table align="center">
            <tr>
                <td align="right"><img src="<?= $imgBase ?>Member.gif" HEIGHT="25"></td>
                <td><input type="<?= $this->isPc() ? 'tel' : 'text' ?>" name="UserID" style="width:130px;height:25px;"
                           maxlength="8"></td>
            </tr>
            <tr>
                <td align="right"><img src="<?= $imgBase ?>password.gif" HEIGHT="25"></td>
                <td><input type="password" name="Password" style="width:130px;height:25px;" maxlength="8"></td>
            </tr>
            <tr>
                <td align="center">
                <span style="cursor:hand">
                    <br>
                    <img id="img01" src="<?= $imgBase ?>pflogon.gif" alt="クリックするとログオンします。"
                         onclick="fnSubmit();"
                         onmouseover="this.src='<?= $imgBase ?>pflogon2.gif';"
                         onmouseout="this.src='<?= $imgBase ?>pflogon.gif';"
                         WIDTH="60" HEIGHT="60">
                </span>
                </td>
                <td align="center">
                <span style="cursor:hand">
                    <br>
                    <img id="img02" src="<?= $imgBase ?>pfclose.gif" alt="クリックするとウィンドウを閉じます。"
                         onclick="top.window.close();"
                         onmouseover="this.src='<?= $imgBase ?>pfclose2.gif';"
                         onmouseout="this.src='<?= $imgBase ?>pfclose.gif';"
                         WIDTH="60" HEIGHT="60">
                </span>
                </td>
            </tr>
        </table>
        <input type="hidden" name="logonPageType" value="2"/>
        <?= $this->Form->end(); ?>
    </center>
</div>
<div id="divCookieDisabled" class="display-none">
    <div id="divCookieDisabledText">
        当ページは、Cookieを有効に設定しないと正常に動作しません。<br><br>Cookieを有効に設定して、ログオンし直して下さい。
    </div>
    <div>
        <a href="<?= h(Configure::read('Aspit.url.home')) ?>">Aspitホームへ移動する</a>
        <br>
    </div>
</div>
<script language="javascript">
    <!--
    /**
     * @typedef {Object} frmLogin
     * @property {Object} UserID
     * @property {Object} Password
     */
    (function () {
        if (navigator.cookieEnabled) {
            document.getElementById("divLogon").className = "";
            document.body.style.backgroundImage = "url('<?= $imgBase ?>pfwall.gif')";
            frmLogin.UserID.focus();
        } else {
            document.getElementById("divCookieDisabled").className = "";
        }
    })();

    function fnSubmit() {
        if (frmLogin.UserID.value === "") {
            alert("会員様コードを入力してください。");
            return;
        }
        if (frmLogin.Password.value === "") {
            alert("パスワードを入力してください。");
            return;
        }
        frmLogin.submit();
    }

    //-->
</script>
</body>
</html>
