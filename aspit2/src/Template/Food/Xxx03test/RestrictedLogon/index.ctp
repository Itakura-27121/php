<?php
//インポート
use App\Common\Item\AspitSession;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 */
$aspitSession = new AspitSession($this->request->session());
?>
<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<li id="commandRestrictedLogoff" class="text-button command-button">制限<br>ログオフ</li>
<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main">制限ログオンのテスト</div>
    </div>
    <div class="flexbox-flex-end">
        <div>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>

<h2>ログオン情報表示</h2>

<table border="1">
    <tbody>
    <tr>
        <td>timeRecorderId</td>
        <td><?= h($this->request->session()->read('timeRecorderId')) ?></td>
        <td>制限ログオン用AspitID。</td>
    </tr>
    <tr>
        <td>Aspit.AspitID</td>
        <td><?= h($aspitSession->aspitId()) ?></td>
        <td>AspitID。</td>
    </tr>
    <tr>
        <td>Aspit.UserId</td>
        <td><?= h($aspitSession->logonUserId()) ?></td>
        <td>ログオンユーザID。</td>
    </tr>
    <tr>
        <td>Aspit.UserName</td>
        <td><?= h($aspitSession->logonUserName()) ?></td>
        <td>ログオンユーザ名。</td>
    </tr>
    <tr>
        <td>Aspit.UserType</td>
        <td><?= h($aspitSession->logonUserType()) ?></td>
        <td>ログオンユーザ利用者区分。1:ASPIT管理者、2:仕入先、3:企業本部、4:店舗、5:SVR、6:メーカー</td>
    </tr>
    <tr>
        <td>Aspit.ComCode</td>
        <td><?= h($aspitSession->logonComCode()) ?></td>
        <td>ログオン企業CD。または仕入先CD。</td>
    </tr>
    <tr>
        <td>Aspit.ComName</td>
        <td><?= h($aspitSession->logonComName()) ?></td>
        <td>ログオン企業名称。または仕入先名称</td>
    </tr>
    <tr>
        <td>Aspit.BrcCode</td>
        <td><?= h($aspitSession->logonBrcCode()) ?></td>
        <td>ログオン店舗CD。または営業所CD。</td>
    </tr>
    <tr>
        <td>Aspit.BrcName</td>
        <td><?= h($aspitSession->logonBrcName()) ?></td>
        <td>ログオン店舗名称。または営業所名称</td>
    </tr>

    <tr>
        <td>Aspit.DeviceNumber</td>
        <td><?= /** @noinspection PhpDeprecationInspection リリース外プログラムなのでdeviceNumber()参照可 */
            h($aspitSession->deviceNumber()) ?></td>
        <td>デバイス種別の数値</td>
    </tr>

    <tr>
        <td>Admin.UserId</td>
        <td><?= h($aspitSession->adminUserId()) ?></td>
        <td>管理者ユーザID。</td>
    </tr>
    <tr>
        <td>Admin.UserName</td>
        <td><?= h($aspitSession->adminUserName()) ?></td>
        <td>管理者ユーザ名。</td>
    </tr>
    <tr>
        <td>Admin.UserType</td>
        <td><?= h($aspitSession->adminUserType()) ?></td>
        <td>管理者ユーザ利用者区分。1:ASPIT管理者、2:仕入先、3:企業本部、4:店舗、5:SVR、6:メーカー</td>
    </tr>
    <tr>
        <td>Admin.ComCode</td>
        <td><?= h($aspitSession->adminComCode()) ?></td>
        <td>管理者企業CD。または仕入先CD。</td>
    </tr>
    <tr>
        <td>Admin.ComName</td>
        <td><?= h($aspitSession->adminComName()) ?></td>
        <td>管理者企業名称。または仕入先名称</td>
    </tr>
    <tr>
        <td>Admin.BrcCode</td>
        <td><?= h($aspitSession->adminBrcCode()) ?></td>
        <td>管理者店舗CD。または営業所CD。</td>
    </tr>
    <tr>
        <td>Admin.BrcName</td>
        <td><?= h($aspitSession->adminBrcName()) ?></td>
        <td>管理者店舗名称。または営業所名称</td>
    </tr>

    <tr>
        <td>Work.UserType</td>
        <td><?= h($aspitSession->workUserType()) ?></td>
        <td>作業中ユーザ利用者区分。1:ASPIT管理者、2:仕入先、3:企業本部、4:店舗、5:SVR、6:メーカー</td>
    </tr>
    <tr>
        <td>Work.ComCode</td>
        <td><?= h($aspitSession->workComCode()) ?></td>
        <td>作業中企業CD。または仕入先CD。</td>
    </tr>
    <tr>
        <td>Work.ComName</td>
        <td><?= h($aspitSession->workComName()) ?></td>
        <td>作業中企業名称。または仕入先名称</td>
    </tr>
    <tr>
        <td>Work.BrcCode</td>
        <td><?= h($aspitSession->workBrcCode()) ?></td>
        <td>作業中店舗CD。または営業所CD。</td>
    </tr>
    <tr>
        <td>Work.BrcName</td>
        <td><?= h($aspitSession->workBrcName()) ?></td>
        <td>作業中店舗名称。または営業所名称</td>
    </tr>
    </tbody>
</table>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'restrictedLogoffForm', 'url' => '/api/auth/restrictedLogoff', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('restrictedLogonKey', ['val' => 'timeRecorderId']); ?>
<?= $this->AspitFood->formEnd(); ?>
