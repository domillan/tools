<?php
//classLocal tem uma classOutra
//classOutra tem várias classLocal

class ManyToOne implements Relation
{
    private $classOutra, $objLocal, $foreignKey, $objeto;
    public function __construct($classOutra, $objLocal, $foreignKey)
    {
        $this->classOutra = $classOutra;
        $this->foreignKey = $foreignKey;
        $this->objLocal = $objLocal;
        // Guarda o vínculo mesmo que o relacionado esteja excluído,
        // para que save() não grave a chave estrangeira como NULL.
        if($this->objLocal->getPrimary()!==null)
        $this->objeto = $this->getId(false);
    }

    public function getId($onlyActive = true)
    {
        if($obj = $this->first('true', $onlyActive))
			return $obj->getPrimary();
        else
            return null;
    }

    public function table()
    {
        return DB::simpleJoin($this->classOutra::table, $this->classOutra::primary, $this->objLocal::table, $this->foreignKey);
     }

    public function condition($where = 'true')
    {
        return $this->objLocal::table.'.'.$this->objLocal::primary.' = '.$this->objLocal->getPrimary()." and ($where)";
    }

    // Condição da relação + filtro de exclusão lógica da classe relacionada.
    private function fullCondition($where, $onlyActive)
    {
        return $this->classOutra::activeCondition($this->condition($where), $onlyActive);
    }

    public function all($onlyActive = true)
    {
        return $this->where('true', $onlyActive);
    }

    public function where($where = 'true', $onlyActive = true)
    {
        if($this->objLocal->getPrimary()!==null)
            return DB::selectObject($this->classOutra, ['table'=> $this->table(),'select'=>'distinct '.$this->classOutra::table.'.*', 'where'=> $this->fullCondition($where, $onlyActive)]);
        else
            return null;
    }

    public function select($queryData = [], $simpleData=false, $onlyActive = true)
    {
        if($this->objLocal->getPrimary()!==null){
            if(! isset($queryData['table'])) {
                $queryData['table'] = $this->table();
            }
            if(! isset($queryData['select'])) {
                $queryData['select'] = 'distinct '.$this->classOutra::table.'.*';
            }
            $queryData['where'] = $this->fullCondition($queryData['where'] ?? 'true', $onlyActive);

            if($simpleData)
                return DB::select($this->classOutra::table, $queryData);
            else
                return DB::selectObject($this->classOutra, $queryData);
        }
        else{

            return null;
        }
    }

    public function first($where = 'true', $onlyActive = true)
    {
        $lista = [];

        if($this->objLocal->getPrimary()!==null)
            $lista = $this->where($where, $onlyActive);

        return (sizeof($lista))? $lista[0] : null;
    }
    public function getIdObjeto()
    {
        return $this->objeto;
    }

    public function get($where = 'true', $onlyActive = true)
    {
        $condition = $this->classOutra::table.'.'.$this->classOutra::primary." = ".DB::quote($this->objeto)." and ($where)";
        return DB::selectObject($this->classOutra, [ 'where'=> $this->classOutra::activeCondition($condition, $onlyActive)]);
    }
    public function __set ($name, $value)
    {

    }
    public function __get ($name)
    {

    }
    public function __invoke($arguments) {

    }


    public function add(...$arguments)
    {
        $this->set(DBClass::onlyPrimary($arguments[0]));
		$this->updateObjLocal();
    }
    public function set(...$arguments)
    {
        $this->objeto = DBClass::onlyPrimary($arguments[0]);
		$this->updateObjLocal();
    }
    public function remove(...$arguments)
    {
        $this->objeto = null;
		$this->updateObjLocal();
    }
	
	public function updateObjLocal()
	{
		$fk = $this->foreignKey;
		$this->objLocal->$fk = $this->objeto;
	}
	
    public function save()
    {
		if($this->objLocal->getPrimary()!==null){  		
			$this->objLocal->set([$this->foreignKey => $this->objeto]);
			return DB::update($this->objLocal::table, [$this->foreignKey => $this->objeto],$this->objLocal::primary .' = ' . $this->objLocal->getPrimary());
		}
		else{
			return false;
		}
	}

    public function refresh()
    {
        $this->objeto = $this->getId(false);
    }

}
?>