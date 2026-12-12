<?php

spl_autoload_register(function ($name) {

	if(file_exists("tools/$name.php"))
		include_once("tools/$name.php");
	else
		include_once("model/$name.php");
});

function init($infos)
{
	foreach($infos as $key => $data)
	{
		if (!isset($GLOBALS[$key]))
			$GLOBALS[$key] = $data;
	}
	$GLOBALS['PATH_INFO'] = pathinfo($_SERVER['SCRIPT_FILENAME']);
	$GLOBALS['ROOT'] = str_replace ( '/'.$GLOBALS['PATH_INFO']['basename'] , '' , $_SERVER['SCRIPT_NAME']);
	
	session_start();

	include_once(path());
}

function redirect($url, $permanent = false)
{
    if (headers_sent() === false)
        header('Location: ' . $url, true, ($permanent === true) ? 301 : 302);
    exit();
}


function request($campos)
{
	if(is_array($campos))
	{
		$retorno = [];
		foreach ($campos as $campo)
		{
			$retorno[$campo] = (isset($_REQUEST[$campo])? $_REQUEST[$campo] :null);
		}
		return $retorno;
	}
	else
	{
		return (isset($_REQUEST[$campos]) ? $_REQUEST[$campos] :null);
	}

}

function url()
{
	// REQUEST_URI já inclui a pasta de instalação.
	return $_SERVER['REQUEST_URI'];
}

function path()
{
	$path = explode("?", $_SERVER['REQUEST_URI'])[0];

	// Remove a pasta de instalação do início (ex.: /escritorio/pessoas/lista -> pessoas/lista).
	$base = base();
	if($base !== '' && ($path === $base || strpos($path, $base.'/') === 0))
		$path = substr($path, strlen($base));
	$path = ltrim($path, '/');

	// Só letras, números, _, - e / (sem "..": nunca sai da pasta control/).
	if(!preg_match('#^[a-zA-Z0-9_\-/]*(\.php)?$#', $path) || strpos($path, '..') !== false)
		return "control/404.php";

	if($path == '')
	$path = 'index';

	if(@end(explode(".", $path)) == $path)
		$path = $path.'.php';
	
	if(file_exists("control/$path"))
		return "control/$path";
	
	return "control/404.php";
}

// Pasta onde o sistema está instalado, a partir da raiz do site: '' na raiz do domínio
// (produção) ou '/escritorio' em http://localhost/escritorio (XAMPP). Vem do caminho do index.php.
function base()
{
	static $base = null;
	if($base === null)
		$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
	return $base;
}

function root($path='')
{
	$path = preg_replace ('/^\//' , '',  $path);

	return base()."/$path";
}


?>