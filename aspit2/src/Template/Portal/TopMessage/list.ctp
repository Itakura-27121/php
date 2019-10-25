<?php
            use App\Common\Item\AspitSession;
            use App\Common\Enum\PageLimit;
            use Cake\Utility\Hash;
?>
<?= $this->Html->css('Portal/Common/ss_calender'); ?>
<?= $this->Html->css('Portal/Common/calendar'); ?>
<?= $this->Html->script('Portal/Common/js_calender', ['charset' => 'MS932']); ?>
<?= $this->Html->script('Portal/Common/calendar_button.js'); ?>

<?php 	    $aspitSession = new AspitSession($this->request->session()); ?>
<?php       $logonComCode = $aspitSession->logonComCode();?>
<?php       $logonBrcCode = $aspitSession->logonBrcCode();?>
<?php       $logonUserId = $aspitSession->logonUserId();?>

<?php       //システム日付取得
            $date = date_create();
            $agstrCreateDate = date('Y/m/d');
            $nowDate = date('Y/m/d', strtotime($agstrCreateDate));?>

<?php $this->start('aside'); ?>
				<ul class="list">
					<li class="nav-item nav-item-side text-center">
						<button type="button" class="Btn btn btn-default nopadding">
							<img src="img/shanaiBBS/PostingBtn.png" class="glyph-icon-xl Btn">
						</button>
						<button type="button" class="btn btn-default nopadding">
							<img src="img/shanaiBBS/MessageSearchBtn.png" class="glyph-icon-xl Btn">
						</button>
					</li>
					<li class="list-item">
						<a class="Parent-header" data-toggle="collapse" href="#lg1" aria-expanded="true">
							トップページ<span class="right glyphicon glyphicon-minus"></span>
						</a>
						<div id="lg1" class="panel-collapse collapse in">
							<ul class="list-group">
								<li class="list-group Child_ODD"><a href="#">トップメッセージ<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
								<li class="list-group Child_EVEN"><a href="#">カテゴリマスタ<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
								<li class="list-group Child_ODD"><a href="#">掲示板マスタ<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
							</ul>
						</div>
					</li>
					<li class="list-item">
						<a class="Parent-header" data-toggle="collapse" href="#lg2" aria-expanded="true">
							本部メッセージ<span class="right glyphicon glyphicon-minus"></span>
						</a>
						<div id="lg2" class="panel-collapse collapse in">
							<ul class="list-group">
								<li class="Child_ODD"><a href="#">業務連絡<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
								<li class="Child_EVEN"><a href="#">年間行事<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
							</ul>
						</div>
					</li>
					<li class="list-item">
						<a class="Parent-header" data-toggle="collapse" href="#lg3" aria-expanded="true">
							社内メッセージ<span class="right glyphicon glyphicon-minus"></span>
						</a>
						<div id="lg3" class="panel-collapse collapse in">
							<ul class="list-group">
								<li class="Child_ODD"><a href="#">好事例<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
								<li class="Child_EVEN"><a href="#">お客様の声<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
								<li class="Child_ODD"><a href="#">コミュニケーション<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
								<li class="Child_EVEN"><a href="#">議事録<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
							</ul>
						</div>
					</li>
					<li class="list-item">
						<a class="Parent-header" data-toggle="collapse" href="#lg4" aria-expanded="true">
							販促ツール<span class="right glyphicon glyphicon-minus"></span>
						</a>
						<div id="lg4" class="panel-collapse collapse in">
							<ul class="list-group">
								<li class="Child_ODD"><a href="#">POP/ポスター<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
								<li class="Child_EVEN"><a href="#">レシピ<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
								<li class="Child_ODD"><a href="#">重点商品<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
								<li class="Child_EVEN"><a href="#">商品案内<span class="right glyphicon glyphicon-chevron-right"></span></a></li>
							</ul>
						</div>
					</li>
				</ul>
<?php $this->end(); ?>

<div class="row">
	<div class="col-md-12 clearfix">
		<?= $this->Form->postLink('新規登録', ['action' => 'touroku'], ['class' => 'btn btn-primary float-left pointer','data' => $hikitugiData]) ?>
	</div>
</div>

<?= $this->Form->create(null, ["id" => "kensaku", "name" => "frmKensaku", "type" => "post", "target" => "_parent",  "url" => "/portal/TopMessage"]); ?>
<div class="row">
	<div class="col-md-12">
		<table border="0" cellspacing="0" cellpadding="0" class="w-100">
			<tr>
				<td colspan="5" class="main_FormT_line">
					<hr class="main_FormT_line" />
				</td>
			</tr>
			<tr>
				<td class="main_FormT_line1"><hr class="main_FormT_line1" /></td>
				<td class="main_FormT_space"></td>
				<td class="main_FormT_line2"><hr class="main_FormT_line2" /></td>
				<td class="main_FormT_space"></td>
				<td class="main_FormT_title"><h3>トップメッセージ</h3></td>
			</tr>
		</table>
	</div>
