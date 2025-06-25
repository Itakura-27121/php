<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「得意先特別条件承認・確認画面」の詳細レイヤ画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 25.5.19  V2A9-415 得意先特別条件設定を利用したリベート管理機能開発（s-1179） 新規作成 by 山下
 */

/**
 * 企業(上段)と仕入先(下段)で内容が異なる場合、背景色変更classを返すための関数
 *
 * @param string $data1 企業(上段)の値
 * @param string $data2 仕入先(下段)の値
 * @param int    $flag  入力可否フラグ(開始日・終了日のフラグは常に1)
 * @return string 背景色変更classまたは空文字
 */
function getDifferenceClass(string $data1, string $data2, int $flag = 1): string
{
    return $flag === 1 ? ($data1 == $data2) ? '' : 'difference-item' : '';
}

//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerDetails">
    <div class="flexbox-space-between">
        <div class="title-main">得意先特別条件履歴画面</div>
        <div>
            <div id="actionCloseLayer_loadLayerDetails" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDetails" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDetails" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerDetails', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerDetails">
            <table id="criteriaTable_loadLayerDetails_header" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">申請No</td>
                    <td>
                        <?= h($settingList[0]['申請No']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">企業名</td>
                    <td>
                        <?= h($settingList[0]['企業名']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">得意先</td>
                    <td>
                        <?= h($settingList[0]['得意先']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">商品</td>
                    <td>
                        <?= h($settingList[0]['商品']) ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="cell-background-color">
                <div>
                    <span class="background-color-blue"></span>：&nbsp;&nbsp; 上段に企業が設定した内容、下段に仕入先が設定した内容が表示されます
                </div>
                <div>
                    <span class="background-color-red"></span>：&nbsp;&nbsp; 企業と仕入先で内容が異なる場合、背景色が変わります
                </div>
            </div>
            <table id="criteriaTable_loadLayerDetails" class="detail-table">
                <thead>
                <tr>
                    <?php
                    //TODO: 画面内容が確定したら作成。
                    ?>
                    <td class="application-no" colspan="2">申請No</td>
                    <td class="irisu" rowspan="2">入数</td>
                    <td class="normal-net" rowspan="2">通常NET</td>
                    <td class="condition-amount" rowspan="2">条件額</td>
                    <td class="final-net" rowspan="2">最終NET</td>
                    <td class="continuation-distinction">継続区分</td>
                    <td class="begin-date" rowspan="2">開始日</td>
                    <td class="end-date" rowspan="2">終了日</td>
                    <td class="comment" rowspan="2">コメント</td>
                    <td class="representative" rowspan="2">担当者</td>
                </tr>
                <tr>
                    <td class="status">状態</td>
                    <td class="update-date">更新日時</td>
                    <td class="period-months">期間(月)</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($settingList as $key => $row): ?>
                    <tr>
                        <td class="application-no" colspan="2">
                            <?= h($row['申請No'] . ($row['枝番'] === '0' ? '' : '-' . $row['枝番'])) ?>
                        </td>
                        <td class="irisu" rowspan="2">
                            <?= number_format($row['入数'], 3) ?>
                        </td>
                        <td class="normal-net <?= getDifferenceClass((string)$row['通常NET'], (string)$row['仕入先提示_通常NET'], $row['通常NET入力可否フラグ']) ?>">
                            <?= $row['通常NET入力可否フラグ'] ? number_format($row['通常NET'], 3) : '' ?>
                        </td>
                        <td class="condition-amount <?= getDifferenceClass((string)$row['条件額'], (string)$row['仕入先提示_条件額'], $row['条件額入力可否フラグ']) ?>">
                            <?= $row['条件額入力可否フラグ'] ? number_format($row['条件額'], 3) : '' ?>
                        </td>
                        <td class="final-net <?= getDifferenceClass((string)$row['最終NET'], (string)$row['仕入先提示_最終NET'], $row['最終NET入力可否フラグ']) ?>">
                            <?= $row['最終NET入力可否フラグ'] ? number_format($row['最終NET'], 3) : '' ?>
                        </td>
                        <td class="continuation-distinction">

                            <?= h($row['継続区分'] === '0' ? 'スポット' : '自動継続') ?>
                        </td>
                        <td class="begin-date <?= getDifferenceClass($row['開始日'], $row['仕入先提示_開始日']) ?>">
                            <?= !empty($row['開始日']) ? date_create($row['開始日'])->format('Y年m月d日') : '' ?>
                        </td>
                        <td class="end-date <?= getDifferenceClass($row['終了日'], $row['仕入先提示_終了日']) ?>">
                            <?= !empty($row['終了日']) ? date_create($row['終了日'])->format('Y年m月d日') : '' ?>
                        </td>
                        <td class="comment">
                            <?= h($row['コメント']) ?>
                        </td>
                        <td class="representative">
                            <?= h($row['担当者']) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="status">
                            <?php
                            switch ($row['ステータスCD']) {
                                case '1':
                                    $statusName = '未割当';
                                    break;
                                case '2':
                                    $statusName = '未確認';
                                    break;
                                case '3':
                                    $statusName = '確認中';
                                    break;
                                case '4':
                                    $statusName = '承認待ち';
                                    break;
                                case '5':
                                    $statusName = '完了';
                                    break;
                                default:
                                    $statusName = '';
                                    break;
                            }
                            ?>
                            <?= $statusName ?>
                        </td>
                        <td class="update-date">
                            <?= h(date_create($row['更新日時'])->format('Y/m/d H:i')) ?>
                        </td>
                        <td class="shiiresaki-normal-net <?= getDifferenceClass((string)$row['通常NET'], (string)$row['仕入先提示_通常NET'], $row['通常NET入力可否フラグ']) ?>">
                            <?= $row['通常NET入力可否フラグ'] ? number_format($row['仕入先提示_通常NET'], 3) : '' ?>
                        </td>
                        <td class="shiiresaki-condition-amount <?= getDifferenceClass((string)$row['条件額'], (string)$row['仕入先提示_条件額'], $row['条件額入力可否フラグ']) ?>">
                            <?= $row['条件額入力可否フラグ'] ? number_format($row['仕入先提示_条件額'], 3) : '' ?>
                        </td>
                        <td class="shiiresaki-final-net <?= getDifferenceClass((string)$row['最終NET'], (string)$row['仕入先提示_最終NET'], $row['最終NET入力可否フラグ']) ?>">
                            <?= $row['最終NET入力可否フラグ'] ? number_format($row['仕入先提示_最終NET'], 3) : '' ?>
                        </td>
                        <td class="period-months">
                            <?= (!empty($row['開始日']) && !empty($row['終了日'])) ?
                                (date_create($row['開始日'])->diff(date_create($row['終了日']))->y * 12 +
                                    date_create($row['開始日'])->diff(date_create($row['終了日']))->m) : '' ?>
                        </td>
                        <td class="shiiresaki-begin-date <?= getDifferenceClass($row['開始日'], $row['仕入先提示_開始日']) ?>">
                            <?= !empty($row['仕入先提示_開始日']) ? date_create($row['仕入先提示_開始日'])->format('Y年m月d日') : '' ?>
                        </td>
                        <td class="shiiresaki-end-date <?= getDifferenceClass($row['終了日'], $row['仕入先提示_終了日']) ?>">
                            <?= !empty($row['仕入先提示_終了日']) ? date_create($row['仕入先提示_終了日'])->format('Y年m月d日') : '' ?>
                        </td>
                        <td class="shiiresaki-comment">
                            <?= h($row['仕入先提示_コメント']) ?>
                        </td>
                        <td class="shiiresaki-representative">
                            <?= h($row['仕入先担当者']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDetails" value="<?= h($resultCode) ?>"/>
