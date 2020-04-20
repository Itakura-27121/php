<?php
//インポート
use App\View\AspitFoodView;

/**
 * ユーザ切り替え処理のテスト画面のCTPファイル
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 */

$aspitSession = $this->getAspitSession();
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main">ユーザ切り替え処理のテスト画面</div>
    </div>
    <div class="flexbox-flex-end">
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 条件コンテンツの開始 ▼▼▼*/ ?>
<div class="criteria-none-tab">
    <h2>切り替え先ユーザ情報入力</h2>
    <table id="" class="criteria-table" style="width: auto; margin-bottom: 10px">
        <tbody>
        <tr>
            <td class="criteria-cell-label">
                企業CD（画面項目名：企業コード）
            </td>
            <td>
                <?= $this->AspitFood->text('requestKigyoCode', 8, ['class' => 'numeric-8']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                ユーザID（画面項目名：会員様コード）
            </td>
            <td>
                <?= $this->AspitFood->text('requestUserId', 8, ['class' => 'alphabet']) ?>
            </td>
        </tr>
        </tbody>
    </table>
    <span id="resultMessage"></span>
</div>
<?php $this->end(); /*▲▲▲ 条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionSwitchUser" class="request-action-button text-button" style="width: auto">
        ユーザ切り替え
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<div class="criteria-none-tab" id="sessionResultContainer">
    <h2>遷移前後のセッション情報</h2>
    <table class="criteria-table" style="width: auto; background-color: white; margin-bottom: 20px">
        <thead>
        <tr>
            <td></td>
            <td class="criteria-cell-label table-cell-center">セッション情報</td>
            <td class="criteria-cell-label table-cell-center">現在</td>
            <td class="criteria-cell-label table-cell-center">切替後</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td class="criteria-cell-label">ログオンユーザID</td>
            <td>Aspit.UserId</td>
            <td><?= h($aspitSession->logonUserId()); ?></td>
            <td><span id="logonUserId"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">ログオンユーザ名</td>
            <td>Aspit.UserName</td>
            <td><?= h($aspitSession->logonUserName()); ?></td>
            <td><span id="logonUserName"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">ログオン利用者区分</td>
            <td>Aspit.UserType</td>
            <td><?= h($aspitSession->logonUserType()); ?></td>
            <td><span id="logonUserType"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">ログオン企業CD</td>
            <td>Aspit.ComCode</td>
            <td><?= h($aspitSession->logonComCode()); ?></td>
            <td><span id="logonComCode"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">ログオン企業名称</td>
            <td>Aspit.ComName</td>
            <td><?= h($aspitSession->logonComName()); ?></td>
            <td><span id="logonComName"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">ログオン店舗CD</td>
            <td>Aspit.BrcCode</td>
            <td><?= h($aspitSession->logonBrcCode()); ?></td>
            <td><span id="logonBrcCode"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">ログオン店舗名称</td>
            <td>Aspit.BrcName</td>
            <td><?= h($aspitSession->logonBrcName()); ?></td>
            <td><span id="logonBrcName"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">管理者ユーザID</td>
            <td>Admin.UserId</td>
            <td><?= h($aspitSession->adminUserId()); ?></td>
            <td><span id="adminUserId"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">管理者ユーザ名</td>
            <td>Admin.UserName</td>
            <td><?= h($aspitSession->adminUserName()); ?></td>
            <td><span id="adminUserName"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">管理者利用者区分</td>
            <td>Admin.UserType</td>
            <td><?= h($aspitSession->adminUserType()); ?></td>
            <td><span id="adminUserType"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">管理者企業CD</td>
            <td>Admin.ComCode</td>
            <td><?= h($aspitSession->adminComCode()); ?></td>
            <td><span id="adminComCode"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">管理者企業名称</td>
            <td>Admin.ComName</td>
            <td><?= h($aspitSession->adminComName()); ?></td>
            <td><span id="adminComName"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">管理者店舗CD</td>
            <td>Admin.BrcCode</td>
            <td><?= h($aspitSession->adminBrcCode()); ?></td>
            <td><span id="adminBrcCode"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">管理者店舗名称</td>
            <td>Admin.BrcName</td>
            <td><?= h($aspitSession->adminBrcName()); ?></td>
            <td><span id="adminBrcName"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">作業ユーザ利用者区分</td>
            <td>Work.UserType</td>
            <td><?= h($aspitSession->workUserType()); ?></td>
            <td><span id="workUserType"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">作業ユーザ企業CD</td>
            <td>Work.ComCode</td>
            <td><?= h($aspitSession->workComCode()); ?></td>
            <td><span id="workComCode"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">作業ユーザ企業名称</td>
            <td>Work.ComName</td>
            <td><?= h($aspitSession->workComName()); ?></td>
            <td><span id="workComName"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">作業ユーザ店舗CD</td>
            <td>Work.BrcCode</td>
            <td><?= h($aspitSession->workBrcCode()); ?></td>
            <td><span id="workBrcCode"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">作業ユーザ店舗名称</td>
            <td>Work.BrcName</td>
            <td><?= h($aspitSession->workBrcName()); ?></td>
            <td><span id="workBrcName"></span></td>
        </tr>
        </tbody>
    </table>
</div>
<?php /*▼▼▼ TOP画面遷移画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoPortalTopForm', 'type' => 'post', 'url' => '/portal/Top']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ TOP画面遷移画面用フォーム ▲▲▲*/ ?>
