<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「セキュリティ設定（画面使用権限管理）」の機能設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $programSettingDataList
 * @version Rev 19.3.20  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 */
?>
<div id="layerContainer_loadLayerProgramSetting">
    <div class="flexbox-space-between">
        <div class="title-main">機能設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerProgramSetting" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <table id="tenpoNameHeader" class="criteria-table">
        <tr>
            <td class="criteria-cell-label table-cell-center">
                <span><?= h($requestData['tenpoName']) ?></span>
            </td>
        </tr>
    </table>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerProgramSetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerProgramSetting" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerProgramSetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerProgramSetting">
            <?php if (!$requestData['tenpoCommonSetting']): ?>
                <div id="noticeMessage_loadLayerProgramSetting" class="notice-message">
                    ※店舗共通パスワードが設定されていないため、セキュリティチェックが有効になるのは店舗別パスワードが設定されている店舗のみです
                </div>
            <?php endif; ?>
            <table id="detailTable_loadLayerProgramSetting" class="detail-table">
                <thead>
                    <tr>
                        <td>設定</td>
                        <td>機能名</td>
                        <td>設定</td>
                        <td>機能名</td>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($programSettingDataList as $key => $row): ?>
                        <?php if ($row['ヘッダーフラグ']): ?>
                            <tr>
                                <td class="program-header" colspan="4">
                                    <span><?= h($row['機能名_奇数']) ?></span>
                                </td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td class="setting-flag">
                                    <?= $this->Form->checkbox('settingFlag_' . $key . '_odd', ["checked" => $row['設定_奇数']]); ?>
                                    <?= $this->AspitFood->hidden('programId_' . $key . '_odd', ['val' => h($row['ProgramId_奇数'])]); ?>
                                </td>
                                <td class="program-name">
                                    <span><?= h($row['機能名_奇数']) ?></span>
                                </td>
                                <td class="setting-flag">
                                    <?php if ($row['設定_偶数'] !== ''): ?>
                                        <?= $this->Form->checkbox('settingFlag_' . $key . '_even', ["checked" => $row['設定_偶数']]); ?>
                                        <?= $this->AspitFood->hidden('programId_' . $key . '_even', ['val' => h($row['ProgramId_偶数'])]); ?>
                                    <?php endif; ?>
                                </td>
                                <td class="program-name">
                                    <span><?= h($row['機能名_偶数']) ?></span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?= $this->AspitFood->hidden('createDateTime', ['val' => h($requestData['createDateTime']), 'class' => 'key-info']); ?>
            <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($requestData['kigyoCode']), 'class' => 'key-info']); ?>
            <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($requestData['tenpoCode']), 'class' => 'key-info']); ?>
            <?= $this->AspitFood->hidden('key', ['val' => h($requestData['key']), 'class' => 'key-info']); ?>
            <?= $this->AspitFood->hidden('detailCount', ['val' => count($programSettingDataList)]); ?>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
        <div id="actionArea" class="flexbox-flex-end">
            <div id="actionDelete" class="command-button command-important text-button">
                削除
            </div>
            <div id="actionUpdate" class="command-button command-important text-button">
                一時保存
            </div>
        </div>
    <?php endif; ?>
    <?= $this->AspitFood->hidden('resultCode_loadLayerProgramSetting', ['val' => h($resultCode)]); ?>