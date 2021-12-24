<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * 「商品情報アップロード比較確認」の比較画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $requestData         元画面引継値
 * @var array         $headerData          L_商品情報UL履歴の取得データ
 * @var array         $shohinHistoryList   商品情報リスト
 * @var array         $itfHistoryList      ITF情報リスト
 * @var array         $uchiwakeHistoryList 内訳情報リスト
 * @var array         $imageHistoryList    画像情報リスト
 * @version Rev 19.12.10 No.19_040  食の安心項目アップロード(s-980) 新規作成 by 川村
 */

/**
 * 渡された取得データから背景色のCSSのclassを返す
 *
 * @param array $value 取得データ
 * @return string 背景色の色クラス名
 */
$getBackgroundColorClass = function (array $value) {
    if ($value['固定表示ﾌﾗｸﾞ']) {
        return '';
    } elseif ($value['差異有ﾌﾗｸﾞ']) {
        return 'background-color-diff';
    } else {
        return '';
    }
};
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if (!$headerData['確認フラグ']): ?>
    <li id="commandUpdateRecord" class="text-button command-button command-important display-none">確認</li>
<?php endif; ?>
<li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ メインコンテンツの開始 ▼▼▼*/ ?>
<!--メインコンテンツ-->
<div class="criteria-none-tab-area"></div>
<div class="criteria-none-tab">
    <div id="dataArea">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label"> アップロード日時</td>
                <td colspan="2"><?= h($headerData['アップロード日時']); ?></td>
            </tr>
            <tr>
                <td class="criteria-cell-label"> 確認状況</td>
                <td class="table-cell-center"><?= h($headerData['確認状況']); ?></td>
                <td class="criteria-cell-label"> 確認日時</td>
                <td><?= h($headerData['確認日時']); ?></td>
                <td class="criteria-cell-label"> 確認ユーザID</td>
                <td><?= h($headerData['確認ユーザID']); ?></td>
            </tr>
        </table>
        <div id="filterMethodArea">
            <?php
            $filterMethodOptions = [
                ExistsFilter::NOT_EXISTS => '変更項目で絞り込み',
                ExistsFilter::EXISTS     => 'アップロード項目で絞り込み',
                ExistsFilter::ALL        => '全項目'
            ];
            ?>
            <?= $this->AspitFood->radio('filterMethod', $filterMethodOptions, ['val' => ExistsFilter::NOT_EXISTS]); ?>
        </div>
        <?php /* <タブ領域> */ ?>
        <div id="criteriaTabArea" class="criteria-tab-area flexbox-flex-start">
            <?php if ($headerData['商品情報取込結果'] === '1'): ?>
                <div id="criteriaTab_shohin" class="criteria-tab-item criteria-tab-item-off">商品情報</div>
            <?php endif; ?>
            <?php if ($headerData['ITF情報取込結果'] === '1'): ?>
                <div id="criteriaTab_itf" class="criteria-tab-item criteria-tab-item-off">ITF情報</div>
            <?php endif; ?>
            <?php if ($headerData['内訳情報取込結果'] === '1'): ?>
                <div id="criteriaTab_uchiwake" class="criteria-tab-item criteria-tab-item-off">内訳情報</div>
            <?php endif; ?>
            <?php if ($headerData['画像情報取込結果'] === '1'): ?>
                <div id="criteriaTab_image" class="criteria-tab-item criteria-tab-item-off">画像情報</div>
            <?php endif; ?>
            <div class="criteria-tab-after"></div>
        </div>
        <div id="detailArea">
            <?php /* 商品情報領域 */ ?>
            <?php if ($headerData['商品情報取込結果'] === '1'): ?>
                <div class="criteria-tab-content display-none" id="criteriaTabContent_shohin">
                    <table class="criteria-table">
                        <thead>
                        <tr>
                            <td class="criteria-cell-label table-cell-center">項目名</td>
                            <td class="criteria-cell-label table-cell-center">変更前</td>
                            <td class="criteria-cell-label table-cell-center">変更後</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($shohinHistoryList as $key => $item): ?>
                            <?php foreach ($item as $row => $value): ?>
                                <tr class="<?= h($getBackgroundColorClass($value)); ?>"
                                    data-diff="<?= $value['差異有ﾌﾗｸﾞ']; ?>"
                                    data-exist="<?= $value['UL項目有ﾌﾗｸﾞ']; ?>"
                                    data-required="<?= $value['固定表示ﾌﾗｸﾞ']; ?>">
                                    <td class="criteria-cell-label"><?= h($row); ?></td>
                                    <td><?= $value['変更前']; ?></td>
                                    <td><?= $value['変更後']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php /* ITF情報領域 */ ?>
            <?php if ($headerData['ITF情報取込結果'] === '1'): ?>
                <div class="criteria-tab-content display-none" id="criteriaTabContent_itf">
                    <table class="criteria-table">
                        <thead>
                        <tr>
                            <td class="criteria-cell-label table-cell-center">項目名</td>
                            <td class="criteria-cell-label table-cell-center">変更前</td>
                            <td class="criteria-cell-label table-cell-center">変更後</td>
                        </tr>
                        </thead>
                        <?php
                        /* ITFコードのセレクト生成 */
                        $select = [];
                        foreach ($itfHistoryList as $key => $item) {
                            foreach ($item as $row => $value) {
                                if ($row === 'ITFコード') {
                                    $select += [$key => $value['変更後']];
                                    break;
                                }
                            }
                        }
                        ?>
                        <tbody>
                        <?php foreach ($itfHistoryList as $key => $item): ?>
                            <?php foreach ($item as $row => $value): ?>
                                <?php if ($row !== 'ITFコード'): ?>
                                    <tr class="itf-code-<?= h($key); ?> <?= h($getBackgroundColorClass($value)); ?>"
                                        data-diff="<?= $value['差異有ﾌﾗｸﾞ']; ?>"
                                        data-exist="<?= $value['UL項目有ﾌﾗｸﾞ']; ?>"
                                        data-required="<?= $value['固定表示ﾌﾗｸﾞ']; ?>">
                                        <td class="criteria-cell-label"><?= h($row); ?></td>
                                        <td><?= $value['変更前']; ?></td>
                                        <td><?= $value['変更後']; ?></td>
                                    </tr>
                                    <?php if ($row === '共通商品コード'): ?>
                                        <?php /* 共通商品コードの次行にITFコードを表示 */ ?>
                                        <tr data-required="1"> <?php /* ITFコードは固定表示 */ ?>
                                            <td class="criteria-cell-label">ITFコード</td>
                                            <td colspan="2">
                                                <?= $this->AspitFood->select('itfCode', $select, ['class' => 'width-full']) ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php /* 内訳情報領域 */ ?>
            <?php if ($headerData['内訳情報取込結果'] === '1'): ?>
                <div class="criteria-tab-content display-none" id="criteriaTabContent_uchiwake">
                    <table class="criteria-table">
                        <thead>
                        <tr>
                            <td class="criteria-cell-label table-cell-center">項目名</td>
                            <td class="criteria-cell-label table-cell-center">変更前</td>
                            <td class="criteria-cell-label table-cell-center">変更後</td>
                        </tr>
                        </thead>
                        <?php
                        /* 内訳商品のメーカープライベートコードのセレクト生成 */
                        $select = [];
                        foreach ($uchiwakeHistoryList as $key => $item) {
                            foreach ($item as $row => $value) {
                                if ($row === '内訳商品のメーカープライベートコード') {
                                    $select += [$key => $value['変更後']];
                                    break;
                                }
                            }
                        }
                        ?>
                        <tbody>
                        <?php foreach ($uchiwakeHistoryList as $key => $item): ?>
                            <?php foreach ($item as $row => $value): ?>
                                <?php if ($row !== '内訳商品のメーカープライベートコード'): ?>
                                    <tr class="uchiwake-code-<?= h($key); ?> <?= h($getBackgroundColorClass($value)); ?>"
                                        data-diff="<?= $value['差異有ﾌﾗｸﾞ']; ?>"
                                        data-exist="<?= $value['UL項目有ﾌﾗｸﾞ']; ?>"
                                        data-required="<?= $value['固定表示ﾌﾗｸﾞ']; ?>">
                                        <td class="criteria-cell-label"><?= h($row); ?></td>
                                        <td><?= $value['変更前']; ?></td>
                                        <td><?= $value['変更後']; ?></td>
                                    </tr>
                                    <?php if ($row === '共通商品コード'): ?>
                                        <?php /* 共通商品コードの次行に内訳商品のメーカープライベートコードを表示 */ ?>
                                        <tr data-required="1"> <?php /* 内訳商品のメーカープライベートコードは固定表示 */ ?>
                                            <td class="criteria-cell-label">内訳商品のメーカープライベートコード</td>
                                            <td colspan="2">
                                                <?= $this->AspitFood->select('uchiwakeCode', $select, ['class' => 'width-full']) ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php /* 画像情報領域 */ ?>
            <?php if ($headerData['画像情報取込結果'] === '1'): ?>
                <div class="criteria-tab-content display-none" id="criteriaTabContent_image">
                    <table class="criteria-table">
                        <thead>
                        <tr>
                            <td class="criteria-cell-label table-cell-center">項目名</td>
                            <td class="criteria-cell-label table-cell-center">変更前</td>
                            <td class="criteria-cell-label table-cell-center">変更後</td>
                        </tr>
                        </thead>
                        <?php
                        /* 画像区分のセレクト生成 */
                        $select = [];
                        foreach ($imageHistoryList as $key => $item) {
                            foreach ($item as $row => $value) {
                                if ($row === '画像区分') {
                                    $select += [$key => $value['変更後']];
                                    break;
                                }
                            }
                        }
                        ?>
                        <tbody>
                        <?php foreach ($imageHistoryList as $key => $item): ?>
                            <?php foreach ($item as $row => $value): ?>
                                <?php if ($row !== '画像区分'): ?>
                                    <tr class="image-code-<?= h($key); ?> <?= h($getBackgroundColorClass($value)); ?>"
                                        data-diff="<?= $value['差異有ﾌﾗｸﾞ']; ?>"
                                        data-exist="<?= $value['UL項目有ﾌﾗｸﾞ']; ?>"
                                        data-required="<?= $value['固定表示ﾌﾗｸﾞ']; ?>">
                                        <td class="criteria-cell-label"><?= h($row); ?></td>
                                        <td><?= $value['変更前']; ?></td>
                                        <td><?= $value['変更後']; ?></td>
                                    </tr>
                                    <?php if ($row === '共通商品コード'): ?>
                                        <?php /* 共通商品コードの次行に画像区分を表示 */ ?>
                                        <tr data-required="1"> <?php /* 画像区分は固定表示 */ ?>
                                            <td class="criteria-cell-label">画像区分</td>
                                            <td colspan="2">
                                                <?= $this->AspitFood->select('imageCode', $select, ['class' => 'width-full']) ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'dataForm', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => h($requestData['shoriId'])]); ?>
<?= $this->AspitFood->hidden('makerCode', ['val' => h($requestData['makerCode'])]); ?>
<?= $this->AspitFood->hidden('makerPrivateCode', ['val' => h($requestData['makerPrivateCode'])]); ?>
<?= $this->AspitFood->hidden('commonShohinCode', ['val' => h($requestData['commonShohinCode'])]); ?>
<?= $this->AspitFood->formEnd(); ?>



