<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「APIクライアントマスタ」の詳細レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 2025.5.16 V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
?>

<div id="layerContainer_loadLayerDetail">
    <div class="flexbox-space-between">
        <div class="title-main">APIクライアントID 詳細</div>
        <div>
            <div id="actionCloseLayer_loadLayerDetail" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="flexbox-space-between">
        <div id="actionResetCriteria" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDetail" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerDetail', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerDetail">
            <table id="criteriaTable_loadLayerDetail" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">
                        <span>クライアント名称</span>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    <td>
                        <?= $this->AspitFood->text('clientName', 30, ['id' => 'clientName_loadLayerInsert']); ?>
                        (全角50文字以内)
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">利用者区分</td>
                    <td>
                        <?php
                        $userTypeList = [
                            UserType::HONBU => '企業',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('userType', $userTypeList, ['val' => UserType::HONBU]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <span>利用機能</span>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td>
                        <label>
                            <?= $this->AspitFood->checkbox('useSales'); ?>
                            売上管理
                        </label>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">クライアントID</td>
                    <td>
                        <span><?= h($settingList['クライアントID']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">クライアントシークレット</td>
                    <td>
                        <span><?= h($settingList['クライアントシークレット']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">利用状況</td>
                    <td>
                        <span><?= h($settingList['利用停止フラグ'] == 0 ? "利用中" : "利用停止中") ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">APIコール最終日時</td>
                    <td>
                        <span><?= h($settingList['APIコール最終日時']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <div>
                            クライアント利用ユーザ数
                            <span class="text-button command-button" id="actionOpen_popupUserMaster">利用ユーザ設定</span>
                        </div>
                    </td>
                    <td>
                        <span><?= h($settingList['クライアント利用ユーザ数']) ?></span>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-space-between">
                <ul class="flexbox-flex-start">
                    <li class="text-button command-important command-button" id="actionUpdateClientSecret_loadLayerDetail">
                        クライアントシークレット<br>再生成
                    </li>
                </ul>
                <ul class="flexbox-flex-end">
                    <?php if ($settingList['利用停止フラグ'] == 0): ?>
                        <li class="text-button command-important command-button" id="actionUpdateStatus_loadLayerDetail"
                            data-client-id="<?= $settingList['クライアントID'] ?>">
                            利用停止
                        </li>
                    <?php endif; ?>
                    <?php if ($settingList['利用停止フラグ'] == 1): ?>
                        <li class="text-button command-important command-button" id="actionUpdateStatus_loadLayerDetail"
                            data-client-id="<?= $settingList['クライアントID'] ?>">
                            利用再開
                        </li>
                        <li class="text-button command-important command-button" id="actionDelete_loadLayerDetail">
                            削除
                        </li>
                    <?php endif; ?>
                    <li class="text-button command-important command-button" id="actionUpdate_loadLayerDetail">
                        更新
                    </li>
                </ul>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDetail" value="<?= h($resultCode) ?>"/>
