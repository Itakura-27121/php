<?php
/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string $urlOfBackToMenu
 * @var string $mainTitle
 * @var string $subTitle
 * @var string $categoryId
 * @var string $fcmode
 * @var string $tenpoKubun
 * @var string $baseDate
 * @var bool $isAspit
 * @var bool $isTenpo
 * ・コントローラーで設定したView変数
 * @var mixed[][] $detailData
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandInsertNew" class="text-button command-button">新規登録</li>
<li id="commandConfigureDisplayItem" class="text-button command-button">表示項目<br>設定</li>
<li id="commandConfigureDownloadItem" class="text-button command-button">DL出力<br>項目設定</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandBrowseConfiguration" class="text-button command-button">設定状況<br>確認</li>
<li id="commandConfigureDiscontinue" class="text-button command-button">取扱終了<br>設定</li>
<li id="commandDownload" class="text-button command-button">ダウン<br>ロード</li>
<li id="commandUpdate" class="text-button command-button command-important">更新</li>
<li id="commandShowUploadHistory" class="text-button command-button">アップ<br>ロード履歴</li>
<li id="commandHelp" class="text-button command-button">ヘルプ</li>
<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
    <div class="flexbox-flex-end">
        <div>
            <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
                検索条件を閉じる<span class="toggle-symbol">▲</span>
            </div>
        </div>
        <div id="titleClockContainer">
            <div id="titleClockLabel">現在の時刻</div>
            <div id="titleClockTime"></div>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<table id="criteriaTable">
    <tr>
        <td class="criteria-cell-label">
            <label for="bumon">部門名</label>
        </td>
        <td>
            <select name="bumon" id="bumon" class="width-full">
                <option>選択なし</option>
            </select>
        </td>
        <td rowspan="5">
            <div id="actionResetCriteria" class="reset-criteria-button text-button">
                🔄入力リセット
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label for="hacchuBunrui">発注分類</label>
        </td>
        <td>
            <select name="hacchuBunrui" id="hacchuBunrui" class="width-full">
                <option>選択なし</option>
            </select>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label-search" id="idShiiresakiSearch">
            <label for="shiiresaki">仕入先名🔍</label>
        </td>
        <td>
            <select name="shiiresaki" id="shiiresaki" class="width-full">
                <option>選択なし</option>
            </select>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label for="shokuzaiDaibunrui">食材大分類</label>
        </td>
        <td>
            <select name="shokuzaiDaibunrui" id="shokuzaiDaibunrui" class="width-full">
                <option>選択なし</option>
            </select>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label for="shokuzaiName">食材名称</label>
        </td>
        <td class="cell-criteria-field">
            ＊ <input type="text" name="shokuzaiName" id="shokuzaiName"> ＊
        </td>
    </tr>
</table>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<!--要求部その他-->
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft">
        <p>
            【発注想定日】：2017年9月11日（月）
        </p>
        <p>
            【店舗名】：神戸店
        </p>
    </div>
    <div id="actionSearchAgain" class="request-action-button text-button">
        再検索
    </div>
    <div id="requestAdditionFlexRight">&nbsp;</div>
</div>
<div id="idTargetCount">
    現在表示されている151件の食材が対象となります。
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="resultContainer">
    <div id="resultInfoArea">
        <div id="kingakuTotal">
            発注/締済合計金額：０円
        </div>
    </div>
    <div id="paginationArea" class="flexbox-space-between">
        <div class="flexbox-flex-start">
            <div id="first" class="pagination-button text-button display-none">|<span class="pagination-symbol-prev"></span></div>
            <div id="prev" class="pagination-button text-button display-none"><span class="pagination-symbol-prev"></span></div>
            <div class="pagination-page">
                <select id="page">
                    <option>1</option>
                </select>
                /
                <label for="page">16ページ</label>
                <label id="totalCount">(151件)</label>
            </div>
            <div id="next" class="pagination-button text-button"><span class="pagination-symbol-next"></span></div>
            <div id="last" class="pagination-button text-button"><span class="pagination-symbol-next"></span>|</div>
        </div>
        <div class="flexbox-flex-end">
            <div class="pagination-limit">
                <label for="limit">表示件数</label>
                <select id="limit">
                    <option>10</option>
                </select>件
            </div>
        </div>
    </div>
    <div id="detailArea">
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td class="description">食材名【規格】</td>
                <td class="description">発注量</td>
                <td class="description">発注締済量</td>
                <td class="description">発注単位</td>
                <td class="description">入数</td>
                <td class="description">納品日</td>
                <td class="description">単価</td>
                <td class="description">金額</td>
                <td class="description">前回発注日</td>
                <td class="description">前回実績</td>
                <td class="description">仕入先名</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($detailData as $key => $row) : ?>
                <tr>
                    <td><?= h($row['食材名']) . h($row['規格'] ? ' 【' . $row['規格'] . '】' : '') ?></td>
                    <td><input type="text" title="発注量" class="numeric-8"></td>
                    <td></td>
                    <td><?= h($row['発注単位']) ?></td>
                    <td>1</td>
                    <td><?= h($row['納品日']) ?></td>
                    <td><?= h($row['単価']) ?></td>
                    <td>0</td>
                    <td></td>
                    <td></td>
                    <td>デモ野菜屋さん</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
