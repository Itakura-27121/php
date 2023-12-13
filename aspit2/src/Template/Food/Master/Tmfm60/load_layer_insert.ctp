<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「仕入先ユーザ情報」の登録用レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $userData
 * @var string        $shiireName
 * @var array         $eigyosho
 * @version  Rev 23.11.20 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */
?>

<div id="layerContainer_loadLayerInsert">
    <div class="flexbox-space-between">
        <div class="title-main">仕入先ユーザ情報の登録・更新</div>
        <div>
            <div id="actionCloseLayer_loadLayerInsert" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerInsert" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerInsert" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerInsert', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerInsert">
            <table id="criteriaTable_loadLayerInsert" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">仕入先名</td>
                    <td colspan="2">
                        <?= h($shiireName); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">営業所名</td>
                    <td class="cell-criteria-field" colspan="2">
                        <?php if ($userData): ?>
                            <?= ($userData['店舗名称']) ? h($userData['店舗名称']) : '営業所なし'; ?>
                        <?php else: ?>
                            <?= $this->AspitFood->select('eigyosho', [], ['class' => 'width-full', 'multiple' => false]) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">会員様コード</td>
                    <td class="cell-criteria-field" colspan="2">
                        <?php if ($userData): ?>
                            <?= h($userData['ﾕｰｻﾞID']); ?>
                            <input type="hidden" name="userId" value="<?= h($userData['ﾕｰｻﾞID']); ?>">
                        <?php else: ?>
                            <?= $this->AspitFood->text('userId', 8, ['id' => 'userId_loadLayerInsert']); ?>
                            <?= $this->AspitFood->requiredIcon(); ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ユーザ名</td>
                    <td colspan="2">
                        <?= $this->AspitFood->text('userName', 255, ['id' => 'user-name_loadLayerInsert', 'class' => 'width-full', 'val' => ($userData) ? ($userData['ﾕｰｻﾞ名']) : ""]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">パスワード</td>
                    <td>
                        <?= $this->AspitFood->text('password', 8, ['id' => 'password_loadLayerInsert', 'class' => 'numeric-8', 'val' => ($userData) ? ($userData['ﾊﾟｽﾜｰﾄﾞ']) : "", 'disabled' => ($userData) ? 'true' : 'false']); ?>
                        <?php if (!($userData)): ?>
                            <?= $this->AspitFood->requiredIcon(); ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($userData): ?>
                            <?= $this->AspitFood->radio('passDayMethod', ['1' => '無期限', '2' => '有効期限設定'], ['id' => 'passDayMethod_loadLayerInsert', 'val' => ($userData['ﾊﾟｽﾜｰﾄﾞ期限'] == null) ? '1' : '2', 'disabled' => true]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->radio('passDayMethod', ['1' => '無期限', '2' => '有効期限設定'], ['id' => 'passDayMethod_loadLayerInsert', 'val' => '1']); ?>
                        <?php endif; ?>
                        <?= $this->AspitFood->text('passDay', 8, ['id' => 'pass-day_loadLayerInsert', 'class' => 'numeric-8', 'disabled' => true, 'val' => ($userData['ﾊﾟｽﾜｰﾄﾞ期限']) ?? '']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">E_mail</td>
                    <td colspan="2">
                        <?= $this->AspitFood->text('mailAddress', 100, ['id' => 'mail-address_loadLayerInsert', 'class' => 'width-full', 'val' => ($userData) ? ($userData['ﾒｰﾙｱﾄﾞﾚｽ']) : ""]); ?>
                    </td>
                </tr>
                <?php if ($userData): ?>
                    <tr>
                        <td class="criteria-cell-label">利用可否</td>
                        <td colspan="2">
                            <?= $this->AspitFood->radio('availabilityMethod', ['1' => '利用可能', '2' => '利用停止'], ['val' => '1']); ?>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionInsert_loadLayerInsert"
                     data-is-update="<?= ($userData) ? 'true' : 'false' ?>">
                    登録
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerInsert" value="<?= h($resultCode) ?>"/>
