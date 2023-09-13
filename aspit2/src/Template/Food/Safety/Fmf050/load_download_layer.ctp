<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品データ照会」のファイルダウンロードレイヤのCTPファイル。
 *
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $basicPattern
 * @var array         $jishaRegisteredPattern
 * @var array         $uploadFormatPattern
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
?>

<div id="layerContainer_loadDownload" class="base-color-border">

    <div class="flexbox-space-between">
        <div class="title-main">ダウンロード</div>
        <div id="actionCloseLayer_loadLayerDownload" class="layer-closer-1 layer-close-button text-button">
            閉じる
        </div>
    </div>

<table id="downloadPatternTable" class="detail-table">
    <thead>
        <tr>
            <td class="criteria-cell-label">
                ダウンロードパターン
            </td>
            <td class="cell-criteria-field">
                <div id="downloadPatternArea">
                    <?= $this->AspitFood->radio('downloadPatternCondition',
                        [1 => '基本パターン', 2 => '自社登録パターン', 3 => 'アップロードフォーマット'],
                        ['val' => 1]); ?>
                </div>
            </td>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="criteria-cell-label">ダウンロードパターン設定</td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->select('basicPatternSetting', $basicPattern,
                    ['class' => 'width-full display-none', 'multiple' => false]) ?>
                <?= $this->AspitFood->select('jishaPatternSetting', $jishaRegisteredPattern,
                    ['class' => 'width-full display-none', 'multiple' => false]) ?>
                <?= $this->AspitFood->select('uploadFormatPatternSetting', $uploadFormatPattern,
                    ['class' => 'width-full display-none', 'multiple' => false]) ?>
            </td>
        </tr>
    </tbody>
</table>
    <div id="patternExplanationArea">
        ※基本パターン：ASPITで設定した基本のダウンロードパターン<br>
        ※自社登録パターン：自社で登録したダウンロードパターン
    </div>

    <div id="downloadButtonArea" class="flexbox-center">
        <div class="text-button command-button request-action-button" id="commandKickExeDownload">
            ダウンロード
        </div>
    </div>
</div>
