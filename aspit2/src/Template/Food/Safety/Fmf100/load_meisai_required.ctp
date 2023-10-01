<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」の必須項目設定のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

<p>MEMO:VIEW02</p>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'selectForm', 'type' => 'post']); ?>
<div id="detailArea_loadMeisaiRequired" class="gridLayout">
    <div>
        <div class="criteria-group-header">項目絞込設定</div>
        <div class="border-box">
            <table id="narrowTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">項目絞込</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td class="light-color">商品情報</td>
                </tr>
                <tr>
                    <td class="innerArea">
                        <div class="inner-border-box">
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?>全選択</div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('checkbox', []); ?><span>業務用商品（基本）</span></div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('checkbox', []); ?><span>業務用商品（品質）</span></div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('checkbox', []); ?><span>家庭用商品（基本）</span></div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('checkbox', []); ?><span>家庭用商品（品質）</span></div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('checkbox', []); ?><span>酒類（基本）</span></div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('checkbox', []); ?><span>カテゴリーなし</span></div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('checkbox', []); ?><span>PITS項目</span></div>
                        </div>

                        <div id="shohin_header" class="bg_blue criteria-group-header">
                            <span id="toggleIcons_shohinGroup" class="image-button"><?= $this->AspitFood->toggleIcons('shohinGroup'); ?></span>
                            <label>商品情報</label>
                        </div>
                        <div id="shohinGroup">
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>商品基本</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>調理方法</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>表示</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>品質一般</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>品質詳細</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>アレルゲン</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>遺伝子組み換え</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>計算用栄養成分</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>表示用栄養成分</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>酒類</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>価格</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>運用・管理用</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>ASPIT使用期間</span></div>
                        </div>

                        <div id="itf_header" class="bg_orange criteria-group-header">
                            <span id="toggleIcons_itfGroup" class="image-button"><?= $this->AspitFood->toggleIcons('itfGroup'); ?></span>
                            <label>ITF情報</label>
                        </div>
                        <div id="itfGroup">
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>IT基本情報</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>バック（内装）</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>ケース（外装）</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>梱（バンド掛・半裁品）</span></div>
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>パレット</span></div>
                        </div>

                        <div id="breakdown_header" class="bg_skin criteria-group-header">
                            <span id="toggleIcons_breakdownGroup" class="image-button"><?= $this->AspitFood->toggleIcons('breakdownGroup'); ?></span>
                            <label>内訳情報</label>
                        </div>
                        <div id="breakdownGroup">
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>内訳情報</span></div>
                        </div>

                        <div id="attached_header" class="bg_green criteria-group-header">
                            <span id="toggleIcons_attachedGroup" class="image-button">
                                <?= $this->AspitFood->toggleIcons('attachedGroup', ["class" => "attachedGroup"]); ?>
                            </span>
                            <label>画像添付ファイル情報</label>
                        </div>
                        <div id="attachedGroup">
                            <div><?= $this->AspitFood->checkbox('checkbox', []); ?><span>画像添付ファイル情報</span></div>
                        </div>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <div class="criteria-group-header">項目選択</div>
        <div class="border-box">
            <div id="selectAll_select_top" class="text-button input-button normal-color-button">全て選択</div>
            <table id="selectTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">項目名</td>
                    <td class="criteria-cell-label center select">選択</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>aa</td>
                    <td class="center">済</td>
                </tr>
                <tr class="bg_blue">
                    <td>
                        <span class="description">
                            メーカーコード
                            <input type="hidden" class="id" value="description_makerCode">
                        </span>
                    </td>
                    <td class="center">
                        <div id="button_makerCode" class="text-button select-button normal-color-button">追加</div>
                    </td>
                </tr>
                <tr class="bg_orange">
                    <td>aa</td>
                    <td class="center select">aa</td>
                </tr>
                <tr class="bg_skin">
                    <td>aa</td>
                    <td class="center select">aa</td>
                </tr>
                <tr class="bg_green">
                    <td>aa</td>
                    <td class="center select">aa</td>
                </tr>
                </tbody>

            </table>
            <div id="selectAll_select_bottom" class="text-button input-button normal-color-button">全て選択</div>
        </div>
    </div>

    <div>
        <div class="criteria-group-header">必須項目選択</div>
        <div class="border-box">
            <div id="selectAll_required_top" class="text-button input-button normal-color-button">全て選択</div>
            <table id="requiredTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">項目名</td>
                    <td class="criteria-cell-label center select">選択</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>aa</td>
                    <td class="center select">済</td>
                </tr>
                <tr>
                    <td><span class="description">説明レイヤ有</span></td>
                    <td class="center">
                        <div id="select_testName" class="text-button release-button normal-color-button">解除</div>
                    </td>
                    <input type="hidden" class="id" value="description_testName">
                </tr>
                <tr class="bg_blue">
                    <td><span class="description">説明レイヤ有</span></td>
                    <td class="center select">
                        <div id="select_testName" class="text-button release-button normal-color-button">解除</div>
                    </td>
                    <input type="hidden" class="id" value="description_testName">
                </tr>
                <tr class="bg_orange">
                    <td>aa</td>
                    <td class="center select">aa</td>
                </tr>
                <tr class="bg_skin">
                    <td>aa</td>
                    <td class="center select">aa</td>
                </tr>
                <tr class="bg_green">
                    <td>aa</td>
                    <td class="center select">aa</td>
                </tr>
                </tbody>

            </table>
            <div id="selectAll_required_bottom" class="text-button input-button normal-color-button">全て選択</div>
        </div>
    </div>
</div>
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="resultCode_loadMeisaiRequired" value="<?= h($resultCode) ?>"/>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_makerCode">
    <div class="flexbox-space-between">
        <div class="title-main">メーカーコード</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div class="description-text-block">
            <ul>
                <li>テキスト</li>
            </ul>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

