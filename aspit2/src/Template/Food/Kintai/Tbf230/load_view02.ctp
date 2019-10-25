<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「従業員一覧」レイヤ用のCTPファイル
 *
 * ※デザイン会社納入のソースコードを適用しているため、class名などの命名基準などが他の画面と異なる。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $employeeList
 * @var mixed[]       $request
 * @var mixed[]       $resultCode
 * @var mixed[]       $resultMessage
 *
 * @version Rev 18.3.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 * @version Rev 19.1.11  No.17_088 勤怠大改修PJ_2次（s-682） デザイン変更対応 by 益田
 *
 */
?>

<div id="view02LayerContainer" class="g-content g-content--bg_dark">
    <div class="g-content_inner u-inner">
        <?php if ($resultCode === "0") { ?>
            <?= $this->Form->create(NULL, ['id' => 'employeeForm', 'type' => 'post']); ?>

            <div class="g-close">
                <p class="g-close_item">
                    <button type="button" id="actionCloseLayer" class="g-close_box layer-closer-1">
						<span class="g-close_cells">
							<span class="g-close_cell">
								<span class="g-close_name">閉じる</span>
							</span>
						</span>
                    </button>
                </p>
            </div><!--close-->

            <div class="c-member">
                <div class="c-member-group">
                    <ul class="c-member-group_items">
                        <li class="c-member-group_item employee-kubun-button c-member-group_item--state_active" data-kubun="99">
                            <button type="button" class="c-member-group_box">
								<span class="c-member-group_cells">
									<span class="c-member-group_cell">
										<span class="c-member-group_name">すべて</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-group_item employee-kubun-button" data-kubun="0">
                            <button type="button" class="c-member-group_box">
								<span class="c-member-group_cells">
									<span class="c-member-group_cell">
										<span class="c-member-group_name">社員</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-group_item employee-kubun-button" data-kubun="1">
                            <button type="button" class="c-member-group_box">
								<span class="c-member-group_cells">
									<span class="c-member-group_cell">
										<span class="c-member-group_name">パート</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-group_item employee-kubun-button" data-kubun="2">
                            <button type="button" class="c-member-group_box">
								<span class="c-member-group_cells">
									<span class="c-member-group_cell">
										<span class="c-member-group_name">アルバイト</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-group_item employee-kubun-button" data-kubun="3">
                            <button type="button" class="c-member-group_box">
								<span class="c-member-group_cells">
									<span class="c-member-group_cell">
										<span class="c-member-group_name">応援</span>
									</span>
								</span>
                            </button>
                        </li>
                    </ul>
                </div><!--group-->

                <div class="c-member-order">
                    <ul class="c-member-order_items">
                        <li class="c-member-order_item kana-button c-member-order_item--state_active" data-kana="99">
                            <button type="button" class="c-member-order_box">
								<span class="c-member-order_cells">
									<span class="c-member-order_cell">
										<span class="c-member-order_name">すべて</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-order_item kana-button" data-kana="0">
                            <button type="button" class="c-member-order_box">
								<span class="c-member-order_cells">
									<span class="c-member-order_cell">
										<span class="c-member-order_name">あ</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-order_item kana-button" data-kana="1">
                            <button type="button" class="c-member-order_box">
								<span class="c-member-order_cells">
									<span class="c-member-order_cell">
										<span class="c-member-order_name">か</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-order_item kana-button" data-kana="2">
                            <button type="button" class="c-member-order_box">
								<span class="c-member-order_cells">
									<span class="c-member-order_cell">
										<span class="c-member-order_name">さ</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-order_item kana-button" data-kana="3">
                            <button type="button" class="c-member-order_box">
								<span class="c-member-order_cells">
									<span class="c-member-order_cell">
										<span class="c-member-order_name">た</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-order_item kana-button" data-kana="4">
                            <button type="button" class="c-member-order_box">
								<span class="c-member-order_cells">
									<span class="c-member-order_cell">
										<span class="c-member-order_name">な</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-order_item kana-button" data-kana="5">
                            <button type="button" class="c-member-order_box">
								<span class="c-member-order_cells">
									<span class="c-member-order_cell">
										<span class="c-member-order_name">は</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-order_item kana-button" data-kana="6">
                            <button type="button" class="c-member-order_box">
								<span class="c-member-order_cells">
									<span class="c-member-order_cell">
										<span class="c-member-order_name">ま</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-order_item kana-button" data-kana="7">
                            <button type="button" class="c-member-order_box">
								<span class="c-member-order_cells">
									<span class="c-member-order_cell">
										<span class="c-member-order_name">や</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-order_item kana-button" data-kana="8">
                            <button type="button" class="c-member-order_box">
								<span class="c-member-order_cells">
									<span class="c-member-order_cell">
										<span class="c-member-order_name">ら</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-order_item kana-button" data-kana="9">
                            <button type="button" class="c-member-order_box">
								<span class="c-member-order_cells">
									<span class="c-member-order_cell">
										<span class="c-member-order_name">わ</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-order_item kana-button" data-kana="10">
                            <button type="button" class="c-member-order_box">
								<span class="c-member-order_cells">
									<span class="c-member-order_cell">
										<span class="c-member-order_name">その他</span>
									</span>
								</span>
                            </button>
                        </li>
                    </ul>
                </div><!--order-->

                <div class="c-member-search">
                    <div class="c-member-search_label">
                        <input type="text" id="squeezedEmployeeInputText" name="squeezedEmployeeInputText" value="" placeholder="従業員コード・氏名・カナ氏名で絞り込み" class="c-member-search_input squeezed-employee-code">
                        <button type="button" id="squeezedEmployeeInputButton" class="c-member-search_submit text-button">検索</button>
                    </div>
                </div><!--search-->

                <div class="c-member-sort">

                    <ul class="c-member-sort_items">
                        <li class="c-member-sort_item c-member-sort_item--state_active order-button" data-order="1">
                            <button type="button" class="c-member-sort_box">
								<span class="c-member-sort_cells">
									<span class="c-member-sort_cell">
										<span class="c-member-sort_name">かな順</span>
									</span>
								</span>
                            </button>
                        </li>
                        <li class="c-member-sort_item order-button" data-order="2">
                            <button type="button" class="c-member-sort_box">
								<span class="c-member-sort_cells">
									<span class="c-member-sort_cell">
										<span class="c-member-sort_name">コード順</span>
									</span>
								</span>
                            </button>
                        </li>
                    </ul>
                </div><!--sort-->

                <div class="c-member-list">
                    <div class="c-member-list_frame">
                        <ul id="employeeTable" class="c-member-list_items">
                            <?php if (count($employeeList) > 0) : ?>
                                <?php for ($i = 0; $i < count($employeeList); $i++) : ?>
                                    <li class="c-member-list_item">
                                        <button type="button" class="c-member-list_box employee-table-button"
                                                data-name="<?= h($employeeList[$i]['name']) ?>"
                                                data-code="<?= h($employeeList[$i]['employeeCode']) ?>"
                                        >
        									<span class="c-member-list_cells">
		        								<span class="c-member-list_cell">
                                                    <span class="c-member-list_number"><?= h($employeeList[$i]["displayEmployeeCode"]) ?></span>
                                                    <span class="c-member-list_name"><?= h($employeeList[$i]["name"]) ?></span>
                                                </span>
                                            </span>
                                        </button>
                                    </li>
                                <?php endfor; ?>
                            <?php endif; ?>
                        </ul>
                    </div><!--frame-->
                </div><!--list-->
            </div><!--member-->
            <input type="hidden" id="hidEmployeeKubun" name="hidEmployeeKubun" value="">
            <input type="hidden" id="hidEmployeeKana" name="hidEmployeeKana" value="">
            <input type="hidden" id="hidEmployeeOrder" name="hidEmployeeOrder" value="">

            <?= $this->Form->end(); ?>
        <?php } else { ?>
            <div class="error"><?= h($resultMessage) ?></div>
        <?php } ?>

    </div><!--inner-->
</div><!--content-->

