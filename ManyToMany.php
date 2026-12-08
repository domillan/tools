<?php
//classLocal tem várias classOutra
//classOutra tem várias classLocal

class ManyToMany implements Relation
{
    private $classOutra, $objLocal, $tabelaRel, $foreignKeyOutra, $foreignKeyLocal,$pivotDefault, $lista = [], $pivots=[];

    public function __construct($classOutra, $objLocal, $tabelaRel, $foreignKeyOutra, $foreignKeyLocal, $pivotDefault=[])
    {
        $this->classOutra = $classOutra;
        $this->foreignKeyOutra = $foreignKeyOutra;
        $this->foreignKeyLocal = $foreignKeyLocal;
        $this->tabelaRel = $tabelaRel;
        $this->objLocal = $objLocal;
        $this->pivotDefault = $pivotDefault;
        if($this->objLocal->getPrimary()!==null)
            $this->refresh();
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

    public function table()
    {
        return DB::simpleJoin($this->classOutra::table, $this->classOutra::primary, $this->tabelaRel, $this->foreignKeyOutra);
    }

    public function condition($where = 'true')
    {
        return "$this->tabelaRel.$this->foreignKeyLocal = ".$this->objLocal->getPrimary()." and ($where)";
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
            return DB::selectObject($this->classOutra, ['table'=>$this->table(), 'select'=>'distinct '.$this->classOutra::table.'.*','where'=> $this->fullCondition($where, $onlyActive)]);
        else
            return [];
    }

    public function select($queryData = [], $simpleData = false, $onlyActive = true)
    {
        if($this->objLocal->getPrimary()!==null){
            if(! isset($queryData['select'])) {
                $queryData['select'] = 'distinct '.$this->classOutra::table.'.*';
            }
            if(! isset($queryData['table'])) {
                $queryData['table'] = $this->table();
            }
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
            $lista = DB::selectObject($this->classOutra,['table'=>$this->table(), 'select'=>'distinct '.$this->classOutra::table.'.*','where'=>$this->fullCondition($where, $onlyActive), 'limit'=>1]);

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


    public function pivots($where = 'true', $onlyActive = true)
    {
        if($this->objLocal->getPrimary()!==null) {
            $lista = DB::select($this->table(), ['select' => $this->tabelaRel . '.*', 'where' => $this->fullCondition($where, $onlyActive)]);
            $listaOrdenada = [];
            foreach($lista as $pivot)
            {
                $pos = $pivot[$this->foreignKeyOutra];
                $listaOrdenada[$pos] = $pivot;
            }
            ksort($listaOrdenada);
            return $listaOrdenada;
        }
        else
            return [];
    }

    public function pivot($obj, $onlyActive = true)
    {
        $id = DBClass::onlyPrimary($obj);

        $where = "$this->tabelaRel.$this->foreignKeyOutra = ".DB::quote($id);

        if($this->objLocal->getPrimary()!==null) {
            $lista = DB::select($this->table(), ['select' => $this->tabelaRel . '.*', 'where' => $this->fullCondition($where, $onlyActive), 'limit'=>1]);
            return (sizeof($lista)) ? $lista[0] : null;
        }
        else
            return null;
    }


    public function setWithPivots($pivots)
    {
        $this->set(array_keys($pivots));

        $this->pivots = [];
        foreach($pivots as $id => $pivot){
            $this->pivots[$id] = $pivot;
        }
    }


    public function addWithPivots($pivots)
    {
        $this->add(array_keys($pivots));

        foreach($pivots as $id => $pivot){
            $this->pivots[$id] = $pivot;
        }
    }

    public function addWithPivot($obj, $data)
    {
        $id = DBClass::onlyPrimary($obj);
        $this->add($id);
        $this->pivots[$id] = $data;
    }

	public function getPivotField($obj, $field, $onlyActive = true)
	{
		$pivot = $this->getPivot($obj, $onlyActive);
		return  ($pivot!=null)? $pivot[$field] : null;
	}

    public function getPivot($obj, $onlyActive = true)
    {
        $id = DBClass::onlyPrimary($obj);
        $pivots = $this->getPivots($onlyActive);
        return (isset($pivots[$id])) ? $pivots[$id] : null;
    }

    // Pivôs em memória (incluindo alterações ainda não salvas).
    // Com $onlyActive, omite os de registros relacionados excluídos logicamente.
    public function getPivots($onlyActive = true)
    {
        $this->fillPivots();
        if(!$onlyActive || !$this->classOutra::usesSoftDelete())
            return $this->pivots;

        $ativos = [];
        foreach($this->get('true', true) as $obj)
            $ativos[] = $obj->getPrimary();

        return array_filter($this->pivots, fn($id) => in_array($id, $ativos), ARRAY_FILTER_USE_KEY);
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
		$arguments = array_map(['DBClass', 'onlyPrimary'], $arguments);
		foreach($arguments as $item)
		{
			unset($this->pivots[$item]);
		}
        $this->lista = array_diff($this->lista, $arguments);
    }
    public function save()
    {
		if($this->objLocal->getPrimary()!==null){

			$this->fillPivots();
			if(!sizeof($this->lista))
				DB::delete($this->tabelaRel, $this->condition());
			else {
				$listaAntiga = $this->getIds(false);
				$insert = array_diff($this->lista, $listaAntiga);
				$update = array_intersect($listaAntiga, $this->lista);

				DB::delete($this->tabelaRel, $this->condition(DB::notIn($this->foreignKeyOutra, $this->lista)));
				//echo '<br><br>' . DB::getLastQuery();
				foreach ($insert as $id) {
					DB::insert($this->tabelaRel, $this->pivots[$id]);
					//echo '<br><br>'.DB::getLastQuery();
				}

				foreach ($update as $id) {
					DB::update($this->tabelaRel, $this->pivots[$id], $this->condition("$this->tabelaRel.$this->foreignKeyOutra = $id"));
					//echo '<br><br>'.DB::getLastQuery();
				}
			}
			return true;
		}
		else{
			return false;
		}
    }

    private function fillPivots()
    {
        $localId = $this->objLocal->getPrimary();

        foreach($this->lista as $id)
        {
            if(isset($this->pivots[$id])) {
                if (!isset($this->pivots[$id][$this->foreignKeyOutra]))
                    $this->pivots[$id][$this->foreignKeyOutra] = $id;

                if (!(isset($this->pivots[$id][$this->foreignKeyLocal]) && $this->pivots[$id][$this->foreignKeyLocal] != null))
                    $this->pivots[$id][$this->foreignKeyLocal] = $localId;
            }
            else
            {
                $this->pivots[$id] = [$this->foreignKeyOutra => $id, $this->foreignKeyLocal => $localId];
            }

            foreach($this->pivotDefault as $field=>$default)
            {
                if (!isset($this->pivots[$id][$field]))
                    $this->pivots[$id][$field] = $default;
            }

        }
    }

    // A lista interna guarda todos os vínculos, inclusive de excluídos,
    // para que save() não apague da tabela pivô registros apenas por estarem inativos.
    public function refresh()
    {
        $this->pivots = $this->pivots('true', false);
        $this->lista = array_keys($this->pivots);
    }

}
?>