<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Portal;

//App\Common
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\PagingItem;
use App\Common\Enum\Portal\ToukouTaishou;
use App\Common\Enum\Portal\HyoujiKensuList;
use App\Common\Enum\Portal\ButtonStatus;
use App\Common\Item\AspitSession;
use App\Common\Utility\Portal\PortalUtilTrait;


//App\Controller
use App\Controller\Portal\Dao\MOshiraseCategoryDao;
use App\Controller\Portal\Dao\Inf\InfDao;



/**
 * Aspitからのお知らせコントローラ
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/Inf と対応
 *
 * @category Controller
 */
class TestController extends BaseAspitPortalController
{
	/** 画面Revision。 */
	const REVISION = '17.8.7';
	/**
	 * 初期処理
	 */
	public function initialize()
	{
		//・BaseAspitPortalControllerの処理を呼ぶ
		parent::initialize();
		//画面Revisionの設定
		$this->revision = self::REVISION;
	}

	/**
	 * 画面初期表示処理用の共通処理。
	 *
	 * index()アクションの中で呼び出されることを想定。
	 *
	 * @param string $browserTitle ブラウザタイトル
	 */
	protected function initializeForPortalIndex(string $browserTitle)
	{

		//・CSS・JS・ブラウザタイトル初期化
		/*
		 * メモ
		 * 機能フォルダを追加　親クラス改修の可能性あり。
		 * Portal/INF/inf.css, Portal/INF/inf.js
		 */
		$programSubPath = str_replace('Controller', '', substr(get_class($this), 15));
		$programClassName = str_replace('Controller', '',  substr(get_class($this), 21));

		$this->programcss = str_replace(DS, '/', $programSubPath) . str_replace(DS, '/', $programClassName). '.css';
		$this->programjs = str_replace(DS, '/', $programSubPath) . str_replace(DS, '/', $programClassName). '.js';
		$this->browsertitle = $browserTitle;

		//・AspitPortalViewとaspit_portalレイアウトを指定
		$this->viewBuilder()->setClassName('AspitInf');
		$this->viewBuilder()->setLayout('aspit_portal_inf');

	}

	/**
	 * 初期表示処理。
	 *
	 * URL:/ASPIT_BASE/inf/index で呼ばれる
	 */
	public function index()
	{
		$this->logger->debug('ASPITからのお知らせ画面初期検索画面表示');
		$this->logger->debug('InfController->index：初期検索画面表示');
		//・ポータル基盤コントローラーの初期表示用処理を呼ぶ
		//（ポータル基盤変数初期化・AspitInfViewとaspit_infレイアウトの指定）
		$this->initializeForPortalIndex('Aspitからのお知らせ');

		$dao = new MOshiraseCategoryDao($this);
	}

	use PortalUtilTrait;
}
