<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Utility\DateTimeUtility;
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
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerFcKanriMaster" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">レイヤのサンプル（loadLayerFcKanriMaster）</div>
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
        <div id="detailArea_loadLayerFcKanriMaster">
            <table id="criteriaTable_loadLayerFcKanriMaster" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">コード</td>
                    <td>
                        <?= $this->AspitFood->text('code', 8, ['id' => 'code_loadLayerFcKanriMaster', 'class' => 'numeric-8']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">名称</td>
                    <td>
                        <?= $this->AspitFood->text('name', 30, ['id' => 'name_loadLayerFcKanriMaster', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">区分</td>
                    <td>
                        <?= $this->AspitFood->radio('kubun', ExistsFilter::getList(), ['class' => 'kubun', 'val' => ExistsFilter::NOT_EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label description">数量
                        <input type="hidden" class="id" value="description_protoCode">
                    </td>
                    <td>
                        <?= $this->AspitFood->text('amount', 8, ['id' => 'amount_loadLayerFcKanriMaster', 'class' => 'numeric-8', 'val' => '0']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">倍率</td>
                    <td>
                        <?= $this->AspitFood->text('rate', 8, ['id' => 'rate_loadLayerFcKanriMaster', 'class' => 'numeric-8', 'val' => '1.000']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ファイル名</td>
                    <td>
                        <?= $this->AspitFood->text('fileName', 100, ['id' => 'fileName_loadLayerFcKanriMaster', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionInsert_loadLayerFcKanriMaster">
                    登録
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerFcKanriMaster" value="<?= h($resultCode) ?>"/>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php
/* TODO: 項目説明レイヤが必要な場合だけ実装してください。不要ならば削除してください。
 * 項目説明レイヤはエレメントを下記のように「$this->element('名称')」で取り込むか、直接HTMLを書きます。
 * 画面固有の場合は直接HTMLを書いてください。
 * 複数のプログラムで共通の場合はエレメントを使用します。
 * TODO: エレメント使用は共通部品扱いとなります。Slackなどを通じて共通部品チームに確認を取ってください。
 * エレメント取り込みの場合は省略することもできます。
 * 省略した場合は、最初の押下時にAjaxで読み込みます。
 */
?>
<?= $this->element('description_protoCode') ?>
    <div class="layer-description" id="description_protoName">
        <div class="flexbox-space-between">
            <div class="title-main">「名称(サンプル用)」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            LIKE検索用の名称を指定します
        </div>
    </div>
    <div class="layer-description" id="description_amount">
        <div class="flexbox-space-between">
            <div class="title-main">「数量」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            最小値と最大値はサンプル画面(明細なし)での設定値に従います。<br>
            <?= date_create('now')->format(DateTimeUtility::DATE_TIME); ?>時点では、
            最小値＝<?= h($settingList['数量最小値']); ?>、最大値＝<?= h($settingList['数量最大値']); ?>です。
        </div>
    </div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>