</div>
<br />
<div class="row">
	<div id="accordionOne" role="tablist" class="col-md-12">
		<div class="panel-heading bg-green font-weight-bold pointer"
			role="tab" id="headingOne" data-toggle="collapse" href="#collapseOne"
			aria-expanded="true" aria-controls="collapseOne">
			<div class="panel-title head-left">
				メッセージ検索<span class="right glyphicon glyphicon-minus"></span>
			</div>
		</div>
		<div id="collapseOne" class="collapse in" role="tabpanel"
			aria-labelledby="headingOne" data-parent="#accordionOne">
			<div class="card-body">
				<table class="w-100 table-bordered">
					<tr>
						<th class="w-15 bg-gray"><h6 class="font-weight-bold">表示件数</h6></th>
						<td class="w-85">
							<div class="td-nowrap">
								<label class="form-check-label ">
								<?= $this->Form->select("apintDispNum", PageLimit::getList(),
										['class' => 'form-control',
									    'id' => 'taisyo']); ?>
								</label>
								<h6 class="td-middle">件</h6>
							</div>
						</td>
					</tr>
					<tr>
						<th class="w-15 bg-gray"><h6 class="font-weight-bold">掲載日</h6></th>
						<td class="w-85">
							<div class="form-check form-check-inline">
									<?php
										$yearRange = range((int)date('Y ', strtotime('-2 Year')), (int)date('Y ', strtotime('+1 Year')));
										$yearArray = array_combine($yearRange,$yearRange);
									?>
									<label class="form-check-label">
									<?= $this->Form->select(
										'apintFromYear',
										$yearArray,
										[
											'empty' => true,
											'class' => 'form-control',
											'id' => 'fromYear'
										]
									); ?>
									</label> 年
									<label class="form-check-label">
									<?= $this->Form->select(
										'apintFromMonth',
										Hash::combine(range(1,12), ['%02d', '{n}'],'{n}'),
										[
											'empty' => true,
											'class' => 'form-control',
											'id' => 'fromMonth'
										]
									); ?>
									</label> 月
									<label class="form-check-label">
									<?= $this->Form->select(
										'apintFromDay',
										Hash::combine(range(1,31), ['%02d', '{n}'],'{n}'),
										[
											'empty' => true,
											'class' => 'form-control',
											'id' => 'fromDay'
										]
									); ?>
									</label> 日
									<label class="form-check-label">
										<button type="button" class="btn btn-info glyphicon glyphicon-calendar show-calendar"
										data-year-id="fromYear" data-month-id="fromMonth" data-day-id="fromDay" data-title="掲載日"></button>
									</label>
									<label class="form-check-label">
										<h6>～</h6>
									</label>
									<label class="form-check-label">
									<?= $this->Form->select(
										'apintToYear',
										$yearArray,
										[
											'empty' => true,
											'class' => 'form-control',
											'id' => 'toYear'
										]
									); ?>
									</label> 年
									<label class="form-check-label">
									<?= $this->Form->select(
										'apintToMonth',
										Hash::combine(range(1,12), ['%02d', '{n}'],'{n}'),
										[
											'empty' => true,
											'class' => 'form-control',
											'id' => 'toMonth'
										]
									); ?>
									</label> 月
									<label class="form-check-label">
									<?= $this->Form->select(
										'apintToDay',
										Hash::combine(range(1,31), ['%02d', '{n}'],'{n}'),
										[
											'empty' => true,
											'class' => 'form-control',
											'id' => 'toDay'
										]
									); ?>
									</label> 日
									<label class="form-check-label">
										<button type="button" class="btn btn-info glyphicon glyphicon-calendar show-calendar"
										data-year-id="toYear" data-month-id="toMonth" data-day-id="toDay" data-title="掲載日"></button>
									</label>
							</div>
						</td>
					</tr>
					<tr>
						<th class="w-15 bg-gray"><h6 class="font-weight-bold">内容</h6></th>
						<td class="w-85">
							<div class="td-nowrap">
    							<?php
    							echo $this->Form->text("apstrKensakuNaiyou",
    													["class" => "form-control form-control-sm w-100",
    													 "label" => false,
    													 "id" => "Naiyou"]);
    							?>
							</div>
						</td>
					</tr>
					<tr>
						<th class="w-15 bg-gray"><h6 class="font-weight-bold">検索対象</h6></th>
						<td class="w-85">
							<div class="td-nowrap">
							<?php
							echo $this->Form->radio("apintKensakuTaisyo",
    												["0" => "全て", "1" => "掲載中のみ", "2" => "掲載終了のみ"],
    												["class" => "form-check-input",
    												 "id" => "radio1",
    												 "default" => "0",
    												 "hiddenField" => false]);
							?>
							</div>
						</td>
					</tr>
				</table>
			</div>
			<div class="card-footer">
				<div class="text-right">
					<?= $this->Form->button("検索実行",
						["name" => "kensakubtn",
						 "id" => "kensaku",
						 "class" => "btn btn-primary lrmargin-2rem pointer",
						 "type" => "submit"
						]);
					?>
				</div>
			</div>
		</div>
	</div>
