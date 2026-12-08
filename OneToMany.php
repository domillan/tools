<?php
//classLocal tem várias classOutra
//classOutra tem uma classLocal

class OneToMany implements Relation
{
    private $classOutra, $objLocal, $foreignKey, $lista = [];
    public function __construct($classOutra, $objLocal, $foreignKey)
    {
        $this->classOutra = $classOutra;
        $this->foreignKey = $foreignKey;
        $this->objLocal = $objLocal;
        // A lista interna guarda todos os vínculos, inclusive de excluídos,
        // para que save() não desvincule registros apenas por estarem inativos.
        if($this->objLocal->getPrimary()!==null)
        $this->lista = $this->getIds(false);
    }

    public function getIds($onlyActive = true)
    {
        $ids = [];
        foreach($this->all($onlyActive) as $obj)
        {
            $ids[]=$obj->getPrimary();
        }
        return $ids;
    }

    public function condition($where = 'true')
    {
        return $this->classOutra::table.".$this->foreignKey = ".$this->objLocal->getPrimary()." and ($where)";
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
            return DB::selectObject($this->classOutra, ['where'=> $this->fullCondition($where, $onlyActive)]);
        else
            return [];
    }

    public function select($queryData = [], $simpleData = false, $onlyActive = true)
    {
        if($this->objLocal->getPrimary()!==null){
            $queryData['where'] = $this->fullCondition($queryData['where'] ?? 'true', $onlyActive);

            if($simpleData)
                return DB::select($this->classOutra::table, $queryData);
            else
                return DB::selectObject($this->classOutra, $queryData);
        }
        else{
            return [];
        }
    }

    public function first($where = 'true', $onlyActive = true)
    {
        $lista = [];

        if($this->objLocal->getPrimary()!==null)
        $lista = DB::selectObject($this->classOutra,['where'=>$this->fullCondition($where, $onlyActive), 'limit'=>1]);

        return (sizeof($lista))? $lista[0] : null;
    }
    public function getLista()
    {
        return $this->lista;
    }

    public function get($where = 'true', $onlyActive = true)
    {
        $condition = DB::in($this->classOutra::table.'.'.$this->classOutra::primary, $this->lista) . " and ($where)";
        return DB::selectObject($this->classOutra, ['where'=> $this->classOutra::activeCondition($condition, $onlyActive)]);
    }
    public function __set ($name, $value)
    {

    }
    public function __get ($name)
    {

    }
    public function __invoke($arguments) {
        
    }

    public function set(...$arguments)
    {
        if(sizeof($arguments)==1 and is_array($arguments[0]))
        {
            $arguments = $arguments[0];
        }

        $this->lista = array_unique(array_map(['DBClass', 'onlyPrimary'], $arguments));
    }


    public function add(...$arguments)
    {
        if(sizeof($arguments)==1 and is_array($arguments[0]))
        {
            $arguments = $arguments[0];
        }
        $this->lista = array_unique(array_merge(array_map(['DBClass', 'onlyPrimary'], $arguments), $this->lista));

    }
    public function remove(...$arguments)
    {
        if(sizeof($arguments)==1 and is_array($arguments[0]))
        {
            $arguments = $arguments[0];
        }
        $this->lista = array_diff($this->lista, array_map(['DBClass', 'onlyPrimary'], $arguments));
    }
    public function save()
    {
		if($this->objLocal->getPrimary()!==null){
            $delete = array_diff($this->getIds(false), $this->lista);
            $primary = $this->classOutra::primary;
            DB::update($this->classOutra::table, [$this->foreignKey=>$this->objLocal->getPrimary()], DB::in($primary, $this->lista));
            DB::update($this->classOutra::table, [$this->foreignKey=>null], DB::in($primary, $delete));
			return true;
		}
		else{
			return false;
		}
    }

    public function refresh()
    {
        $this->lista = $this->getIds(false);
    }

}
?>