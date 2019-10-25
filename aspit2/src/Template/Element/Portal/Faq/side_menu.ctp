<?php
use Cake\Utility\Hash;
use App\Common\Enum\UserType;

/**
 * asideﾒﾆｭｰを返すエレメント
 * $aside_FaqMasterListに入っているマスタのリストを表示する
 */
?>

<?= $this->Html->script('Portal/Faq/side_menu.js'); ?>
			<div class="row box">
				<div class="col-md-10 col-md-offset-2">
					<div class="balloon">ヘルプ</div>
					<!--<img class="logo" src="img/Portal/common/faq.png">-->
				</div>
			</div>
			<div class="row box">
				<aside class="col-md-12 MenuPane">
					<ul class="flex-column">
						<li class="nav-item nav-item-side">
							<?= $this->Form->postLink('ヘルプトップページ', ['controller' => 'faq'], ['class' => 'btn faq-nav-top w-100']) ?>
						</li>
					</ul>
				</aside>
			</div>

			<?php if($this->getAspitSession()->logonUserType() == UserType::ASPIT): ?>
			<div class="row box">
				<aside class="col-md-12 MenuPane">
					<ul class="flex-column">
						<li class="nav-item nav-item-side">
							<div class="btn-group-vertical w-100" role="group" aria-label="First group">
								<input type="radio" autocomplete="off" name="faq-nav-default" id="faq-nav-default_01">
								<?= $this->Html->link(
										'ヘルプマスタ'
										, [
												'controller' => 'faq'
												, 'action' => 'masterList'
										]
										, [
												'class' => 'btn faq-nav-default w-100 strong Child_TOP',
												'for' => 'faq-nav-default_01',
												'block' => true
										], 'label') ?>
								<?= $this->fetch('postTag') ?>
								<a id="createFaq" class="btn faq-nav-default w-100" data-url="<?= $this->Url->build(['controller' => 'faq', 'action' => 'toukou']) ?>">ヘルプ登録</a>
							</div>
						</li>
					</ul>
				</aside>
			</div>
			<?php endif; ?>
			<?php echo $this->Form->hidden("selCategory", ["value" => '']); ?>
			<?= $this->Form->end() ?>

			<div class="row box">
				<aside class="col-md-12 MenuPane">
					<label id="search-cat">カテゴリから探す</label>
					<ul class="flex-column">
						<li class="nav-item nav-item-side">
							<?= $this->Form->create('', ['url' => ['action' => 'index']]); ?>
							<div class="btn-group-vertical w-100" role="group" data-toggle="buttons" aria-label="Second group">
								<?php if(!empty($aside_FaqMasterList)): ?>
									<?php 
										$selected = $this->request->getData('selCategory', false);
										$selected = !is_array($selected) ? $selected : false;
									?>
									<?= $this->Form->radio(
											'selCategory'
											, $aside_FaqMasterList
											, [
													'label' => [
															'class' => 'btn faq-nav-default  w-100'
													]
													, 'hiddenField' => false
													, 'val' => $selected
											]); ?>
								<?php endif; ?>
							</div>
							<?= $this->Form->end(); ?>
						</li>
					</ul>
				</aside>
			</div>

			<div class="row box">
				<aside class="col-md-12 MenuPane">
					<p class="strong">お電話でのお問合せ</p>
					<section>
						<label class="strong underline">運用・操作・請求に関するお問合せ</label>
						<p>
							<span class="left col-md-5 pad-0">本社</span><span class="right">078-845-2460</span>
						</p>
						<p>
							<span class="left col-md-5 pad-0">東京支店</span><span class="right">03-5643-8521</span>
						</p>
						<p>
							<span class="left col-md-5 pad-0">九州支店</span><span class="right">092-433-5077</span>
						</p>
						<p>
							<span class="left col-md-5 pad-0">名古屋支店</span><span class="right">052-209-6731</span>
						</p>
						<p class="pad-08">
							<label class="reception_mark">受付</label><label>　平日　9:00～18:00</label>
						</p>
					</section>
					<section><label class="strong underline">操作に関するお問合せ</label>
						<p>ASPITヘルプデスク</p>
						<p>0120-453-016</p>
						<p class="pad-08">
							<label class="reception_mark">受付</label><label>　24時間365日</label>
						</p>
					</section>
				</aside>
			</div>
