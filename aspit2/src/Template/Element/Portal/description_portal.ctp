<?php
/*
 * ポータル用項目説明エレメント
 * 
 */
?>

<div class="layer-description" id="<?= $id ?>">
    <div class="flexbox-space-between">
        <div class="title-main"><?= $title ?></div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
    	<?= nl2br(h($text)) ?>
    </div>
</div>
