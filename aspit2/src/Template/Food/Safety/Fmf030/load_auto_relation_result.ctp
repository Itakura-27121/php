<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 自動関連付けの結果表示のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $titleKey
 * @var array         $shokuzaiKbn
 * @var array         $noJanCodeData
 * @var array         $noShohinData
 * @var array         $multipleShohinData
 * @var array         $multipleItfCodeData
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<div class="flexbox-center">
    <span id="messageText_AutoRelationResult" class="notice-message"></span>
</div>
<?php if (count($noJanCodeData) > 0 or count($noShohinData) > 0 or count($multipleShohinData) > 0 or count($multipleItfCodeData) > 0): ?>
    <div class="margin-top-20px flexbox-center">
        <div class="text-button request-action-button" id="actionSearch_ReSearch">
            関連付けに失敗した食材のみを再検索
        </div>
    </div>
<?php endif; ?>
<?php if (count($noJanCodeData) > 0): ?>
    <div>
        <div class="margin-top-20px flexbox-center">
            <span class="notice-message">以下の食材はJANCDが設定されていないため、関連付けできませんでした。</span>
        </div>
        <div id="margin-top-20px flexbox-center">
            <table id="detailArea_noJanCode" class="detail-table">
                <thead>
                <tr>
                    <td class="shokuzaiCode"><?= $this->getAspitSession()->workUserType() === UserType::SHIIRE ? '仕入先' : '業者' ?>食材コード</td>
                    <td class="shokuzaiName"><?= $this->getAspitSession()->workUserType() === UserType::SHIIRE ? '仕入先' : '業者' ?>食材名称</td>
                    <td class="kigyoName"><?= $this->getAspitSession()->workUserType() === UserType::SHIIRE ? '企業' : '仕入先' ?>名称</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($noJanCodeData as $key => $row): ?>
                    <tr <?php echo ($row['kigyoCode'] == 0) ? 'id="titleRow"' : ''; ?>>
                        <?php if ($titleKey !== $row['shokuzaiCode'] . $row['shokuzaiName']): ?>
                            <?php $titleKey = $row['shokuzaiCode'] . $row['shokuzaiName'] ?>
                            <td class="shokuzaiCode">
                                <span><?= h($row['shokuzaiCode']) ?></span>
                                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                            </td>
                            <td class="shokuzaiName">
                                <span><?= h($row['shokuzaiName']) ?></span>
                            </td>
                        <?php else: ?>
                            <td colspan="2">
                            </td>
                        <?php endif; ?>
                        <td class="kigyoName">
                            <span><?= h($row['kigyoName']) ?></span>
                        </td>
                        <?= $this->AspitFood->hidden('shokuzaiCode', ['val' => $row['shokuzaiCode']]); ?>
                        <?= $this->AspitFood->hidden('shokuzaiName', ['val' => $row['shokuzaiName']]); ?>
                        <?= $this->AspitFood->hidden('kigyoCode', ['val' => $row['kigyoCode']]); ?>
                        <?= $this->AspitFood->hidden('janCode', ['val' => $row['janCode']]); ?>
                        <?= $this->AspitFood->hidden('titleKey', ['val' => $titleKey]); ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if (count($noShohinData) > 0): ?>
    <div>
        <div class="margin-top-20px flexbox-center">
            <span class="notice-message">以下の食材はJANCDに紐づく商品情報が存在しないため、関連付けできませんでした。</span>
        </div>
        <div id="margin-top-20px flexbox-center">
            <table id="detailArea_noShohin" class="detail-table">
                <thead>
                <tr>
                    <td class="shokuzaiCode">仕入先食材コード</td>
                    <td class="shokuzaiName">仕入先食材名称</td>
                    <td class="kigyoName">企業名称</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($noShohinData as $key => $row): ?>
                    <tr <?php echo ($row['kigyoCode'] == 0) ? 'id="titleRow"' : ''; ?>>
                        <?php if ($titleKey !== $row['shokuzaiCode'] . $row['shokuzaiName']): ?>
                            <?php $titleKey = $row['shokuzaiCode'] . $row['shokuzaiName'] ?>
                            <td class="shokuzaiCode">
                                <span><?= h($row['shokuzaiCode']) ?></span>
                                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                            </td>
                            <td class="shokuzaiName">
                                <span><?= h($row['shokuzaiName']) ?></span>
                            </td>
                        <?php else: ?>
                            <td colspan="2">
                            </td>
                        <?php endif; ?>
                        <td class="kigyoName">
                            <span><?= h($row['kigyoName']) ?></span>
                        </td>
                        <?= $this->AspitFood->hidden('shokuzaiCode', ['val' => $row['shokuzaiCode']]); ?>
                        <?= $this->AspitFood->hidden('shokuzaiName', ['val' => $row['shokuzaiName']]); ?>
                        <?= $this->AspitFood->hidden('kigyoCode', ['val' => $row['kigyoCode']]); ?>
                        <?= $this->AspitFood->hidden('janCode', ['val' => $row['janCode']]); ?>
                        <?= $this->AspitFood->hidden('titleKey', ['val' => $titleKey]); ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if (count($multipleShohinData) > 0): ?>
    <div>
        <div class="margin-top-20px flexbox-center">
            <span class="notice-message">以下の食材はJANCDに紐づく商品情報が複数存在したため、関連付けできませんでした。</span>
        </div>
        <div id="margin-top-20px flexbox-center">
            <table id="detailArea_multipleShohin" class="detail-table">
                <thead>
                <tr>
                    <td class="shokuzaiCode">仕入先食材コード</td>
                    <td class="shokuzaiName">仕入先食材名称</td>
                    <td class="kigyoName">企業名称</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($multipleShohinData as $key => $row): ?>
                    <tr <?php echo ($row['kigyoCode'] == 0) ? 'id="titleRow"' : ''; ?>>
                        <?php if ($titleKey !== $row['shokuzaiCode'] . $row['shokuzaiName']): ?>
                            <?php $titleKey = $row['shokuzaiCode'] . $row['shokuzaiName'] ?>
                            <td class="shokuzaiCode">
                                <span><?= h($row['shokuzaiCode']) ?></span>
                                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                            </td>
                            <td class="shokuzaiName">
                                <span><?= h($row['shokuzaiName']) ?></span>
                            </td>
                        <?php else: ?>
                            <td colspan="2">
                            </td>
                        <?php endif; ?>
                        <td class="kigyoName">
                            <span><?= h($row['kigyoName']) ?></span>
                        </td>
                        <?= $this->AspitFood->hidden('shokuzaiCode', ['val' => $row['shokuzaiCode']]); ?>
                        <?= $this->AspitFood->hidden('shokuzaiName', ['val' => $row['shokuzaiName']]); ?>
                        <?= $this->AspitFood->hidden('kigyoCode', ['val' => $row['kigyoCode']]); ?>
                        <?= $this->AspitFood->hidden('janCode', ['val' => $row['janCode']]); ?>
                        <?= $this->AspitFood->hidden('titleKey', ['val' => $titleKey]); ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if (count($multipleItfCodeData) > 0): ?>
    <div>
        <div class="margin-top-20px flexbox-center">
            <span class="notice-message">以下の食材はJANCDに紐づく商品情報のITFコードが複数存在したため、関連付けできませんでした。</span>
        </div>
        <div id="margin-top-20px flexbox-center">
            <table id="detailArea_multipleItfCode" class="detail-table">
                <thead>
                <tr>
                    <td class="shokuzaiCode">仕入先食材コード</td>
                    <td class="shokuzaiName">仕入先食材名称</td>
                    <td class="kigyoName">企業名称</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($multipleItfCodeData as $key => $row): ?>
                    <tr <?php echo ($row['kigyoCode'] == 0) ? 'id="titleRow"' : ''; ?>>
                        <?php if ($titleKey !== $row['shokuzaiCode'] . $row['shokuzaiName']): ?>
                            <?php $titleKey = $row['shokuzaiCode'] . $row['shokuzaiName'] ?>
                            <td class="shokuzaiCode">
                                <span><?= h($row['shokuzaiCode']) ?></span>
                                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                            </td>
                            <td class="shokuzaiName">
                                <span><?= h($row['shokuzaiName']) ?></span>
                            </td>
                        <?php else: ?>
                            <td colspan="2">
                            </td>
                        <?php endif; ?>
                        <td class="kigyoName">
                            <span><?= h($row['kigyoName']) ?></span>
                        </td>
                        <?= $this->AspitFood->hidden('shokuzaiCode', ['val' => $row['shokuzaiCode']]); ?>
                        <?= $this->AspitFood->hidden('shokuzaiName', ['val' => $row['shokuzaiName']]); ?>
                        <?= $this->AspitFood->hidden('kigyoCode', ['val' => $row['kigyoCode']]); ?>
                        <?= $this->AspitFood->hidden('janCode', ['val' => $row['janCode']]); ?>
                        <?= $this->AspitFood->hidden('titleKey', ['val' => $titleKey]); ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadAutoRelationResult" value="<?= h($resultCode) ?>"/>
<input type="hidden" name="shokuzaiKbn" value="<?= h($shokuzaiKbn) ?>">

