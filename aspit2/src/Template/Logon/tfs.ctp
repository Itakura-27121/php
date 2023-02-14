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
$imgBase = '/' . AspitPath::getBasePathOfAsp() . '/portal_tfs/img/';
?>
<!--suppress HtmlDeprecatedTag, HtmlFormInputWithoutLabel, HtmlUnknownAttribute -->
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
    <title>ログイン画面</title>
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
        <P>&nbsp;</P>
        <P>&nbsp;</P>
        <P>&nbsp;</P>
        <P>&nbsp;</P>
        <P>&nbsp;</P>

        <table align="center" border="2" rules="none" cellspacing="0" width="530" height="230" bgcolor="white">
            <tr>
                <td align="middle" colspan="2">
                    <span style="CURSOR: hand">
                    <br>
                        <?php if ($errorMessage === ''): ?>
                            <font style="font-size:11pt">会員様コード・パスワードを入力してログオンしてください。</font>
                        <?php else: ?>
                            <font color="#ff0000"><b><?= lfToBr(h($errorMessage)) ?></b></font>
                        <?php endif; ?>
                        <br><br>
                    </span>
                </td>
            </tr>
            <tr>
                <td align="right"><img height=25 src="<?= $imgBase ?>member.gif">&nbsp;&nbsp;&nbsp;&nbsp;</td>
                <td><input type="<?= $this->isPc() ? 'tel' : 'text' ?>" name="UserID" style="WIDTH:150px; HEIGHT:25px; ime-mode:disabled;" maxlength="8"></td>
            </tr>
            <tr>
                <td align="right"><img id=IMG1 height=25 src="<?= $imgBase ?>password.gif">&nbsp;&nbsp;&nbsp;&nbsp;</td>
                <td><input type="password" name="Password" style="WIDTH:150px; HEIGHT:25px;  ime-mode:disabled;"
                           maxlength="8"></td>
            </tr>
            <tr>
                <td align="right">
                    <span style="CURSOR: hand">
                    <br>
                    <img id="img01" src="<?= $imgBase ?>logon.gif" alt="クリックするとログオンします。"
                         onclick="fnSubmit();"
                         onmouseover="this.src='<?= $imgBase ?>logon2.gif';"
                         onmouseout="this.src='<?= $imgBase ?>logon.gif';"
                         width="120" height="38">
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    <br>
                    </span>
                </td>
                <td>
                    <span style="CURSOR: hand">
                    <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;
                    <img id="img02" src="<?= $imgBase ?>close.gif" alt="クリックするとウィンドウを閉じます。"
                         onclick="top.window.close();"
                         onmouseover="this.src='<?= $imgBase ?>close2.gif';"
                         onmouseout="this.src='<?= $imgBase ?>close.gif';"
                         width="120" height="38">
                    <br>
                    </span>
                </td>
            </tr>
        </table>
        <input type="hidden" name="logonPageType" value="1"/>
        <?= $this->Form->end(); ?>
    </center>
</div>
<div id="divCookieDisabled" class="display-none">
    <div id="divCookieDisabledText">
        当ページは、Cookieを有効に設定しないと正常に動作しません。<br><br>Cookieを有効に設定して、ログインし直して下さい。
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
            document.body.style.backgroundImage = "url('<?= $imgBase ?>login_back.gif')";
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
