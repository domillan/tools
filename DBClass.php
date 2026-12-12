<?php

class DBClass
{
    protected $data = [],$relations=[];
    // Valor de deleted_at vindo do banco. Fica fora de $data para não entrar em insert/update.
    protected $deletedAt = null;

    public function __construct($arguments=[])
    {
        $this->set($arguments);
    }
    public static function create(...$arguments)
    {
        $class = get_called_class();
        $retorno = [];
        foreach($arguments as $data)
        {
            $obj = new $class($data);
            $obj->insert();
            $retorno[]=$obj;
        }
        if(sizeof($retorno)==1) $retorno = $retorno[0];
        return $retorno;
    }
    public static function new(...$arguments)
    {
        $class = get_called_class();
        $retorno = [];
        foreach($arguments as $data)
        {
            $obj = new $class($data);
            $retorno[]=$obj;
        }
        if(sizeof($retorno)==1) $retorno = $retorno[0];
		elseif(sizeof($retorno)==0) $retorno = new $class();
		
        return $retorno;
    }

    public static function onlyPrimary($value)
    {
        if(is_object($value))
            $value = $value->getPrimary();

        if($value === null)
        {
            throw new Exception('Não é possível adicionar NULL ao relacionamento');
        }
        return $value;
    }

    // Indica se o model usa exclusão lógica (coluna deleted_at).
    public static function usesSoftDelete()
    {
        return defined(static::class.'::softDelete') && static::softDelete == true;
    }

    // Restringe a condição aos registros não excluídos logicamente.
    // Só tem efeito em models com softDelete: nos demais deleted_at nunca é preenchido.
    // Pública para ser usada também pelas relações (OneToMany, ManyToOne, ManyToMany).
    public static function activeCondition($where = 'true', $onlyActive = true)
    {
        if($where === null || $where === '')
            $where = 'true';

        if(!$onlyActive || !static::usesSoftDelete())
            return $where;

        return "($where) AND ".static::table.".deleted_at IS NULL";
    }

    public static function select($arguments = [], $onlyActive = true)
    {
        $arguments['where'] = static::activeCondition($arguments['where'] ?? 'true', $onlyActive);
        return DB::selectObject(get_called_class(), $arguments);
    }

    public static function all($onlyActive = true)
    {
        return self::select([], $onlyActive);
    }

    public static function where($where = 'true', $onlyActive = true)
    {
        return self::select(['where'=>$where], $onlyActive);
    }

    public static function first($where = 'true', $onlyActive = true)
    {
        $lista = self::select(['where'=>$where, 'limit'=>1], $onlyActive);
        return (sizeof($lista))? $lista[0] : null;
    }
    public static function find($pk, $onlyActive = true)
    {
        $class = get_called_class();
        $lista = self::select(['where'=> ($class::table.'.'.$class::primary." = ".DB::quote($pk)), 'limit'=>1], $onlyActive);
        return (sizeof($lista))? $lista[0] : null;
    }

    // $where opcional restringe as linhas (ex.: só as tarefas de um usuário).
    public static function paginate($pular, $quantidade, $orderBy="ASC", $onlyActive = true, $where = 'true')
    {
        // Só a direção (ASC/DESC) não é um ORDER BY válido: ordena pela chave primária.
        if(in_array(strtoupper(trim($orderBy)), ['ASC', 'DESC']))
            $orderBy = static::table.'.'.static::primary.' '.strtoupper(trim($orderBy));

        return self::select(['where'=>$where, 'orderBy'=>$orderBy, 'limit'=>(int)$quantidade,'offset'=>(int)$pular], $onlyActive);
    }
    
    public function __set ($name, $value)
    {
        if(in_array($name, $this::fields))
            $this->data[$name] = $value;
    }
    public function __get ($name)
    {
        if(in_array($name, $this::fields))
        {
            if(isset($this->data[$name]))
                return $this->data[$name];
            return null;
        }
        else
            return ($this->$name())->get();
    }
    public function __invoke($arguments = null) {
        if($arguments == null)
            $arguments = $this::fields;

        $data = array();
        foreach($arguments as $key){
            if(in_array($key, $this::fields)){
                if(isset($this->data[$key]))
                    $data[$key] = $this->data[$key];
                else
                    $data[$key] = null;
            }

        }
        return $data;
    }
    public function set($arguments)
    {
        foreach($arguments as $key => $value){
            if(in_array($key, $this::fields))
            {
                $this->data[$key] = $value;
            }
            elseif($key === 'deleted_at')
            {
                $this->deletedAt = $value;
            }
        }
    }

