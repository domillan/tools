<?php

// $onlyActive = true: ignora registros da classe relacionada excluídos logicamente (deleted_at preenchido).
interface Relation
{
    public function all($onlyActive = true);

    public function select($queryData = [], $simpleData = false, $onlyActive = true);

    public function where($where = 'true', $onlyActive = true);

    public function first($where = 'true', $onlyActive = true);

    public function get($where = 'true', $onlyActive = true);

    public function set(...$arguments);

    public function add(...$arguments);

    public function remove(...$arguments);

    public function save();

    public function refresh();

}
?>