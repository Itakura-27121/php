<?php
//インポート
use App\View\AspitFoodView;
use App\Common\Enum\UserType;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var int           $usingCount
 * @var array         $resultList
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 22.5.30   V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加(s-1083) by 川上
 */
?>

<div id="layerContainer_loadLayerTimeRecorderInputControl">

    <div class="flexbox-space-between">
        <div class="title-main">ﾀｲﾑﾚｺｰﾀﾞｰ入力制御設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerTimeRecorderInputControl"
                 class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerTimeRecorderInputControl" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerTimeRecorderInputControl" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerTimeRecorderInputControl', 'type' => 'post']); ?>
        <div id="settingTarget_loadLayerTimeRecorderInputControl" class="width-200px">
            <table class="border-table settingTargetName">
                <tr>
                    <td class="base-color">
                        <span><?= h($resultList['設定対象']) ?></span>
                    </td>
                </tr>
            </table>
        </div>

        <div id="detailArea_loadLayerTimeRecorderInputControl">

            <div id="loadLayerTimeRecorderInputControl_actionClearCriteria"
                 class="clear-layer-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>

            <table id="detailTable_loadLayerTimeRecorderInputControl" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">
                        従業員選択
                    </td>
                    <td colspan="2">
                        <?= $this->AspitFood->radio('employeeSelect', ['0' => '入力', '1' => '一覧'], ['val' => $resultList['従業員表示区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        個人認証方式
                    </td>
                    <td colspan="2">
                        <?php if ($resultList['MNT_AIZE_API管理'] == true) { ?>
                            <?= $this->AspitFood->radio('ownerCertificationMethod', ['0' => 'なし', '1' => 'パスワード', '2' => '静紋', '3' => '静紋（常時）', '4' => '顔認証', '5' => '顔認証（常時）'], ['val' => $resultList['個人認証方式ﾌﾗｸﾞ']]); ?>
                        <?php } else{ ?>
                            <?= $this->AspitFood->radio('ownerCertificationMethod', ['0' => 'なし', '1' => 'パスワード', '2' => '静紋', '3' => '静紋（常時）'], ['val' => $resultList['個人認証方式ﾌﾗｸﾞ']]); ?>
                        <?php } ?>
                    </td>
                </tr>
                <?php if ($this->getAspitSession()->logonUserType() === UserType::ASPIT and $resultList['設定対象'] == '企業基本設定' and $resultList['MNT_AIZE_API管理'] == true) { ?>
                    <input type="hidden" id="logonUserType" value="<?= h($this->getAspitSession()->logonUserType()) ?>"/>
                    <input type="hidden" id="settingTarget" value="<?= h($resultList['設定対象']) ?>"/>
                    <input type="hidden" name="mntAizeApiKanri" id="mntAizeApiKanri" value="<?= h($resultList['MNT_AIZE_API管理']) ?>"/>
                    <input type="hidden" id="patternCount" value="<?= h($resultList['パターン登録数']) ?>"/>
                    <input type="hidden" name="beforeMaxPatternCount" value="<?= h($resultList['最大パターン登録数']) ?>"/>
                    <tr>
                        <td class="criteria-cell-label">
                            最大パターン登録数
                        </td>
                        <td colspan="2">
                            <?= $this->AspitFood->numberselect('maxPatternCount',  [1, 2], ['val' => $resultList['最大パターン登録数']]); ?>
                        </td>
                    </tr>
                <?php } ?>
                <tr>
                    <td rowspan="2" class="criteria-cell-label">
                        ボタン名称／表示
                        <br>（全角１０文字まで）
                    </td>
                    <td class="criteria-cell-label center-text">
                        入店
                    </td>
                    <td>
                        <?= $this->AspitFood->text('buttonNameEntry', 20, ['value' => h($resultList['入店ﾎﾞﾀﾝ名称'])]); ?>
                        <?= $this->AspitFood->radio('buttonDisplayEntry', ['1' => '表示', '0' => '非表示'], ['val' => $resultList['入店ﾎﾞﾀﾝ表示区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        退店
                    </td>
                    <td>
                        <?= $this->AspitFood->text('buttonNameLeave', 20, ['value' => h($resultList['退店ﾎﾞﾀﾝ名称'])]); ?>
                        <?= $this->AspitFood->radio('buttonDisplayLeave', ['1' => '表示', '0' => '非表示'], ['val' => $resultList['退店ﾎﾞﾀﾝ表示区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td rowspan="3" class="criteria-cell-label">
                        カウント表示
                    </td>
                    <td class="criteria-cell-label center-text">
                        <?= h($resultList['ｶｳﾝﾄ名称_1']) ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('countDisplay_1', ['1' => '表示', '0' => '非表示'], ['val' => $resultList['ｶｳﾝﾄ1表示区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        <?= h($resultList['ｶｳﾝﾄ名称_2']) ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('countDisplay_2', ['1' => '表示', '0' => '非表示'], ['val' => $resultList['ｶｳﾝﾄ2表示区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        <?= h($resultList['ｶｳﾝﾄ名称_3']) ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('countDisplay_3', ['1' => '表示', '0' => '非表示'], ['val' => $resultList['ｶｳﾝﾄ3表示区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        タイムレコーダーパターン
                    </td>
                    <td colspan="2">
                        <?= $this->AspitFood->radio('timeRecorderPattern', ['1' => '通常モード', '2' => '簡易モード（確定ボタンあり）', '3' => '簡易モード（確定ボタンなし）'], ['val' => $resultList['タイムレコーダーパターン']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        部署移動
                    </td>
                    <td colspan="2">
                        <?= $this->AspitFood->radio('bushoChangeKubun', ['1' => '使用しない', '2' => '使用する（必須）', '3' => '使用する（任意）'], ['val' => $resultList['部署移動区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        勤怠一覧出力
                    </td>
                    <td colspan="2">
                        <?= $this->AspitFood->radio('kintaiListOutputKubun', ['1' => '使用しない', '2' => '使用する'], ['val' => $resultList['勤怠一覧出力区分']]); ?>
                    </td>
                </tr>
                <?php /*TODO:未実装
                <tr>
                    <td class="criteria-cell-label">
                        勤怠申請
                    </td>
                    <td colSpan="2">
                        <?= $this->AspitFood->radio('kintaiListOutputKubun', ['1' => '利用しない', '2' => '利用する'], ['val' => $resultList['勤怠申請区分']]); ?>
                    </td>
                </tr>
                */ ?>


            </table>
            <br>
            <div class="flexbox-flex-end">
                <?php if ($resultList['新規登録フラグ'] !== '1') { ?>
                    <div class="text-button command-important command-button"
                         id="loadLayerTimeRecorderInputControl_delete">
                        削除
                    </div>
                <?php } ?>
                <div class="text-button command-important command-button" id="loadLayerTimeRecorderInputControl_update">
                    更新
                </div>
            </div>
        </div>
        <input type="hidden" id="loadLayerTimeRecorderInputControl_tenpoCode" value="<?= h($resultList['店舗CD']) ?>"/>
        <?= $this->AspitFood->hidden('loadLayerTimeRecorderInputControl_usingCount', ['val' => $usingCount]); ?>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerTimeRecorderInputControl" value="<?= h($resultCode) ?>"/>
