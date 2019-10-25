<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food;

//インポート
use App\Common\Item\AspitItem;
use App\Common\Item\AspitSession;
use ArrayObject;


/**
 * L_プレビューログFのアイテムクラス
 *
 * @category Item
 * @version  Rev 18.2.6 新規作成 by 鈴木
 */
class PreviewLog
{
    /** @var string 処理ID */
    private $shoriId;
    /** @var string セッションID */
    private $sessionId;
    /** @var string 作成日時 */
    private $createDateTime;
    /** @var string サーバー名 */
    private $serverName;
    /** @var string プログラムID */
    private $programId;
    /** @var string 実行ユーザID */
    private $userId;
    /** @var string 利用者区分 */
    private $comType;
    /** @var string 企業CD */
    private $comCode;
    /** @var string 店舗CD */
    private $brcCode;
    /** @var string 処理ｽﾃｰﾀｽ */
    private $status;
    /** @var string ファイル名 */
    private $fileName;
    /** @var string 保存先ファイルパス */
    private $filePath;
    /** @var ArrayObject 検索条件の配列 */
    private $previewCriteriaList;

    /**
     * コンストラクタ。
     *
     * @param AspitItem|array $item 要素も初期化する場合、AspitItemかarrayを渡すこと
     */
    public function __construct($item = null)
    {
        $this->previewCriteriaList = new ArrayObject();
        if ($item) {
            if ($item instanceof AspitItem) {
                $this->setInitialValue($item->getProgramId(), $item->getAspitSession());
            } elseif (is_array($item)) {
                $this->setValueFromArray($item);
            }
        }
    }

    /**
     * 初期値設定。
     *
     * @param string       $programId プログラムID
     * @param AspitSession $session   ASPITセッションオブジェクト
     * @return PreviewLog
     */
    public function setInitialValue(string $programId, AspitSession $session)
    {
        $this->shoriId = '';
        $this->sessionId = $session->aspitId();
        $this->createDateTime = date_create('now')->format('Y/m/d H:i:s');
        $this->serverName = gethostname();
        $this->programId = $programId;
        $this->userId = $session->logonUserId();
        $this->comType = $session->workUserType();
        $this->comCode = $session->workComCode();
        $this->brcCode = $session->workBrcCode();
        $this->status = '0';
        $this->fileName = '';
        $this->filePath = '';
        return $this;
    }

    /**
     * 配列を元に値設定。
     *
     * @param array $array
     * @return PreviewLog
     */
    public function setValueFromArray(array $array)
    {
        $this->shoriId = $array['処理ID'];
        $this->sessionId = $array['SESSIONID'];
        $this->createDateTime = $array['作成日時'];
        $this->serverName = $array['サーバー名'];
        $this->programId = $array['ProgramId'];
        $this->userId = $array['実行ﾕｰｻﾞID'];
        $this->comType = $array['ComType'];
        $this->comCode = $array['ComCD'];
        $this->brcCode = $array['BrcCD'];
        $this->status = $array['処理ｽﾃｰﾀｽ'];
        $this->fileName = $array['ﾌｧｲﾙ名'];
        $this->filePath = $array['保存先ﾌｧｲﾙﾊﾟｽ'];
        return $this;
    }

    /**
     * 検索条件を追加。
     *
     * @param string $orderNo       表示順
     * @param string $criteriaName  検索条件名
     * @param string $criteriaValue 検索条件値
     * @return PreviewLog
     */
    public function addPreviewCriteria(string $orderNo, string $criteriaName, string $criteriaValue)
    {
        $previewCriteria = new PreviewCriteria();
        $previewCriteria->setShoriId($this->shoriId);
        $previewCriteria->setOrderNo($orderNo);
        $previewCriteria->setCriteriaName($criteriaName);
        $previewCriteria->setCriteriaValue($criteriaValue);
        $previewCriteria->setCreateDateTime($this->createDateTime);
        $this->previewCriteriaList->append($previewCriteria);
        return $this;
    }

    /**
     * 配列を元に検索条件を追加。
     *
     * @param array $array
     * @return PreviewLog
     */
    public function addPreviewCriteriaFromArray(array $array)
    {
        if (!is_null($array['表示順'])) {
            $this->previewCriteriaList->append((new PreviewCriteria())->setValueFromArray($array));
        }
        return $this;
    }

    /**
     * @return string 処理ID
     */
    public function getShoriId(): string
    {
        return $this->shoriId;
    }

    /**
     * @param string $shoriId 処理ID
     */
    public function setShoriId(string $shoriId): void
    {
        $this->shoriId = $shoriId;
        foreach ($this->previewCriteriaList as $previewCriteria) {
            $previewCriteria->setShoriId($shoriId);
        }
    }

    /**
     * @return string
     */
    public function getSessionId(): string
    {
        return $this->sessionId;
    }

    /**
     * @return string 作成日時
     */
    public function getCreateDateTime(): string
    {
        return $this->createDateTime;
    }

    /**
     * @return string サーバー名
     */
    public function getServerName(): string
    {
        return $this->serverName;
    }

    /**
     * @return string プログラムID
     */
    public function getProgramId(): string
    {
        return $this->programId;
    }

    /**
     * @return string 実行ユーザID
     */
    public function getUserId(): string
    {
        return $this->userId;
    }

    /**
     * @return string 利用者区分
     */
    public function getComType(): string
    {
        return $this->comType;
    }

    /**
     * @return string 企業CD
     */
    public function getComCode(): string
    {
        return $this->comCode;
    }

    /**
     * @return string 店舗CD
     */
    public function getBrcCode(): string
    {
        return $this->brcCode;
    }

    /**
     * @return string 処理ステータス
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * @return string ファイル名
     */
    public function getFileName(): string
    {
        return $this->fileName;
    }

    /**
     * @return string 保存先ファイルパス
     */
    public function getFilePath(): string
    {
        return $this->filePath;
    }

    /**
     * @return ArrayObject 検索条件の配列
     */
    public function getPreviewCriteriaList(): ArrayObject
    {
        return $this->previewCriteriaList;
    }

}