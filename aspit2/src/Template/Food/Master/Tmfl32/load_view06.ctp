<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 */
?>
<div id="view03LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">警告詳細パターン選択</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <p>&nbsp;</p>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view03MessageContainer">
        <div class="view03-sub-title">
            <span id="view03MessageText">警告詳細パターン選択について</span>
        </div>
    </div>
    <div class="view03-message">
        <p>警告詳細パターンを指定します。</p>
        <p>&nbsp;</p>
        <p>警告詳細設定にて登録したパターンが表示されます。</p>
        <p>&nbsp;</p>
        <p>FC店舗では、</p>
        <p>FCジー企業にて管理対象店舗の設定をこの基本マスタに準拠する</p>
        <p>が設定されている場合、リンクが表示されます。</p>
        <p>リンククリックにて詳細内容を確認することができます。</p>
        <p>設定情報がない場合は、空表示されます。</p>
    </div>
</div>

