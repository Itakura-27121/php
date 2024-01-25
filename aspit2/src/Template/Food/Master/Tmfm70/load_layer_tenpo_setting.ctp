<?php
//インポート
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「仕入先ユーザ参照可能店舗設定」の店舗設定レイヤーのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @var array         $userData
 * @var string        $userId
 * @version  Rev 23.12.12 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */
?>

<div id="layerContainer_loadLayerTenpoSetting">
    <div class="flexbox-space-between">
        <div>
            <div class="title-main">ユーザ参照可能店舗設定</div>
            <div class="title-sub">ユーザ毎に参照可能な店舗を設定します</div>
        </div>
        <div>
            <div id="actionCloseLayer_loadLayerTenpoSetting" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerTenpoSetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerTenpoSetting">
            <table id="criteriaTable_loadLayerTenpoSetting" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">仕入先名</td>
                    <td colspan="3">
                        <?= h($userData['仕入先名']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">営業所名</td>
                    <td colspan="3">
                        <?= ($userData['営業所名'] == null) ? '営業所なし' : h($userData['営業所名']); ?>
                        <?= $this->AspitFood->hidden('eigyosho', ['value' => h($userData['営業所CD'])]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">会員様コード</td>
                    <td>
                        <?= h($userData['ﾕｰｻﾞID']); ?>
                        <?= $this->AspitFood->hidden('userId', ['value' => h($userId)]); ?>
                    </td>
                    <td class="criteria-cell-label">ユーザ名</td>
                    <td>
                        <?= h($userData['ﾕｰｻﾞ名']); ?>
                    </td>
                </tr>
                </tbody>
            </table>

            <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
            <div id="messageContainer_loadLayerTenpoSetting" class="display-none">
                <div class="flexbox-center">
                    <span id="messageText_loadLayerTenpoSetting" class="notice-message"></span>
                </div>
            </div>

            <div class="flexbox-flex-end">
                <div>
                    <div id="actionToggleCriteria_loadLayerTenpoSetting" class="toggle-criteria-button text-button">
                        <span id="actionToggleCriteriaText_loadLayerTenpoSetting">検索条件を閉じる</span>
                        <span id="actionToggleCriteriaSymbol_loadLayerTenpoSetting" class="toggle-symbol">▲</span>
                    </div>
                </div>
            </div>

            <div id="layerForm_loadLayerTenpoSetting_search">
                <div class="criteria-none-tab-area">
                    <div id="actionResetCriteria_loadLayerTenpoSetting" class="reset-criteria-button text-button">
                        <?= $this->AspitFood->resetIcon(); ?>入力リセット
                    </div>
                </div>
                <div class="criteria-none-tab">
                    <div class="criteria-group-header">
                        抽出条件
                    </div>
                    <div class="criteria-group-content">
                        <table id="criteriaTable_extraction_loadLayerTenpoSetting" class="criteria-table">
                            <tr>
                                <td class="criteria-cell-label-search" id="idKigyoSearch">
                                    企業名<?= $this->AspitFood->loupeIcon(); ?>
                                </td>
                                <td>
                                    <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]) ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label-search" id="idTenpoSearch">
                                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                                </td>
                                <td>
                                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true]) ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="criteria-group-header">
                        表示条件
                    </div>
                    <div class="criteria-group-content">
                        <table id="criteriaTable_extraction_loadLayerTenpoSetting" class="criteria-table">
                            <tr>
                                <td class="criteria-cell-label">
                                    <label>表示件数</label>
                                </td>
                                <td class="cell-criteria-field">
                                    <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['id' => 'pageLimit_loadLayerTenpoSetting', 'val' => '10']); ?>
                                    件
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                <?php /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>
                <div id="loadLayerTenpoSetting_requestAdditionFlexContainer" class="flexbox-space-between">
                    <div id="requestAdditionFlexLeft"></div>
                    <div class="request-action-button text-button" id="actionSearch_loadLayerTenpoSetting">
                        検索
                    </div>
                    <div id="requestAdditionFlexRight"></div>
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>

    <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
    <div id="meisaiContainer_loadLayerTenpoSetting">
    </div>
</div>
<input type="hidden" id="resultCode_loadLayerTenpoSetting" value="<?= h($resultCode) ?>"/>
