<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * 「仕入先ユーザ情報」の登録用レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 23.11.20 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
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
                    <td>
                        <?= h(['仕入先名']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">営業所名</td>
                    <?php if($settingList -> name -> userName != ""): ?>
                        <td>
                            営業所名<?= h(['営業所名']); ?>
                        </td>
                    <?php else: ?>
                        <td class="cell-criteria-field">
                            <?= $this->AspitFood->select('eigyosho-name', [], ['class' => 'width-full']); ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">会員様コード</td>
                    <?php if($settingList -> name -> userName != ""): ?>
                        <td>
                            会員様コード<?= h(['会員様コード']); ?>
                        </td>
                    <?php else: ?>
                        <td>
                            <?= $this->AspitFood->text('user-code', 8, ['id' => 'userCD_loadLayerInsert', 'class' => 'numeric-8']); ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ユーザ名</td>
                    <td>
                        <?= $this->AspitFood->text('user-name', 8, ['id' => 'username_loadLayerInsert', 'class' => 'numeric-8']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">パスワード</td>
                    <?php if($settingList -> name -> userName != ""): ?>
                        <td>
                            パスワード<?= h(['パスワード']); ?>
                        </td>
                    <?php else: ?>
                        <td>
                            <?= $this->AspitFood->text('password', 8, ['id' => 'password_loadLayerInsert', 'class' => 'numeric-8']); ?>
                            <?= $this->AspitFood->radio('pass-dayMethod',  ['1' => '無期限', '2' => '有効期限設定'],['val' => '1']); ?>
                            <?= $this->AspitFood->text('pass-day', 8, ['id' => 'pass-day_loadLayerInsert', 'class' => 'numeric-8', 'disabled' => true]); ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">E_mail</td>
                    <td>
                        <?= $this->AspitFood->text('mail-address', 100, ['id' => 'e_mail_loadLayerInsert', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">利用可否</td>
                    <td>
                        <?= $this->AspitFood->radio('availabilityMethod',  ['1' => '利用可能', '2' => '利用停止'],['val' => '1']); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <?php if($settingList -> name -> userName != ""): ?>
                    <div class="text-button command-important command-button" id="actionUpdate_loadLayerUpdate">
                        登録
                    </div>
                <?php else: ?>
                    <div class="text-button command-important command-button" id="actionInsert_loadLayerInsert">
                        登録
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerInsert" value="<?= h($resultCode) ?>"/>