</div>
<input type="hidden" name="research" value="1">
 <?= $this->Form->end(); ?>
				<div class="row">
					<div class="col-md-12">
					<table class="w-100">
						<tr><td>&emsp;</td></tr>
						<tr><td>&emsp;</td></tr>
					</table>
					</div>
				</div>
				<div class="row">
					<div class="col-md-12">
						<table class="w-100">
							<tbody><tr>
								<td class="w-40">
                 				<?php
                				if($hikitugiData['hidMovePage'] > 1){
                					echo $this->Form->postLink(
                							"前の{$hikitugiData["hidDispNum"]}件",
                							'',
                							['data' =>
                								[
                									'hidMovePage' => $hikitugiData['hidMovePage'] -1
                								]
                								+ $hikitugiData
                							]
                						);
                				}
                				?>
								</td>
								<td class="text-center">
								<div class="td-nowrap text-center">
                					<label>件数：<?= h($SearchDataCount) ?>件</label>
								<select id="senipage" name="page" class="form-control">
								<?php for ($i = 1; $i <= h((int)(($SearchDataCount-1) / $hikitugiData['hidDispNum']))+1; $i++) {
								    if ($i == h($hikitugiData['hidMovePage'])) { ?>
										<option value="<?= $i ?>" selected><?= $i ?></option>
								<?php } else { ?>
										<option value="<?= $i ?>"><?= $i ?></option>
								<?php }
								} ?>
								</select>
								<label>/<?= h((int)(($SearchDataCount-1) / $hikitugiData['hidDispNum']))+1 ?>ページ</label>
								</div>
								</td>
								<td class="w-40 text-right">
                				<?php
                				if($hikitugiData['hidMovePage'] < (($SearchDataCount) / $hikitugiData['hidDispNum'])){
                					echo $this->Form->postLink(
                							"次の{$hikitugiData["hidDispNum"]}件",
                							'',
                							['data' =>
                								[
            										'hidMovePage' => $hikitugiData['hidMovePage'] +1
                								]
                							    + $hikitugiData
                							]
                						);
                				}
                				?>
								</td>
							</tr>
						</tbody></table>
					</div>
				</div>
				<div class="row">
					<div class="col-md-12">
						<table class="table w-100 table-bordered table-striped">
							<thead>
								<tr class="panel-heading bg-green font-weight-bold">
									<th class="w-10 text-center">掲載</th>
									<th class="w-45 text-center">内容</th>
									<th class="w-25 text-center">掲載期間</th>
									<th class="w-20 text-center"></th>
								</tr>
							</thead>
							<tbody>
<?php foreach ($afGetTopMessageSearchData as $SearchKekka): ?>
								<tr>
									<td class="text-center">
        							<?php if($SearchKekka['投稿開始日']<= $nowDate && $nowDate <= $SearchKekka['投稿終了日'] ):?>
        								掲載中
        							<?php elseif($SearchKekka['投稿終了日'] <= $nowDate):?>
        								掲載終了
        							<?php endif;?>

									</td>
									<td>
										<h4 class="font-weight-bold"><?= h($SearchKekka['内容1'].$SearchKekka['内容2']) ?></h4>
									</td>
									<td>
										(<?= h($SearchKekka['投稿開始日']) ?>～<?= h($SearchKekka['投稿終了日']) ?>)
									</td>
									<td>
                					<?php if ( $SearchKekka['店舗CD'] == $logonBrcCode &&
                					           $SearchKekka['ユーザID'] == $logonUserId &&
                					           $afGetKensakuCD['企業CD'] == $logonComCode):?>
                                    		<?= $this->Form->postlink('編集',
                                                    ['action' => 'touroku'],
                                                    ['class' => 'btn btn-secondary',
                                                     'data' => ['toukouNo' => $SearchKekka['投稿番号']]
                                                        + $hikitugiData
                                                    ])
                                    		?>
                                    		<?= $this->Form->postlink("削除",
                                    		    ['action' => 'kakunin'],
                                    			[
                                    			 "class" => "btn btn-secondary",
                                    			 "type" => "submit",
                                			     'data' => [
                                			         'toukouNo' => $SearchKekka['投稿番号'],
                                			         'hidDelete' => 1
                                			    ]
                                			         + $hikitugiData
                                    			]);
                                    		?>
                                	<?php endif;?>
									</td>
								</tr>
<?php endforeach;?>
							</tbody>
						</table>
					</div>
				</div>
			</main>
		</div>
<?php $this->start('modal'); ?>
<div id="idPopupBackgroundWrapper" class="PopupBackgroundWrapper" >&nbsp;</div>
<?php $this->end(); ?>

