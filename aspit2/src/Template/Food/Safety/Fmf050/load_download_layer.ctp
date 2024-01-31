<?php
//インポート
use App\View\AspitFoodView;
use App\Common\Enum\UserType;

/**
 * 「商品データ照会」のファイルダウンロードレイヤのCTPファイル。
 *
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $basicPattern
 * @var array         $jishaRegisteredPattern
 * @var array         $commonPattern
 * @var array         $uploadFormatPattern
 * @var array         $downloadFormatList
 * @var array         $requestData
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
<?php if ($requestData['displayMassageFlg'] === '0'):?>
<table id="downloadPatternTable" class="detail-table">
    <thead>
        <tr>
            <td class="criteria-cell-label">
                ダウンロードパターン
            </td>
            <td class="cell-criteria-field">
                <div id="downloadPatternArea">
                    <?= $this->AspitFood->radio('downloadPatternCondition', $downloadFormatList, ['val' => 1]); ?>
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
                <?php if ($jishaRegisteredPattern):?>
                    <?= $this->AspitFood->select('jishaPatternSetting', $jishaRegisteredPattern,
                        ['class' => 'width-full display-none', 'multiple' => false]) ?>
                <?php endif; ?>
                <?php if ($commonPattern):?>
                    <?= $this->AspitFood->select('commonPatternSetting', $commonPattern,
                        ['class' => 'width-full display-none', 'multiple' => false]) ?>
                <?php endif; ?>
                <?php if ($uploadFormatPattern):?>
                    <?= $this->AspitFood->select('uploadFormatPatternSetting', $uploadFormatPattern,
                        ['class' => 'width-full display-none', 'multiple' => false]) ?>
                <?php endif;?>
            </td>
        </tr>
    </tbody>
</table>
    <div id="patternExplanationArea">
        ※基本パターン：ASPITで設定した基本のダウンロードパターン<br>
        <?php if ($jishaRegisteredPattern):?>
            ※自社登録パターン：自社で登録したダウンロードパターン<br>
        <?php endif; ?>
        <?php if ($commonPattern):?>
            ※共通パターン：外食企業が登録した共通のダウンロードパターン<br>
        <?php endif; ?>
        <?php if ($uploadFormatPattern):?>
            ※アップロードパターン：自社で登録したアップロードパターン
        <?php endif;?>
    </div>

    <div id="downloadButtonArea" class="flexbox-center">
        <div class="text-button command-button request-action-button" id="commandKickExeDownload">
            ダウンロード
        </div>
    </div>
</div>
<?php else:?>
<div class="notice-message">
    <?=h($requestData['outputDateTime'])?>に自動で処理されます。
    <br><br><br>
    上記時間以降、ダウンロード/アップロード履歴画面よりダウンロードしてください。<br><br>
    ※上記時間は処理開始時間です。完了時間では<br>ございませんので御注意ください。<br>
</div>
<?php endif;?>
