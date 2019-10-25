<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Portal;


//App\Common
use App\Common\Dao\BaseAspitDao;
use App\Common\Item\AspitItem;
use App\Common\Dao\AspitStatement;

/**
 * Aspitportal用DAOの基底クラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
abstract class BaseAspitPortalDao extends BaseAspitDao
{
	/**
	 * コンストラクタ。
	 *
	 * @param AspitItem $info Aspit基盤情報。
	 */
	public function __construct(AspitItem $info)
	{
		//・BaseAspitDaoのコンストラクタを呼ぶ
		parent::__construct($info);
	}

    /**
     * AspitIDの取得処理。
     *
     * @return string AspitID。
     */
    protected function getAspitID(): string
    {
        return substr($this->info->getAspitSession()->aspitId(), 0, 20);
    }

	/**
	 * プリアドステートメント用のバインドメソッド
	 * @param string $sql: SQL文。パラメーター名は [:{パラメーター名}{連番}{str|int|bool}]とすること
	 * @param array $valueData: バインドするパラメーターの連装配列 添え字は$sql内のパラメーターと一致させること
	 * @return \App\Common\Dao\AspitStatement
	 */
	protected function prepareAndBindValueArray(string $sql, array $valueData): AspitStatement{
		$stmt = $this->prepare($sql);

		preg_match_all('/((?<=:)\D.+?\b)/', $sql, $match);
		
		foreach ($match[0] as $param){
			if(!preg_match('/\d/', $param)){
				continue;
			}
			$keyInfos = preg_split('/([\d]+)(?=[^\d]*$)/', $param, 0, PREG_SPLIT_NO_EMPTY);
			switch ($keyInfos[1] ?? 'str'){
				case 'str':
					$stmt->bindStrValue($param, $valueData[$keyInfos[0]] ?? '');
					break;
				case 'int':
					$stmt->bindIntValue($param, $valueData[$keyInfos[0]] ?? '');
					break;
				case 'bool':
					$stmt->bindBoolValue($param, $valueData[$keyInfos[0]] ?? '');
					break;
				case 'lob':
					$stmt->getPDOStatement()->bindParam(':'.$param , $valueData[$keyInfos[0]], \PDO::PARAM_LOB, 0, \PDO::SQLSRV_ENCODING_BINARY);
					break;
			}
		}
		return $stmt;
	}

}
