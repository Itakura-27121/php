<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「発注入力」の明細更新後画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var string        $parameterShortnessFlag
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var mixed[]       $errorList
 * @var int           $recordTotal
 * @version Rev 18.5.15  No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
?>
<div id="view05Container">

    <?= $this->AspitFood->hidden('parameterShortnessFlag', ['value' => $parameterShortnessFlag, 'id' => 'idView05ParameterShortnessFlag']) ?>
    <?= $this->AspitFood->hidden('resultCode', ['value' => $resultCode]) ?>

    <div id="view05MessageContainer" class="notice-message">
        <?php if ($recordTotal > 0): ?>
            <?= lfToBr(h($recordTotal . " / " . $requestData['searchResultCount'] . " 件 の発注データを確かに更新しました。\n\n\n")) ?>
            <?= lfToBr(h("引続き発注入力する場合、検索条件を指定して、検索実行ボタンを押してください。")) ?>
            <?php if (true): //通常発注入力の場合【Rev 18.5.15 : 即受追加は対応しない】 ?>
                <?= lfToBr(h("\n入力済みの食材を確認する場合、発注入力済検索実行ボタンを押してください。")) ?>
            <?php endif; ?>
        <?php else: ?>
            <?php /* 更新対象のデータがありませんでした。 */ ?>
            <?= lfToBr(h($resultMessage)) ?>
        <?php endif; ?>
    </div>

    <?php foreach ($errorList as $errorInformationDataList): ?>
        <?php if ($errorInformationDataList['list']): ?>
            <div class="error-information-table-area">
                <div class="flexbox-center">
                    <div class="font-bold attention-font-color text-center">
                        <?= lfToBr(h($errorInformationDataList['message'])) ?>
                    </div>
                </div>
                <div class="flexbox-center">
                    <table class="detail-table error-information-table">
                        <thead>
                        <tr>
                            <td>仕入先名</td>
                            <td>配送パターン</td>
                            <td>納品日</td>
                            <td>締時間</td>
                            <td>対象件数</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($errorInformationDataList['list'] as $item): ?>
                            <tr>
                                <td class="table-cell-left"><?= h($item['仕入先名']) ?></td>
                                <td class="table-cell-left"><?= h($item['配送パターン']) ?></td>
                                <td class="table-cell-center"><?= h($item['納品日']) ?></td>
                                <td class="table-cell-center"><?= h($item['締時間']) ?></td>
                                <td class="table-cell-right"><?= h($item['対象件数']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
