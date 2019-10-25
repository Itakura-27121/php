<?php
//インポート
use App\Common\Utility\AspitPath;
use App\Controller\Component\AspitAuthComponent;
use App\View\AppView;
use Cake\Core\Configure;

//Viewクラス
/**
 * @var AppView $this
 */
//コントローラーで設定したView変数
/**
 * @var \Exception $error
 */
try {
    $logonPageType = $_COOKIE[AspitAuthComponent::COOKIE_LOGON_PAGE_TYPE];
} catch (Exception $ignore) {
    $logonPageType = AspitPath::NORMAL;
}
$portalUrl = AspitPath::getPortalUrl($logonPageType);
?>
<!DOCTYPE html>
<!--suppress CssUnusedSymbol -->
<html>
<head>
    <?php /*◆文字コード指定◆*/ ?>
    <?= $this->Html->charset() ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) ?>

    <?php /*◆キャッシュ無効要求◆*/ ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) ?>

    <title>予期せぬエラー</title>
    <style>
        body {
            font-size: 10pt;
            color: #000000;
            background: #ffffff;
            margin: 15px;
        }

        .message {
            color: #ff0000;
            font-weight: bold;
        }

        textarea {
            border: 2px black solid;
            width: 600px;
            height: 140px;
        }

        .forLinkText {
            cursor: pointer;
            color: blue;
            text-decoration: underline;
        }

        <?php if (Configure::read('debug')): ?>
        header {
            background-color: #C3232D;
            color: #ffffff;
            padding: 16px 10px;
            border-bottom: 3px solid #626262;
        }

        .header-title {
            margin: 0;
            font-weight: normal;
            font-size: 30px;
            line-height: 64px;
        }

        .header-type {
            opacity: 0.75;
            display: block;
            font-size: 16px;
            line-height: 1;
        }

        .error-nav {
            float: left;
            width: 30%;
        }

        .error-contents {
            padding: 10px 1%;
            float: right;
            width: 68%;
        }

        .stack-trace {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .stack-frame {
            padding: 10px;
            border-bottom: 1px solid #212121;
        }

        .stack-frame:last-child {
            border-bottom: none;
        }

        .stack-frame a {
            display: block;
            color: #212121;
            text-decoration: none;
        }

        .stack-frame.active {
            background: #e5e5e5;
        }

        .stack-frame a:hover {
            text-decoration: underline;
        }

        .stack-file,
        .stack-function {
            display: block;
            margin-bottom: 5px;
        }

        .stack-frame-file,
        .stack-file {
            font-family: consolas, monospace;
        }

        .stack-function {
            font-weight: bold;
        }

        .stack-file {
            font-size: 0.9em;
            word-wrap: break-word;
        }

        .stack-details {
            background: #ececec;
            box-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
            border: 1px solid #ababab;
            padding: 10px;
            margin-bottom: 18px;
        }

        .stack-frame-args {
            float: right;
        }

        .toggle-link {
            color: #1798A5;
            text-decoration: none;
        }

        .toggle-link:hover {
            text-decoration: underline;
        }

        .toggle-vendor-frames {
            padding: 5px;
            display: none;
            text-align: center;
        }

        .code-excerpt {
            width: 100%;
            margin: 5px 0;
            background: #fefefe;
        }

        .code-highlight {
            display: block;
            background: #fff59d;
        }

        .excerpt-line {
            padding-left: 2px;
        }

        .excerpt-number {
            background: #f6f6f6;
            width: 50px;
            text-align: right;
            color: #666;
            border-right: 1px solid #ddd;
            padding: 2px;
        }

        .excerpt-number:after {
            content: attr(data-number);
        }

        <?php endif; ?>
    </style>
</head>
<body>
<p class="message" align="center">
    内部的なエラーが発生しているため<br>
    データベースサーバーに接続できません。<br>
    大変申し訳ありませんが、しばらく時間をあけて頂くか<br>
    ヘルプデスク（0120-453-016）までご連絡ください。<br><br>
    またご連絡頂く際、大変恐れ入りますが下記の<br>
    発生日時・企業コード・会員様コードと<br>
    エラーが発生した経緯をお伝え下さい。<br>
</p>
<div align="center">
    <div style="text-align: center;">
        <table>
            <tr>
                <td><label><textarea id="text" onfocus="this.select()"><?= $this->fetch('errorText') ?></textarea></label></td>
            </tr>
        </table>
    </div>
</div>
<p align="center" class="forLinkText"><a href="<?= h($portalUrl); ?>">トップ画面へ戻る</a></p>

<?php if (Configure::read('debug')): ?>
    <hr>
    <h2>デバッグモード情報</h2>
    <header>
        <h1 class="header-title">
            <?= lfToBr(h($this->fetch('title'))) ?>
            <span class="header-type"><?= get_class($error) ?></span>
        </h1>
        <?php
        $previous = $error->getPrevious();
        if ($previous):
            ?>
            <hr>
            <h1 class="header-title">
                <?= lfToBr(h($previous->getMessage())) ?>
                <span class="header-type"><?= get_class($previous) ?></span>
            </h1>
        <?php endif; ?>
    </header>

    <div class="error-contents">
        <?php if ($this->fetch('subheading')): ?>
            <p class="error-subheading">
                <?= $this->fetch('subheading') ?>
            </p>
        <?php endif; ?>

        <?= $this->element('exception_stack_trace'); ?>

        <div class="error-suggestion">
            <?= $this->fetch('file') ?>
        </div>
    </div>

    <div class="error-nav">
        <?= $this->element('exception_stack_trace_nav') ?>
    </div>
<?php endif; ?>
<script type="text/javascript" language="JavaScript">
    document.getElementById("text").focus();
</script>
</body>
</html>
<!--__ASPIT_CUSTOM_ERROR__-->
