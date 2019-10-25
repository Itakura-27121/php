<div class="row">
	<div class="col-md-11 input-group">
		<input type="text" class="form-control form-control-lg" id="faqKeyWord" placeholder="検索したい単語を入力してください">
		<span class="input-group-btn">
			<button class="btn btn-info" type="button">
				<span class="glyphicon glyphicon-search" aria-hidden="true"></span>
			</button>
		</span>
	</div>
</div>
<div class="row">
	<ol class="breadcrumb">
	  <li><a href="#">ＦＡＱトップ</a></li>
	  <li class="active">検索結果</li>
	</ol>
</div>
<div class="row">
	<ol>
		<li>
			<a data-toggle="collapse" href="#list1">
				<h5><a href="<?= $this->Url->build(['controller' => 'Faq', 'action' => 'syousai']) ?>">・操作がわからない</h5>
			</a>
			<div id="list1" class="panel-collapse collapse">
				<div class="panel-body">
					<div class="card-header card-header-faq">
						<h5 class="mb-0">操作がわからない</h5>
					</div>
					<div class="card-body">
						操作がわからない場合は、担当営業までご連絡とください。<br />
						担当営業が解らない場合は、下記ご連絡先までご連絡くださいますよう、宜しくお願い致します。<br />
						<br />
						神戸本社　078-845-0000<br />
						東京支店　03-3523-0000<br />
						九州支店　092...<br />
					</div>
					<div class="card-footer card-footer-faq">
						<div class="text-right">
							<!-- <button type="button" class="btn btn-secondary">編集</button>
							&nbsp
							<button type="button" class="btn btn-secondary">削除</button> -->
							<a class="btn btn-secondary" href="<?= $this->Url->build(['controller' => 'Faq', 'action' => 'toukou']) ?>">編集</a>
							&nbsp
							<a class="btn btn-secondary" href="<?= $this->Url->build(['controller' => 'Faq', 'action' => 'kakunin']) ?>">削除</a>
						</div>
					</div>
				</div>
			</div>
		</li>
		<li>
			<a data-toggle="collapse" href="#list2">
				<h5>・特殊な操作</h5>
			</a>
			<div id="list2" class="panel-collapse collapse">
				<div class="panel-body">
					<div class="card-header card-header-faq">
						<h5 class="mb-0">操作がわからない</h5>
					</div>
					<div class="card-body">
						操作がわからない場合は、担当営業までご連絡とください。<br />
						担当営業が解らない場合は、下記ご連絡先までご連絡くださいますよう、宜しくお願い致します。<br />
						<br />
						神戸本社　078-845-0000<br />
						東京支店　03-3523-0000<br />
						九州支店　092...<br />
					</div>
					<div class="card-footer card-footer-faq">
						<div class="text-right">
							<!-- <button type="button" class="btn btn-secondary">編集</button>
							&nbsp
							<button type="button" class="btn btn-secondary">削除</button> -->
							<a class="btn btn-secondary" href="<?= $this->Url->build(['controller' => 'Faq', 'action' => 'toukou']) ?>">編集</a>
							&nbsp
							<a class="btn btn-secondary" href="<?= $this->Url->build(['controller' => 'Faq', 'action' => 'kakunin']) ?>">削除</a>
						</div>
					</div>
				</div>
			</div>
		</li>
	</ol>
</div>