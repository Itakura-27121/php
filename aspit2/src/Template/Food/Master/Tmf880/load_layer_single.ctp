<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmf880Define;
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(臨時)」の個別設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 24.9.9   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。

//TODO ダミー
$kubun = (string)rand(1, 3); //1:休日、2:配送、3:締時間

?>

<div id="layerContainer_loadLayerSingle">
    <div class="flexbox-space-between">
        <div class="title-main">休日・追加配送・締時間設定</div>
        <div>
            <div class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayer" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayer', 'type' => 'post']); ?>
        <div id="detailArea_loadLayer">
            <div class="message-update-target"><span></span>の臨時設定を行います。</div>
            <table class="layer-operation-table criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">設定操作</td>
                    <td>
                        <?php /* TODO ダミーデータをべた書き、締時間のときラベルになる */ ?>
                        <?php if ($kubun === Tmf880Define::OPERATION_SHIME_TIME): ?>
                            締時間
                            <input type="hidden" name="operation" value="<?= h(Tmf880Define::OPERATION_SHIME_TIME) ?>"/>
                        <?php else: ?>
                            <?= $this->AspitFood->radio('operation', Tmf880Define::getOperationList12(), ['val' => Tmf880Define::OPERATION_HOLIDAY]); ?>
                        <?php endif; ?>
                    </td>
                </tr>
                </tbody>
            </table>

            <table class="layer-operation-table criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">処理対象</td>
                    <td>
                        <?php /* TODO ダミーデータをべた書き */ ?>
                        2001：営業所＿２００１
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">対象日付</td>
                    <td>
                        <?php /* TODO ダミーデータをべた書き */ ?>
                        <?= h(date_create_immutable('today')->format(DateTimeUtility::DATE)) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">配送パターン名</td>
                    <td>
                        <?php /* TODO ダミーデータをべた書き */ ?>
                        基本配送
                    </td>
                </tr>
                </tbody>
            </table>

            <?php /* TODO クラス名精査：tr-holiday, tr-lead-time, tr-shime-time */ ?>
            <table class="layer-operation-table criteria-table">
                <tbody>
                <tr class="tr-holiday display-none">
                    <td class="criteria-cell-label">休日期間</td>
                    <td>
                        選択日から
                        <?php /* TODO ダミーデータをべた書き */ ?>
                        <?= $this->AspitFood->select('holiday', ['1' => '1日間']); ?>
                    </td>
                </tr>
                <tr class="tr-lead-time display-none">
                    <td class="criteria-cell-label">リードタイム</td>
                    <td>
                        <?php /* TODO ダミーデータをべた書き */ ?>
                        <?= $this->AspitFood->select('leadTime', ['14' => '14日前']); ?>
                    </td>
                </tr>
                <tr class="tr-shime-time display-none">
                    <td class="criteria-cell-label">締時間</td>
                    <td>
                        <?php /* TODO ダミーデータをべた書き */ ?>
                        <?= $this->AspitFood->select('shimeTime', ['00:00' => '24:00(00:00)']); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="message-update-haisou">
                <p>※基本の締時間を使用する場合は、空白で設定してください。</p>
                <p>※締の対象納品日の最大日数は、4週間(28日)となっております。</p>
            </div>
            <div class="layer-bottom-container flexbox-center">
                <div id="actionUpdate_loadLayerSingle" class="text-button command-important command-button">
                    更新
                </div>
                <div id="actionDelete_loadLayerSingle" class="text-button command-important command-button">
                    設定削除
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerSingle" value="<?= h($resultCode) ?>"/>
