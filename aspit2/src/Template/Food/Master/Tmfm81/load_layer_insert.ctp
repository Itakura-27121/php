<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\View\AspitFoodView;

/**
 * 「APIユーザマスタ」の新規登録レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $dataList
 * @version  Rev 25.5.27  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
?>

<div id="layerContainer_loadLayerInsert">
    <div class="flexbox-space-between">
        <div class="title-main">APIユーザID発行</div>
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
            <div class="flexbox-space-between">
                <div id="actionResetCriteria_loadLayerInsert" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
            <table id="criteriaTable_loadLayerInsert" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">
                        クライアント
                    </td>
                    <td>
                        <span><?= h($dataList['クライアント名称']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" id="idKigyoSearch">
                        <span>企業名</span>
                        <?= $this->AspitFood->loupeIcon(); ?>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <span>企業種別</span>
                    </td>
                    <td>
                        <?php
                        $fcModeList = [
                            FcMode::NORMAL => '通常',
                            FcMode::FC_SEE => 'FCジー',
                            FcMode::FC_SER => 'FCザー',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('fcMode', $fcModeList, ['val' => FcMode::NORMAL, 'id' => 'fcMode_loadLayer']); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionInsert_loadLayerInsert">
                    登録
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerInsert" value="<?= h($resultCode) ?>"/>