    // true se a instância não foi excluída logicamente.
    // Models sem softDelete são sempre considerados ativos.
    public function isActive()
    {
        if(!static::usesSoftDelete())
            return true;

        return $this->deletedAt === null || $this->deletedAt === '';
    }
    public function save($saveRelations = true)
    {
        $pk = @$this->data[$this::primary];
        // Inclui excluídos logicamente: o registro ainda existe e deve ser atualizado, não reinserido.
        if($pk!=null && $this::find($pk, false))
        {
            $r = $this->update();
        }
        else
        {
            $r = $this->insert();
        }
        if($saveRelations)
            $this->saveRelations();

        return $r;

    }

    public function saveRelations()
    {
        foreach($this->relations as $relation)
        {
            $relation->save();
        }
        return true;
    }

    public function insert()
    {
        $return = DB::insert($this::table, $this(), true);
        if($return===null)
        {
            return false;
        }
        else
        {
            $this->data[$this::primary] = $return;
            return true;
        }
    }

    public function update()
    {
        $pk = $this->data[$this::primary];
        return DB::update($this::table, $this(),$this::primary." = ".DB::quote($pk));
    }

    public function delete($forceHardDelete = false)
    {
		if(static::usesSoftDelete() && $forceHardDelete == false)
			return $this->softDelete();
		else
			return $this->hardDelete();
    }
	
	protected function hardDelete()
    {
		$pk = $this->data[$this::primary];
        return DB::delete($this::table,$this::primary." = ".DB::quote($pk));
	}
	
	protected function softDelete()
    {
		$pk = $this->data[$this::primary];
		$ok = DB::query("UPDATE ".$this::table." SET deleted_at = NOW() WHERE ".$this::primary." = ".DB::quote($pk)) !== false;
		if($ok)
			$this->deletedAt = date('Y-m-d H:i:s');
		return $ok;

	}

    // Desfaz a exclusão lógica.
    public function restore()
    {
		if(!static::usesSoftDelete())
			return false;
		$pk = $this->data[$this::primary];
		$ok = DB::query("UPDATE ".$this::table." SET deleted_at = NULL WHERE ".$this::primary." = ".DB::quote($pk)) !== false;
		if($ok)
			$this->deletedAt = null;
		return $ok;
    }

    // Quando foi excluído logicamente (null se ativo).
    public function deletedAt()
    {
        return $this->deletedAt;
    }

    // Só os excluídos logicamente.
    public static function excluidos($orderBy = null)
    {
        $arguments = ['where'=>static::table.'.deleted_at is not null', 'orderBy'=>$orderBy ?? static::table.'.deleted_at desc'];
        return self::select($arguments, false);
    }

    public function refresh()
    {
		$class = get_called_class();
        $pk = $this->data[$class::primary];
        if($self = $this::find($pk, false))
        {
            $this->set($self());
			$this->deletedAt = $self->deletedAt;
			$this->relations=[];
            return true;
        }
        return false;
    }

    public function oneToMany($classOutra, $fk)
    {
        $function = debug_backtrace()[1]["function"];
        if(!isset($this->relations[$function]))
            $this->relations[$function] = new OneToMany($classOutra, $this, $fk);
        return $this->relations[$function];
    }

    public function manyToOne($classOutra, $fk)
    {
        $function = debug_backtrace()[1]["function"];
        if(!isset($this->relations[$function]))
            $this->relations[$function] = new ManyToOne($classOutra, $this, $fk);
        return $this->relations[$function];
    }

    public function manyToMany($classOutra, $tabelaRel, $fkOutra, $fkLocal, $pivotDefault=[])
    {
        $function = debug_backtrace()[1]["function"];
        if(!isset($this->relations[$function]))
            $this->relations[$function] = new ManyToMany($classOutra, $this, $tabelaRel, $fkOutra, $fkLocal,$pivotDefault);
        return $this->relations[$function];
    }



    public function __call($name, $arguments) {
        throw new Exception("Não existe '$name' na classe ".get_called_class());
    }
    public static function __callStatic($name, $arguments) {
    echo "Chamando método estático '$name' "
    . implode(', ', $arguments). "\n";
    }

    public function getPrimary()
    {
        $primary = $this::primary;
        return $this->__get($primary);
    }

}
?>
