<?php
/* Renderiza UMA página e escreve o HTML na saída. Uso: php inc/render.php <pagina> <caminho> [chave=valor ...]
   Chamado pelo build.php, um processo por página. */
define('RAIZ', dirname(__DIR__));
$pagina = $argv[1] ?? '';
$_SERVER['REQUEST_URI'] = $argv[2] ?? '/';
$_GET = [];
foreach (array_slice($argv, 3) as $par) { list($k, $v) = array_pad(explode('=', $par, 2), 2, ''); $_GET[$k] = $v; }
define('VERSAO', getenv('SITE_VERSAO') ?: '1');
require RAIZ . '/inc/nucleo.php';
require RAIZ . '/inc/layout.php';
if (!preg_match('/^[a-z0-9]+$/', $pagina) || !is_file(RAIZ . "/paginas/$pagina.php")) { fwrite(STDERR, "página inválida: $pagina\n"); exit(1); }
require RAIZ . "/paginas/$pagina.php";
