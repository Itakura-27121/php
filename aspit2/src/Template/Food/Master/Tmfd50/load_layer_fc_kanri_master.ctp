<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「FC管理マスタ」のFC管理マスタメンテレイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 20.5.21  No.72 FC請求の適格請求書対応（s-1017） 新規作成 by 川村
 */
$colspan = 6;
?>

<div id="layerContainer_loadLayerFcKanriMaster" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">ＦＣ管理マスタ設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerFcKanriMaster" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerFcKanriMaster" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerFcKanriMaster" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerFcKanriMaster', 'type' => 'post']); ?>
        <div id="actionResetCriteria_loadLayerFcKanriMaster" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
        <div id="detailArea_loadLayerFcKanriMaster">
            <table id="criteriaTable_loadLayerFcKanriMaster" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">FCｼﾞｰ企業</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求書名称</td>
                    <td colspan="<?= $colspan; ?>">
                        <?= $this->AspitFood->text('seikyuName', 30, ['id' => 'seikyuName_loadLayerFcKanriMaster', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先郵便番号</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先住所１</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先住所２</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先担当者</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先電話番号</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先ＦＡＸ番号</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label description">請求元情報１
                        <input type="hidden" class="id" value="description_seikyuMotoInfo">
                    </td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label description">請求元情報２
                        <input type="hidden" class="id" value="description_seikyuMotoInfo">
                    </td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label description">請求元情報３
                        <input type="hidden" class="id" value="description_seikyuMotoInfo">
                    </td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">締日</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求サイト</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">支払期日</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        取引先銀行
                        ＊
                    </td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        取引先銀行支店
                        ＊
                    </td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        口座情報
                        ＊
                    </td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">課金対象仕入先</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">残高管理</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求書出力方法</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求消費税計算方法</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求消費税端数処理</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">仕入分消費税計算単位</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">仕入分合計端数桁</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">仕入分合計端数処理</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ掛率</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ上限金額</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ下限金額</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ対象月度</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ対象売上</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ端数桁</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ロイヤリティ端数処理</td>
                    <td colspan="<?= $colspan; ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">個別請求</td>
                    <td class="criteria-cell-label">項目名</td>
                    <td class="criteria-cell-label">金額</td>
                    <td class="criteria-cell-label">請求区分</td>
                    <td class="criteria-cell-label">発生単位</td>
                    <td class="criteria-cell-label">明細区分</td>
                    <td class="criteria-cell-label">税率区分</td>
                </tr>
                <?php for ($idx = 1; $idx <= 10; $idx++): ?>
                    <tr>
                        <td class="criteria-cell-label"><?= '請求金額' . $idx; ?></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                <?php endfor; ?>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionUpdate_loadLayerFcKanriMaster">
                    更新
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerFcKanriMaster" value="<?= h($resultCode) ?>"/>
